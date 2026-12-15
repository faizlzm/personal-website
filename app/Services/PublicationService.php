<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\{Achievement, Affiliation, Certification, Education, Experience, Project, ProjectCategory, Technology, TechnologyCategory, MediaAsset, User, Section};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

final class PublicationService
{
    private const MODELS = [Project::class, ProjectCategory::class, Technology::class, TechnologyCategory::class, Affiliation::class, Experience::class, Education::class, Achievement::class, Certification::class];
    public function __construct(private PortfolioWriteLock $lock, private PrivateMediaFiles $files, private AuditService $audit, private PortfolioCacheService $cache) {}

    public function createDraft(User $actor, string $modelClass, array $data): Model
    {
        AdminGuard::authorize($actor); $this->supported($modelClass);
        return $this->lock->run(function () use ($actor,$modelClass,$data) {
            AdminGuard::authorize($actor);
            $model = new $modelClass;
            if (in_array($modelClass,[Project::class,ProjectCategory::class,TechnologyCategory::class],true) && !array_key_exists('slug',$data)) {
                $source = $data[$modelClass === Project::class ? 'title' : 'name'] ?? '';
                if (!is_string($source)) $this->fail('slug','A valid title is required.');
                $base = Str::limit(Str::slug($source), 120, '');
                if ($base === '') $this->fail('slug','A valid slug is required.');
                $slug=$base; $i=2;
                while ($modelClass::withTrashed()->where('slug',$slug)->exists()) $slug=$base.'-'.$i++;
                $data['slug']=$slug;
            }
            $this->apply($model,$data,false);
            $model->forceFill(['status'=>PublicationStatus::Draft,'published_at'=>null])->save();
            $this->audit->record($actor,'create_draft',$model);
            return $model;
        });
    }

    public function saveDraft(User $actor, Model $model, array $data): Model { return $this->change($actor,$model,$data,false); }
    public function publish(User $actor, Model $model, array $data = []): Model { return $this->change($actor,$model,$data,true); }

    private function change(User $actor, Model $model, array $data, bool $publish): Model
    {
        AdminGuard::authorize($actor); $this->supported($model::class);
        return $this->lock->run(function () use ($actor,$model,$data,$publish) {
            AdminGuard::authorize($actor);
            $model = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
            if (!$publish && $model->status === PublicationStatus::Published) $this->fail('status','Unpublish before saving as draft.');
            $this->apply($model,$data,$publish);
            if ($publish) $model->forceFill(['status'=>PublicationStatus::Published,'published_at'=>$model->published_at ?? now()]);
            $model->save();
            $this->audit->record($actor,$publish?'publish':'save_draft',$model);
            $this->cache->invalidate();
            return $model;
        });
    }

    public function unpublish(User $actor, Model $model): Model
    {
        AdminGuard::authorize($actor); $this->supported($model::class);
        return $this->lock->run(function () use ($actor,$model) {
            AdminGuard::authorize($actor);
            $model = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
            $this->categoryUnused($model);
            $model->forceFill(['status'=>PublicationStatus::Draft,'published_at'=>null])->save();
            $this->audit->record($actor,'unpublish',$model); $this->cache->invalidate();
            return $model;
        });
    }

    public function delete(User $actor, Model $model): void
    {
        AdminGuard::authorize($actor); $this->supported($model::class);
        $this->lock->run(function () use ($actor,$model) {
            AdminGuard::authorize($actor);
            $model = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
            $this->categoryUnused($model);
            $model->forceFill(['status'=>PublicationStatus::Draft,'published_at'=>null])->save();
            $this->audit->record($actor,'delete',$model); $model->delete(); $this->cache->invalidate();
        });
    }

