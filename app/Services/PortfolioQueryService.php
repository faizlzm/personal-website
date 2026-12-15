<?php

declare(strict_types=1);
namespace App\Services;

use App\Models\{Profile, SiteSetting, Section, Project, ProjectCategory, Technology, TechnologyCategory, Experience, Education, Affiliation, Achievement, Certification, MediaAsset};
use Illuminate\Database\Eloquent\Builder;

/** Public read model. Live publication checks intentionally precede any future caching. */
final class PortfolioQueryService
{
    public function __construct(private PrivateMediaFiles $files, private ResumeService $resumes) {}

    public function context(): array
    {
        $profile = Profile::with(['photo','stats'=>fn($q)=>$q->where('is_visible',true)->orderBy('sort_order')->orderBy('id'), 'socialLinks'=>fn($q)=>$q->where('is_visible',true)->orderBy('sort_order')->orderBy('id')])->find(1);
        $settings = SiteSetting::with(['logo','favicon','ogImage'])->find(1);
        $sections = Section::orderBy('sort_order')->orderBy('id')->get()->keyBy('key');
        $visible = fn(string $key): bool => $key === 'home' || (bool) $sections->get($key)?->is_visible;
        // The allowlist prevents arbitrary view names and fixes Home first, regardless of persisted order.
        $sectionOrder = ['home', ...$sections->keys()->filter(fn ($key) => $key !== 'home' && isset(StudioSettingsService::DEFAULT_NAV[$key]) && $visible($key))->values()->all()];
        $nav = [];
        foreach ($sectionOrder as $key) {
            $section = $sections->get($key);
            if ($key !== 'home' && !($section?->nav_visible ?? ($key !== 'affiliations'))) continue;
            [$label,$icon] = StudioSettingsService::DEFAULT_NAV[$key];
            $nav[$key] = [$section?->nav_label ?: $label, $icon];
        }
        $sectionNumbers = [];
        foreach ($sectionOrder as $key) if (!in_array($key,['home','affiliations'],true)) $sectionNumbers[$key] = count($sectionNumbers)+1;
        $colors = [];
        foreach (['blue'=>['accent_color','#C45120'],'bg'=>['background_color','#FAF9F6'],'ink'=>['ink_color','#142338'],'soft'=>['soft_color','#F8D5BA'],'line'=>['border_color','#E8E3DC']] as $key=>[$field,$default]) {
            $value = $settings?->{$field}; $colors[$key] = is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D',$value) ? $value : $default;
        }
        return compact('profile','settings','sections','visible','nav','colors','sectionOrder','sectionNumbers') + ['query'=>$this,'hasResume'=>$this->resumes->activeFile() !== null];
    }

    public function home(): array
    {
        $data = $this->context(); $v = $data['visible'];
        return $data + [
            'affiliations'=>$v('affiliations') ? $this->ordered(Affiliation::published()->with('logo'))->get() : collect(),
            'experiences'=>$v('experience') ? $this->ordered(Experience::published()->with('logo'))->get() : collect(),
            'projects'=>$v('projects') ? $this->projects()->where('is_featured',true)->limit(6)->get() : collect(),
            'technologies'=>$v('skills') ? $this->ordered(Technology::published()->whereHas('category',fn($q)=>$q->published())->with(['category','icon']))->get() : collect(),
            'education'=>$v('education') ? $this->ordered(Education::published()->with('logo'))->get() : collect(),
            'achievements'=>$v('achievements') ? $this->ordered(Achievement::published()->with(['cover','evidence'=>fn($q)=>$q->orderBy('sort_order')->orderBy('id'),'evidence.media']))->get() : collect(),
            'certifications'=>$v('certifications') ? $this->ordered(Certification::published()->with(['thumbnail','document']))->get() : collect(),
        ];
    }

    public function publishedProjects(): Builder
    {
        return Project::published()->whereHas('category', fn($q) => $q->published());
    }

    public function projects(): Builder
    {
        return $this->ordered($this->publishedProjects()->with(['category','cover','gallery'=>fn($q)=>$q->orderBy('sort_order')->orderBy('id'),'gallery.media','technologies'=>fn($q)=>$q->published()->whereHas('category',fn($c)=>$c->published())]));
    }

    public function categories()
    {
        return $this->ordered(ProjectCategory::published()->whereHas('projects',fn($q)=>$q->published()))->get();
    }

    private function ordered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    /** Called only for assets referenced by already selected public records. Controller rechecks visibility. */
    public function media(?MediaAsset $asset, bool $imageOnly=false, bool $thumb=false): ?string
    {
        if (!$this->files->available($asset,$imageOnly ? PrivateMediaFiles::IMAGE_MIMES : PrivateMediaFiles::ALLOWED_MIMES)) return null;
        if ($thumb && $this->files->validPath($asset,true) && $this->files->disk()->exists($asset->thumbnail_path)) return route('portfolio.media.thumbnail',$asset->uuid);
        return route('portfolio.media.show',$asset->uuid);
    }

    public function safeUrl(?string $url): ?string
    {
        if (!$url || preg_match('/[\x00-\x20\x7f]/',$url) || !filter_var($url,FILTER_VALIDATE_URL)) return null;
        $parts=parse_url($url);
        return in_array(strtolower($parts['scheme']??''),['http','https'],true) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) ? $url : null;
    }

    public function period($record): string
    {
        if ($record->period_label) return $record->period_label;
        $format=fn($date,$precision)=>$date?->format(match($precision){'year'=>'Y','month'=>'M Y',default=>'d M Y'}) ?? '';
        return trim($format($record->start_on,$record->start_precision).' – '.($record->is_current?'Present':$format($record->end_on,$record->end_precision))," \t–");
    }
}
