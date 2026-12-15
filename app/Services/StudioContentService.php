<?php

declare(strict_types=1);
namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\{MediaAsset, Profile, ProfileStat, SocialLink, Project, Technology, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** All CMS writes are authorized, serialized, validated and audited. */
final class StudioContentService
{
    public function __construct(
        private PortfolioWriteLock $lock, private PublicationService $publication,
        private AuditService $audit, private PortfolioCacheService $cache,
        private PrivateMediaFiles $files, private PortfolioQueryService $public,
    ) {}

    public function create(User $actor, string $class, array $data): Model
    {
        AdminGuard::authorize($actor);
        $definition = StudioContentDefinition::for($class);
        abort_unless($definition['create'], 403);
        return $this->lock->run(function () use ($actor, $class, $data, $definition) {
            AdminGuard::authorize($actor);
            $data = $this->validated($class, $data);
            $ids = $this->extractTechnologies($data);
            if ($definition['publish']) {
                $record = $this->publication->createDraft($actor, $class, $data);
            } else {
                $record = new $class;
                $record->fill($data);
                $record->profile_id = Profile::findOrFail(1)->getKey();
                $record->save();
                $this->audit->record($actor, 'create_content', $record);
                $this->cache->invalidate();
            }
            $this->syncTechnologies($record, $ids);
            return $record;
        });
    }

    public function update(User $actor, Model $record, array $data): Model
    {
        AdminGuard::authorize($actor);
        $class = $record::class;
        $definition = StudioContentDefinition::for($class);
        return $this->lock->run(function () use ($actor, $record, $class, $data, $definition) {
            AdminGuard::authorize($actor);
            $record = $this->fresh($record);
            $data = $this->validated($class, $data, $record);
            $ids = $this->extractTechnologies($data);
            if ($definition['publish']) {
                // Preserve the locked, current publication state. Published edits are revalidated.
                $record = $record->status === PublicationStatus::Published
                    ? $this->publication->publish($actor, $record, $data)
                    : $this->publication->saveDraft($actor, $record, $data);
            } else {
                $record->fill($data)->save();
                $this->audit->record($actor, 'update_content', $record);
                $this->cache->invalidate();
            }
            $this->syncTechnologies($record, $ids);
            return $record;
        });
    }

    public function publish(User $actor, Model $record): Model
    {
        AdminGuard::authorize($actor);
        abort_unless(StudioContentDefinition::for($record::class)['publish'], 403);
        return $this->publication->publish($actor, $record);
    }

    public function unpublish(User $actor, Model $record): Model
    {
        AdminGuard::authorize($actor);
        abort_unless(StudioContentDefinition::for($record::class)['publish'], 403);
        return $this->publication->unpublish($actor, $record);
    }

    public function delete(User $actor, Model $record): void
    {
        AdminGuard::authorize($actor);
        $definition = StudioContentDefinition::for($record::class);
        abort_unless($definition['delete'], 403);
        if ($definition['publish']) {
            $this->publication->delete($actor, $record);
            return;
        }
        $this->lock->run(function () use ($actor, $record) {
            AdminGuard::authorize($actor);
            $record = $this->fresh($record);
            $this->audit->record($actor, 'delete', $record);
            $record->delete();
            $this->cache->invalidate();
        });
    }

    private function fresh(Model $record): Model
    {
        $query = $record->newQuery();
        if ($record instanceof Profile) $query->whereKey(1);
        if ($record instanceof ProfileStat || $record instanceof SocialLink) $query->where('profile_id', 1);
        return $query->lockForUpdate()->findOrFail($record->getKey());
    }

    private function validated(string $class, array $data, ?Model $record = null): array
    {
        $fields = StudioContentDefinition::fields($class);
        if (array_diff(array_keys($data), array_column($fields, 0))) {
            throw ValidationException::withMessages(['data'=>'Unsupported or protected field.']);
        }
        $rules = [];
        foreach ($fields as [$name,$type,$limit,$required]) {
            $prefix = $required && (!$record || array_key_exists($name,$data)) ? 'required' : 'sometimes|nullable';
            if ($type === 'bool' || in_array($name,['sort_order','photo_position_x','photo_position_y'],true)) $prefix = 'sometimes|required';
            $rules[$name] = $prefix.'|'.match($type) {
                'text','area' => 'string|max:'.$limit,
                'url' => 'string|max:2048|url:http,https',
                'email' => 'string|max:254|email',
                'int' => 'integer|min:'.($name==='project_year'?1900:0).'|max:'.$limit,
                'decimal' => 'numeric|min:0|max:'.$limit,
                'bool' => 'boolean', 'date'=>'date_format:Y-m-d',
                'precision'=>'in:year,month,day', 'media','ref'=>'integer|min:1',
                'multi'=>'array|max:100',
            };
            if ($type === 'multi') $rules[$name.'.*'] = 'required|integer|min:1|distinct';
        }
        $clean = Validator::validate($data,$rules);
        foreach ($fields as [$name,$type,$limit,$required]) {
            if (!array_key_exists($name,$clean)) continue;
            $value = $clean[$name];
            if ($value === null) continue;
            if ($type === 'url' && !$this->public->safeUrl($value)) $this->fail($name,'Use a valid HTTP or HTTPS URL without embedded credentials.');
            if ($type === 'ref') {
                $target = 'App\\Models\\'.$limit;
                if (!$target::query()->whereKey($value)->exists()) $this->fail($name,'Choose an existing category.');
            }
            if ($type === 'media' && !$this->files->available(MediaAsset::find($value), $limit === 'image' ? PrivateMediaFiles::IMAGE_MIMES : PrivateMediaFiles::ALLOWED_MIMES)) {
                $this->fail($name,'Choose an existing media file of the correct type. Upload files in Media library first.');
            }
            if ($type === 'multi' && Technology::query()->whereKey($value)->count() !== count($value)) $this->fail($name,'Choose existing technologies only.');
        }
        return $clean;
    }

    private function extractTechnologies(array &$data): ?array
    {
        $ids = array_key_exists('technology_ids',$data) ? ($data['technology_ids'] ?? []) : null;
        unset($data['technology_ids']);
        return $ids;
    }

    private function syncTechnologies(Model $record, ?array $ids): void
    {
        if (!$record instanceof Project || $ids === null) return;
        $sync = [];
        foreach (array_values($ids) as $order=>$id) $sync[(int)$id] = ['sort_order'=>(int)$order];
        $record->technologies()->sync($sync);
        $this->cache->invalidate();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }
}