    public function setSectionVisibility(User $actor, Section $section, bool $visible): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor,$section,$visible) {
            AdminGuard::authorize($actor);
            $section = Section::findOrFail($section->getKey());
            if ($section->key === 'home' && !$visible) $this->fail('is_visible','Home cannot be hidden.');
            $section->is_visible=$visible; $section->save();
            $this->audit->record($actor,'section_visibility',$section); $this->cache->invalidate();
        });
    }

    private function apply(Model $model, array $data, bool $publish): void
    {
        if (array_diff(array_keys($data),$model->getFillable())) $this->fail('data','Unsupported or protected field.');
        // V0.1 has no first-published timestamp. Freeze slug from creation, even after unpublish.
        if ($model->exists && array_key_exists('slug',$data) && $data['slug'] !== $model->slug) $this->fail('slug','The saved slug is immutable.');
        $existing = $model->getAttributes();
        foreach (['start_on','end_on','awarded_on','issued_on','expires_on'] as $field) {
            if ($model->isFillable($field) && $model->{$field} !== null) $existing[$field] = $model->{$field}->format('Y-m-d');
        }
        $values = array_replace($existing,$data);
        $rules = $this->rules($model,$publish);
        Validator::validate($values,$rules);
        $model->fill($data);
        if ($model instanceof Experience || $model instanceof Education) {
            if ($model->is_current && $model->end_on !== null) $this->fail('end_on','Current records cannot have an end date.');
            if ($model->start_on && $model->end_on && $model->end_on->lt($model->start_on)) $this->fail('end_on','End date must not precede start.');
        }
        if ($model instanceof Education && $model->gpa !== null && ($model->gpa_scale === null || (float)$model->gpa_scale <= 0 || (float)$model->gpa > (float)$model->gpa_scale)) $this->fail('gpa','GPA must be within its scale.');
        if ($model instanceof Certification && $model->issued_on && $model->expires_on && $model->expires_on->lt($model->issued_on)) $this->fail('expires_on','Expiry must not precede issue date.');
        if (!$publish) return;
        if ($model instanceof Project || $model instanceof Technology) {
            if (!$model->category()->published()->exists()) $this->fail('category_id','Publish the category first.');
        }
        foreach (['cover_id','logo_id','icon_id','thumbnail_id','document_id'] as $field) {
            if (!$model->isFillable($field) || !$model->{$field}) continue;
            $mimes = $field === 'document_id' ? PrivateMediaFiles::ALLOWED_MIMES : PrivateMediaFiles::IMAGE_MIMES;
            if (!$this->files->available(MediaAsset::find($model->{$field}),$mimes)) $this->fail($field,'An existing media file of the correct type is required.');
        }
        if ($model instanceof Project) {
            if (!$model->cover_id && !$this->hasEvidence($model->gallery()->with('media')->get(),PrivateMediaFiles::IMAGE_MIMES)) $this->fail('cover_id','A cover or screenshot is required.');
            if ($model->is_featured && Project::published()->where('is_featured',true)->where('id','!=',$model->getKey())->count() >= 6) $this->fail('is_featured','Only six published featured projects are allowed.');
        }
        if ($model instanceof Achievement && !$model->cover_id && !$this->hasEvidence($model->evidence()->with('media')->get(),PrivateMediaFiles::ALLOWED_MIMES)) $this->fail('cover_id','At least one cover or evidence file is required.');
    }

    private function hasEvidence(iterable $rows, array $mimes): bool
    {
        foreach ($rows as $row) if ($this->files->available($row->media,$mimes)) return true;
        return false;
    }

    private function rules(Model $model, bool $publish): array
    {
        $required = $publish ? 'required' : 'nullable';
        $url = 'nullable|string|max:2048|url:http,https';
        $media = 'nullable|integer|exists:media_assets,id';
        $slug = fn ($max) => ['required','string','max:'.$max,'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique($model->getTable(),'slug')->ignore($model->getKey())];
        $nameUnique = ['required','string','max:120',Rule::unique($model->getTable(),'name')->ignore($model->getKey())];
        $rules = ['sort_order'=>'sometimes|integer|min:0|max:4294967295'];
        $date = 'nullable|date_format:Y-m-d';
        $period = ['start_on'=>$date,'end_on'=>$date,'start_precision'=>'nullable|in:year,month,day','end_precision'=>'nullable|in:year,month,day','is_current'=>'sometimes|boolean','period_label'=>'nullable|string|max:120','logo_id'=>$media];
        return $rules + match ($model::class) {
            Project::class => ['title'=>'required|string|max:180','slug'=>$slug(200),'category_id'=>$required.'|integer|exists:project_categories,id','short_description'=>$required.'|string|max:16000','project_year'=>'nullable|integer|min:1900|max:2100','role'=>'nullable|string|max:150','cover_id'=>$media,'is_featured'=>'sometimes|boolean','seo_title'=>'nullable|string|max:160','meta_description'=>'nullable|string|max:320','repository_url'=>$url,'demo_url'=>$url,'documentation_url'=>$url] + array_fill_keys(['overview','problem','solution','process','responsibilities','results'],'nullable|string|max:100000'),
            ProjectCategory::class, TechnologyCategory::class => ['name'=>$nameUnique,'slug'=>$slug(140)],
            Technology::class => ['name'=>$nameUnique,'category_id'=>$required.'|integer|exists:technology_categories,id','icon_id'=>$media,'website_url'=>$url],
            Affiliation::class => ['name'=>'required|string|max:180','logo_id'=>$publish?'required|integer|exists:media_assets,id':$media,'website_url'=>$url],
            Experience::class => ['position'=>'required|string|max:180','organization'=>$required.'|string|max:180','employment_type'=>'nullable|string|max:80','description'=>'nullable|string|max:16000'] + $period,
            Education::class => ['institution'=>'required|string|max:180','degree'=>$required.'|string|max:180','gpa'=>'nullable|numeric|min:0|max:999.99','gpa_scale'=>'nullable|numeric|gt:0|max:999.99'] + $period,
            Achievement::class => ['title'=>'required|string|max:180','award'=>'nullable|string|max:120','organizer'=>'nullable|string|max:180','awarded_on'=>$date,'description'=>'nullable|string|max:16000','cover_id'=>$media],
            Certification::class => ['title'=>'required|string|max:180','issuer'=>$required.'|string|max:180','issued_on'=>$required.'|date_format:Y-m-d','expires_on'=>$date,'credential_id'=>'nullable|string|max:180','show_credential_id'=>'sometimes|boolean','verification_url'=>$url,'thumbnail_id'=>$media,'document_id'=>$required.'|integer|exists:media_assets,id'],
        };
    }

    private function categoryUnused(Model $model): void
    {
        if (($model instanceof ProjectCategory && $model->projects()->published()->exists()) || ($model instanceof TechnologyCategory && $model->technologies()->published()->exists())) $this->fail('status','Category is used by published content.');
    }
    private function supported(string $class): void { if (!in_array($class,self::MODELS,true)) throw new \InvalidArgumentException('Unsupported publication model.'); }
    private function fail(string $field,string $message): never { throw ValidationException::withMessages([$field=>$message]); }
}
