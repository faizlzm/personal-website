<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{MediaAsset, Resume, SiteSetting, User};
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ResumeService
{
    public function __construct(private PortfolioWriteLock $lock, private PrivateMediaFiles $files, private AuditService $audit, private PortfolioCacheService $cache) {}

    public function create(User $actor, MediaAsset $asset, string $version, ?string $issuedOn = null): Resume
    {
        AdminGuard::authorize($actor);
        Validator::validate(['version'=>$version,'issued_on'=>$issuedOn], ['version'=>'required|string|max:80','issued_on'=>'nullable|date_format:Y-m-d']);
        return $this->lock->run(function () use ($actor,$asset,$version,$issuedOn) {
            AdminGuard::authorize($actor);
            $this->requirePdf(MediaAsset::find($asset->getKey()));
            $resume = Resume::create(['file_id'=>$asset->getKey(),'version'=>$version,'issued_on'=>$issuedOn]);
            $this->audit->record($actor,'create_resume',$resume);
            return $resume;
        });
    }

    public function activate(User $actor, Resume $resume): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor,$resume) {
            AdminGuard::authorize($actor);
            $resume = Resume::with('file')->findOrFail($resume->getKey());
            $this->requirePdf($resume->file);
            $settings = SiteSetting::findOrFail(1);
            $settings->active_resume_id = $resume->getKey(); $settings->save();
            $this->audit->record($actor,'activate_resume',$resume); $this->cache->invalidate();
        });
    }

    public function deactivate(User $actor): void
    {
        AdminGuard::authorize($actor);
        $this->lock->run(function () use ($actor) {
            AdminGuard::authorize($actor);
            $settings = SiteSetting::findOrFail(1);
            if (!$settings->active_resume_id) return;
            $settings->active_resume_id = null; $settings->save();
            $this->audit->record($actor,'deactivate_resume',$settings); $this->cache->invalidate();
        });
    }

    public function activeFile(): ?MediaAsset
    {
        $asset = SiteSetting::with('activeResume.file')->find(1)?->activeResume?->file;
        return $this->files->available($asset,['application/pdf']) ? $asset : null;
    }

    private function requirePdf(?MediaAsset $asset): void
    {
        if (!$this->files->available($asset,['application/pdf'])) throw ValidationException::withMessages(['file_id'=>'An existing PDF is required.']);
    }
}
