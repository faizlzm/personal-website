<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\{Achievement, ActivityLog, Affiliation, Certification, Education, Experience, MediaAsset, Profile, Project, Section, Technology, User};
use Illuminate\Support\Collection;

/** Read-only admin projection. Never publishes, repairs or mutates content. */
final class StudioDashboardService
{
    private const GROUPS = [
        'Projects' => Project::class, 'Experiences' => Experience::class,
        'Achievements' => Achievement::class, 'Certifications' => Certification::class,
        'Technologies' => Technology::class, 'Education' => Education::class,
        'Affiliations' => Affiliation::class,
    ];

    public function __construct(private PrivateMediaFiles $files, private ResumeService $resumes, private PortfolioQueryService $public) {}

    public function snapshot(User $actor): array
    {
        AdminGuard::authorize($actor);
        $inventory = [];
        foreach (self::GROUPS as $label => $model) {
            $total = $model::count();
            $draft = $model::where('status', 'draft')->count();
            $query = $model::published();
            if (in_array($model, [Project::class, Technology::class], true)) {
                $query->whereHas('category', fn ($q) => $q->published());
            }
            $published = $query->count();
            $inventory[$label] = ['total' => $total, 'draft' => $draft, 'published' => $published, 'other' => max(0, $total - $draft - $published)];
        }
        $totals = [];
        foreach (['total', 'draft', 'published', 'other'] as $key) $totals[$key] = array_sum(array_column($inventory, $key));
        $totals['percent'] = $totals['total'] ? (int) round(100 * $totals['published'] / $totals['total']) : 0;

        $profile = Profile::with('photo')->find(1);
        $photoReady = $this->files->available($profile?->photo, PrivateMediaFiles::IMAGE_MIMES);
        $projects = Project::with(['cover', 'gallery.media'])->get();
        $awards = Achievement::with(['cover', 'evidence.media'])->get();
        $certifications = Certification::with('document')->get();
        $resumeReady = $this->resumes->activeFile() !== null;
        $checklist = [
            $this->check('Profile photo', (int) $photoReady, 1),
            $this->check('Project covers / screenshots', $projects->filter(fn ($p) => $this->files->available($p->cover, PrivateMediaFiles::IMAGE_MIMES) || $this->hasEvidence($p->gallery, PrivateMediaFiles::IMAGE_MIMES))->count(), $projects->count()),
            $this->check('Achievement evidence', $awards->filter(fn ($a) => $this->files->available($a->cover, PrivateMediaFiles::IMAGE_MIMES) || $this->hasEvidence($a->evidence, PrivateMediaFiles::ALLOWED_MIMES))->count(), $awards->count()),
            $this->check('Certification documents', $certifications->filter(fn ($c) => $this->files->available($c->document))->count(), $certifications->count()),
            $this->check('Active resume file', (int) $resumeReady, 1),
        ];
        $sections = Section::orderBy('sort_order')->orderBy('id')->get(['key', 'heading', 'is_visible']);
        // Never pass raw log summaries, internal paths, email, credential IDs or passwords to the view.
        $actions = ['create_content'=>'Created content','update_content'=>'Updated content','create_draft'=>'Created draft','save_draft'=>'Saved draft','publish'=>'Published content','unpublish'=>'Unpublished content','delete'=>'Deleted content','upload'=>'Uploaded media','delete_media'=>'Deleted media','create_resume'=>'Created resume','activate_resume'=>'Activated resume','deactivate_resume'=>'Deactivated resume','section_visibility'=>'Changed section visibility','update_media'=>'Updated media','update_gallery'=>'Updated gallery / evidence','delete_resume'=>'Deleted CV version','update_site_settings'=>'Updated site settings','update_section'=>'Updated section'];
        $types = array_flip(self::GROUPS) + [Profile::class=>'Profile', \App\Models\ProfileStat::class=>'Profile statistic', \App\Models\SocialLink::class=>'Social link', MediaAsset::class=>'Media', \App\Models\Resume::class=>'Resume', Section::class=>'Section', \App\Models\SiteSetting::class=>'Site settings', \App\Models\ProjectCategory::class=>'Project category', \App\Models\TechnologyCategory::class=>'Technology category'];
        $activity = ActivityLog::with('user:id,name')->latest('id')->limit(8)->get(['id','user_id','action','subject_type','created_at'])->map(fn ($log) => [
            'action' => $actions[$log->action] ?? 'Content activity',
            'subject' => $types[$log->subject_type] ?? 'Portfolio record',
            'actor' => $log->user?->name ?? 'Former administrator',
            'time' => $log->created_at?->format('d M Y, H:i') ?? '—',
        ])->all();
        $preview = [
            'name' => $profile?->full_name ?? 'Portfolio', 'role' => $profile?->professional_title ?? '',
            'headline' => $profile?->hero_headline ?? '', 'editorial' => $profile?->hero_editorial ?? '',
            'description' => $profile?->hero_description ?? '', 'eyebrow' => $profile?->hero_eyebrow ?? '',
            'photo' => $photoReady ? $this->public->media($profile->photo, true) : null,
        ];
        return compact('inventory','totals','checklist','sections','activity','preview') + [
            'ready' => count(array_filter($checklist, fn ($item) => $item['state'] === 'ready')),
            'applicable' => count(array_filter($checklist, fn ($item) => $item['state'] !== 'empty')),
            'mediaCount' => MediaAsset::count(),
            'adminName' => $actor->name,
        ];
    }

    private function hasEvidence(Collection $relations, array $mimes): bool
    {
        return $relations->contains(fn ($relation) => $this->files->available($relation->media, $mimes));
    }

    private function check(string $label, int $ready, int $total): array
    {
        return ['label'=>$label, 'ready'=>$ready, 'total'=>$total, 'state'=>$total === 0 ? 'empty' : ($ready === $total ? 'ready' : 'pending')];
    }
}
