<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Filament\Resources\Project\Pages\{CreateProject, EditProject, ListProject};
use App\Models\{Affiliation, MediaAsset, Profile, Project, ProjectCategory, Section, User};
use App\Services\{MediaService, ResumeService, StudioContentService, StudioSettingsService};
use Database\Seeders\PortfolioBaselineSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Route, Storage};
use Livewire\Livewire;
use Tests\TestCase;

final class PortfolioFinalIntegrationTest extends TestCase
{
    private User $admin;
    private StudioContentService $cms;

    protected function setUp(): void
    {
        parent::setUp();
        // Do not use RefreshDatabase before these guards: the real DB lives on Hostinger.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || filled(config('database.connections.sqlite.url')) || config('cache.default') !== 'array') {
            throw new \RuntimeException('Safety stop: testing SQLite :memory: and array cache required.');
        }
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Safety stop: wrong effective database.');
        }
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
        config(['app.url'=>'https://portfolio.example.test', 'app.debug'=>false]);
        $this->admin=User::factory()->create();
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
        $this->cms=app(StudioContentService::class);
    }

    private function image(): MediaAsset
    {
        return app(MediaService::class)->upload($this->admin, UploadedFile::fake()->image('qa.png', 320, 240));
    }

    private function category(): ProjectCategory
    {
        return $this->cms->publish($this->admin, ProjectCategory::firstOrFail());
    }

    private function project(ProjectCategory $category, MediaAsset $cover, string $title, bool $publish=true): Project
    {
        $project=$this->cms->create($this->admin, Project::class, [
            'title'=>$title,'short_description'=>'Integration test only','category_id'=>$category->id,'cover_id'=>$cover->id,
        ]);
        return $publish ? $this->cms->publish($this->admin,$project) : $project;
    }

    private function sitemapUrls(): array
    {
        $response=$this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type','application/xml; charset=UTF-8');
        $document=new \DOMDocument();
        $this->assertTrue($document->loadXML($response->getContent(), LIBXML_NONET));
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9',$document->documentElement->namespaceURI);
        return array_map(static fn($node)=>$node->textContent, iterator_to_array($document->getElementsByTagNameNS('http://www.sitemaps.org/schemas/sitemap/0.9','loc')));
    }

    public function test_admin_livewire_to_public_publish_edit_unpublish_and_media(): void
    {
        $category=$this->category(); $cover=$this->image();
        $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(CreateProject::class)->fillForm([
            'title'=>'QA lifecycle project','category_id'=>$category->id,'short_description'=>'Before publication','cover_id'=>$cover->id,'is_featured'=>true,'sort_order'=>0,
        ])->call('create')->assertHasNoFormErrors();
        $project=Project::where('slug','qa-lifecycle-project')->firstOrFail();
        $path='/projects/'.$project->slug; $media=route('portfolio.media.show',$cover->uuid);
        $this->get($path)->assertNotFound(); $this->get($media)->assertNotFound();
        $this->get('/')->assertDontSee($project->title);
        $this->assertNotContains('https://portfolio.example.test'.$path,$this->sitemapUrls());
        Livewire::test(ListProject::class)->callAction(TestAction::make('publish')->table($project));
        $this->get('/')->assertSee($project->title); $this->get('/projects')->assertSee($project->title);
        $this->get($path)->assertOk()->assertSee('Before publication'); $this->get($media)->assertOk();
        $this->assertContains('https://portfolio.example.test'.$path,$this->sitemapUrls());
        Livewire::test(EditProject::class,['record'=>$project->getRouteKey()])->fillForm(['short_description'=>'Updated live content'])->call('save')->assertHasNoFormErrors();
        $this->get($path)->assertOk()->assertSee('Updated live content');
        Livewire::test(ListProject::class)->callAction(TestAction::make('unpublish')->table($project->fresh()));
        $this->get($path)->assertNotFound(); $this->get($media)->assertNotFound();
        $this->get('/projects')->assertDontSee($project->title);
        $this->assertNotContains('https://portfolio.example.test'.$path,$this->sitemapUrls());
        $this->assertDatabaseHas('activity_logs',['action'=>'publish','subject_id'=>$project->id,'subject_type'=>Project::class,'summary'=>null]);
        $this->assertDatabaseHas('activity_logs',['action'=>'unpublish','subject_id'=>$project->id,'subject_type'=>Project::class,'summary'=>null]);
    }

    public function test_private_draft_media_preview_is_admin_only_and_not_cacheable(): void
    {
        $cover=$this->image();
        $project=$this->project($this->category(),$cover,'QA private preview',false);
        $preview=route('portfolio.media.preview',$cover->uuid);
        $public=route('portfolio.media.show',$cover->uuid);
        $this->get($preview)->assertForbidden();
        $this->get($public)->assertNotFound();
        $this->actingAs($this->admin);
        $response=$this->get($preview)->assertOk()->assertHeader('X-Robots-Tag','noindex');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->get($public)->assertNotFound();
        $this->get('/projects/'.$project->slug)->assertNotFound();
    }

    public function test_sitemap_excludes_drafts_future_deleted_and_unpublished_category(): void
    {
        $cover=$this->image(); $category=$this->category();
        $public=$this->project($category,$cover,'QA public');
        $this->project($category,$cover,'QA draft',false);
        $future=$this->project($category,$cover,'QA future');
        $future->forceFill(['published_at'=>now()->addDay()])->save();
        $deleted=$this->project($category,$cover,'QA deleted'); $this->cms->delete($this->admin,$deleted);
        $other=$this->cms->publish($this->admin,$this->cms->create($this->admin,ProjectCategory::class,['name'=>'QA other category']));
        $hidden=$this->project($other,$cover,'QA hidden category');
        // Deliberate fixture corruption to prove read-side defense independently of CMS rules.
        $other->forceFill(['status'=>'draft','published_at'=>null])->save();
        $urls=$this->sitemapUrls();
        $this->assertSame(['https://portfolio.example.test/','https://portfolio.example.test/projects','https://portfolio.example.test/projects/'.$public->slug],$urls);
        $this->get('/projects/'.$hidden->slug)->assertNotFound();
    }

    public function test_hiding_home_projects_keeps_catalogue_and_sitemap_public(): void
    {
        $project=$this->project($this->category(),$this->image(),'QA catalogue');
        app(StudioSettingsService::class)->updateSection($this->admin,Section::where('key','projects')->firstOrFail(),['is_visible'=>false]);
        $this->get('/')->assertOk()->assertDontSee('id="projects"',false);
        $this->get('/projects/'.$project->slug)->assertOk();
        $this->assertContains('https://portfolio.example.test/projects/'.$project->slug,$this->sitemapUrls());
    }

    public function test_canonical_urls_use_configured_origin_and_ignore_tracking_query(): void
    {
        $project=$this->project($this->category(),$this->image(),'QA SEO');
        $this->get('/?utm_source=qa')->assertOk()->assertSee('rel="canonical" href="https://portfolio.example.test/"',false);
        $this->get('/projects?utm_source=qa')->assertOk()->assertSee('rel="canonical" href="https://portfolio.example.test/projects"',false);
        $this->get('/projects/'.$project->slug.'?utm_source=qa')->assertOk()->assertSee('property="og:url" content="https://portfolio.example.test/projects/'.$project->slug.'"',false);
        $this->get('/projects?category='.$project->category->slug.'&utm_source=qa')->assertOk()->assertSee('rel="canonical" href="https://portfolio.example.test/projects?category='.$project->category->slug.'"',false);
    }

    public function test_paginated_catalogue_has_own_canonical_and_rejects_bad_pages(): void
    {
        $category=$this->category(); $cover=$this->image();
        for($i=1;$i<=13;$i++) $this->project($category,$cover,'QA pagination '.$i);
        $url='/projects?category='.$category->slug;
        $this->get($url.'&page=2&utm_source=qa')->assertOk()->assertSee('rel="canonical" href="https://portfolio.example.test/projects?category='.$category->slug.'&amp;page=2"',false)->assertSee('2 / 2');
        foreach (['/projects?page=0','/projects?page=-1','/projects?page[]=2','/projects?page=9999999999999999','/projects?page=3','/projects?category[]=qa'] as $invalid) $this->get($invalid)->assertNotFound();
    }

    public function test_development_robots_and_public_security_headers(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type','text/plain; charset=UTF-8')->assertSee('Disallow: /')->assertDontSee('Sitemap:');
        $response=$this->get('/')->assertOk()->assertHeader('X-Robots-Tag','noindex')->assertHeader('X-Frame-Options','SAMEORIGIN')->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('Referrer-Policy','strict-origin-when-cross-origin');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $response->assertSee('name="robots" content="noindex, nofollow"',false)->assertSee('id="main-content" tabindex="-1"',false);
    }

    public function test_production_robots_allow_public_site_and_reference_sitemap(): void
    {
        $original=$this->app->environment();
        try {
            // Only change environment flag after isolated DB setup; no writes here.
            $this->app->instance('env','production');
            $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: https://portfolio.example.test/sitemap.xml');
            $response=$this->get('/')->assertOk()->assertDontSee('name="robots" content="noindex, nofollow"',false);
            $this->assertFalse($response->headers->has('X-Robots-Tag'));
        } finally { $this->app->instance('env',$original); }
    }

    public function test_cv_activation_switch_and_deactivation_are_public_immediately(): void
    {
        $media=app(MediaService::class); $resumes=app(ResumeService::class);
        $a=$media->upload($this->admin,UploadedFile::fake()->createWithContent('a.pdf',"%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"));
        $b=$media->upload($this->admin,UploadedFile::fake()->createWithContent('b.pdf',"%PDF-1.4\n2 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"));
        $first=$resumes->create($this->admin,$a,'QA v1'); $second=$resumes->create($this->admin,$b,'QA v2');
        $this->get('/cv/download')->assertNotFound();
        $resumes->activate($this->admin,$first); $this->get('/')->assertDontSee('View CV (Unavailable)');
        $this->get('/cv/download')->assertOk()->assertDownload('CV.pdf');
        $resumes->activate($this->admin,$second);
        $this->get(route('portfolio.media.show',$a->uuid))->assertNotFound();
        $this->get('/cv/download')->assertOk()->assertDownload('CV.pdf');
        $resumes->deactivate($this->admin); $this->get('/cv/download')->assertNotFound();
        $this->get('/')->assertSee('View CV (Unavailable)');
    }

    public function test_custom_error_pages_preserve_status_and_hide_exception_messages(): void
    {
        foreach ([403,419,500] as $code) Route::get('/__qa-error-'.$code,static fn()=>abort($code,'QA private exception detail'));
        $this->get('/__qa-error-403')->assertForbidden()->assertSee('Access denied')->assertDontSee('QA private exception detail');
        $this->get('/missing-qa-page')->assertNotFound()->assertSee('Page not found');
        $this->get('/__qa-error-419')->assertStatus(419)->assertSee('Session expired')->assertDontSee('QA private exception detail');
        $this->get('/__qa-error-500')->assertStatus(500)->assertSee('Something went wrong')->assertDontSee('QA private exception detail');
    }

    public function test_affiliation_motion_control_and_profile_edit_render_publicly(): void
    {
        $cover=$this->image();
        $record=$this->cms->create($this->admin,Affiliation::class,['name'=>'QA organization','logo_id'=>$cover->id]);
        $this->cms->publish($this->admin,$record);
        $this->cms->update($this->admin,Profile::findOrFail(1),['hero_headline'=>'QA updated headline']);
        $this->get('/')->assertOk()->assertSee('QA updated headline')->assertSee('QA organization')->assertSee('data-affiliate-toggle',false)->assertSee('aria-controls="affiliate-window"',false);
    }
}
