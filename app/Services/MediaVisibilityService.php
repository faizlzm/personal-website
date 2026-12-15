<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{Achievement, Affiliation, Certification, Education, Experience, MediaAsset, Profile, Project, Resume, Section, SiteSetting, Technology};
use Illuminate\Support\Facades\DB;

final class MediaVisibilityService
{
    private function visible(string $key): bool
    {
        return $key === 'home' || Section::query()->where('key', $key)->where('is_visible', true)->exists();
    }

    /** Check current DB references, not cache, UUID secrecy, or uploader identity. */
    public function isPublic(MediaAsset $asset): bool
    {
        $id = $asset->getKey();
        if (!$id || !$asset->exists) return false;
        if (Profile::query()->whereKey(1)->where('profile_photo_id', $id)->exists()) return true;
        if (SiteSetting::query()->whereKey(1)->where(fn ($q) => $q->where('logo_id', $id)->orWhere('favicon_id', $id)->orWhere('og_image_id', $id))->exists()) return true;
        if (Resume::query()->where('file_id', $id)->whereIn('id', SiteSetting::query()->whereKey(1)->select('active_resume_id'))->exists()) return true;
        $projects = Project::published()->whereHas('category', fn ($q) => $q->published());
        // Catalogue and case studies stay public independently of Home's projects section.
        if ((clone $projects)->where(fn ($q) => $q->where('cover_id', $id)->orWhereHas('gallery', fn ($q) => $q->where('media_id', $id)))->exists()) return true;
        foreach (['affiliations' => Affiliation::class, 'experience' => Experience::class, 'education' => Education::class] as $section => $model) {
            if ($this->visible($section) && $model::published()->where('logo_id', $id)->exists()) return true;
        }
        if ($this->visible('achievements') && Achievement::published()->where(fn ($q) => $q->where('cover_id', $id)->orWhereHas('evidence', fn ($q) => $q->where('media_id', $id)))->exists()) return true;
        if ($this->visible('certifications') && Certification::published()->where(fn ($q) => $q->where('thumbnail_id', $id)->orWhere('document_id', $id))->exists()) return true;
        $tech = Technology::published()->whereHas('category', fn ($q) => $q->published())->where('icon_id', $id);
        return $this->visible('skills') ? $tech->exists() : $tech->whereHas('projects', fn ($q) => $q->published()->whereHas('category', fn ($q) => $q->published()))->exists();
    }

    /** Raw tables deliberately include drafts, soft-deleted rows and inactive resumes. */
    public function isReferenced(MediaAsset $asset): bool
    {
        $refs = [
            'profiles' => ['profile_photo_id'], 'site_settings' => ['logo_id', 'favicon_id', 'og_image_id'],
            'resumes' => ['file_id'], 'projects' => ['cover_id'], 'project_media' => ['media_id'],
            'technologies' => ['icon_id'], 'affiliations' => ['logo_id'], 'experiences' => ['logo_id'],
            'educations' => ['logo_id'], 'achievements' => ['cover_id'], 'achievement_media' => ['media_id'],
            'certifications' => ['thumbnail_id', 'document_id'],
        ];
        foreach ($refs as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $asset->getKey())->exists()) return true;
            }
        }
        return false;
    }
}
