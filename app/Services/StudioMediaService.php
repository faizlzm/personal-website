<?php

declare(strict_types=1);
namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\{Achievement, MediaAsset, Project, Resume, SiteSetting, User};
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class StudioMediaService
{
    public function __construct(private PortfolioWriteLock $lock, private PrivateMediaFiles $files, private AuditService $audit, private PortfolioCacheService $cache, private ResumeService $resumes) {}

    public function updateAlt(User $actor, MediaAsset $asset, ?string $alt): void
    {
        AdminGuard::authorize($actor);
        Validator::validate(['alt_text'=>$alt], ['alt_text'=>'nullable|string|max:255']);
        $this->lock->run(function () use ($actor,$asset,$alt) {
            AdminGuard::authorize($actor);
            $asset=MediaAsset::query()->lockForUpdate()->findOrFail($asset->getKey());
            $asset->fill(['alt_text'=>$alt])->save();
            $this->audit->record($actor,'update_media',$asset);
            $this->cache->invalidate();
        });
    }

    /** Explicit draft-only editor. No automatic relationship persistence. */
    public function replaceGallery(User $actor, Project|Achievement $parent, array $rows): void
    {
        AdminGuard::authorize($actor);
        $data=Validator::validate(['items'=>$rows], [
            'items'=>'present|array|max:20', 'items.*'=>'array:media_id,label,caption',
            'items.*.media_id'=>'required|integer|min:1|distinct',
            'items.*.label'=>'nullable|string|max:150','items.*.caption'=>'nullable|string|max:500',
        ]);
        $this->lock->run(function () use ($actor,$parent,$data) {
            AdminGuard::authorize($actor);
            $parent=$parent->newQuery()->lockForUpdate()->findOrFail($parent->getKey());
            if ($parent->status !== PublicationStatus::Draft) $this->fail('items','Unpublish this record before editing its media.');
            $mimes=$parent instanceof Project?PrivateMediaFiles::IMAGE_MIMES:PrivateMediaFiles::ALLOWED_MIMES;
            foreach ($data['items'] as $row) {
                if (!$this->files->available(MediaAsset::find($row['media_id']),$mimes)) $this->fail('items','Select existing files of the correct type.');
            }
            $relation=$parent instanceof Project?$parent->gallery():$parent->evidence();
            $relation->delete();
            foreach (array_values($data['items']) as $order=>$row) {
                $relation->create(['media_id'=>$row['media_id'],'label'=>$row['label']??null,'caption'=>$row['caption']??null,'sort_order'=>$order]);
            }
            $this->audit->record($actor,'update_gallery',$parent);
            $this->cache->invalidate();
        });
    }

    public function deactivateResume(User $actor, Resume $resume): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor,$resume) {
            AdminGuard::authorize($actor);
            if ((int)SiteSetting::findOrFail(1)->active_resume_id !== (int)$resume->getKey()) $this->fail('file_id','This resume is no longer active. Refresh the list.');
            $this->resumes->deactivate($actor);
        });
    }

    public function deleteResume(User $actor, Resume $resume): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor,$resume) {
            AdminGuard::authorize($actor);
            $resume=Resume::query()->lockForUpdate()->findOrFail($resume->getKey());
            if ((int)SiteSetting::findOrFail(1)->active_resume_id === (int)$resume->getKey()) $this->fail('file_id','Deactivate this resume before deleting its version.');
            $this->audit->record($actor,'delete_resume',$resume);
            $resume->delete();
            $this->cache->invalidate();
        });
    }

    private function fail(string $field,string $message): never { throw ValidationException::withMessages([$field=>$message]); }
}
