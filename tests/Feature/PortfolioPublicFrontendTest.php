<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Models\{Achievement, Certification, MediaAsset, Profile, Project, ProjectCategory, Section, SiteSetting, Technology, TechnologyCategory, User};
use App\Services\{PublicationService, ResumeService};
use Database\Seeders\PortfolioBaselineSeeder;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

final class PortfolioPublicFrontendTest extends TestCase
{
    private User $admin;
    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:' || filled(config('database.connections.sqlite.url'))) throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        if (DB::connection()->getDriverName()!=='sqlite' || DB::connection()->getDatabaseName()!==':memory:') throw new \RuntimeException('Safety stop: wrong effective database.');
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite(); Storage::fake('local');
        $this->admin=User::factory()->create(); $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
    }
    private function asset(string $mime='image/webp'): MediaAsset
    {
        $uuid=(string)Str::uuid(); $path='media/'.$uuid.'/original.'.($mime==='application/pdf'?'pdf':'webp');
        $bytes=$mime==='application/pdf'?"%PDF-1.4\n%%EOF\n":'fixture'; Storage::disk('local')->put($path,$bytes);
        return MediaAsset::create(['uuid'=>$uuid,'disk'=>'local','path'=>$path,'original_name'=>basename($path),'mime_type'=>$mime,'size_bytes'=>strlen($bytes),'uploaded_by'=>$this->admin->id]);
    }
    private function project(bool $featured=true, string $title='Public case study'): Project
    {
        $publication=app(PublicationService::class);
        $category=$publication->publish($this->admin,ProjectCategory::firstOrFail());
        $draft=$publication->createDraft($this->admin,Project::class,['title'=>$title,'short_description'=>'A real test description','category_id'=>$category->id,'cover_id'=>$this->asset()->id,'is_featured'=>$featured]);
        return $publication->publish($this->admin,$draft);
    }
    public function test_home_renders_profile_and_no_seeded_drafts(): void
    {
        $this->get('/')->assertOk()->assertSee('Built with logic.')->assertSee('Designed with purpose.')->assertSee('Academic GPA')->assertSee('View CV (Unavailable)')->assertDontSee('MGM Laboratories Inventory')->assertDontSee('Capstone Project Showcase')->assertDontSee('Fullstack Developer Intern')->assertDontSee('Certification title');
        $this->get('/projects')->assertOk()->assertSee('No published projects yet.');
    }
    public function test_public_projects_featured_and_catalogue(): void
    {
        $featured=$this->project(); $other=$this->project(false,'Nonfeatured case study');
        $this->get('/')->assertOk()->assertSee($featured->title)->assertDontSee($other->title);
        $this->get('/projects')->assertOk()->assertSee($featured->title)->assertSee($other->title);
        $this->get('/projects?category='.$featured->category->slug)->assertOk()->assertSee($featured->title);
        $this->get('/projects?category=missing')->assertNotFound();
        $this->get('/projects/'.$featured->slug)->assertOk()->assertSee($featured->title)->assertSee('A real test description')->assertSee(route('portfolio.media.show',$featured->cover->uuid),false);
        $this->get('/projects/'.$other->slug)->assertOk();
    }
    public function test_draft_future_soft_deleted_and_unpublished_category_are_hidden(): void
    {
        $project=$this->project(); $slug=$project->slug;
        app(PublicationService::class)->unpublish($this->admin,$project);
        $this->get('/projects/'.$slug)->assertNotFound(); $this->get('/')->assertDontSee($project->title);
        $project->refresh()->forceFill(['status'=>'published','published_at'=>now()->addDay()])->save();
        $this->get('/projects/'.$slug)->assertNotFound();
        $project->forceFill(['published_at'=>now()->subDay()])->save(); $project->category->forceFill(['status'=>'draft','published_at'=>null])->save();
        $this->get('/projects/'.$slug)->assertNotFound();
        $project->category->forceFill(['status'=>'published','published_at'=>now()->subDay()])->save(); $project->delete();
        $this->get('/projects/'.$slug)->assertNotFound();
    }
    public function test_hidden_section_removes_nav_and_content_but_catalogue_remains_public(): void
    {
        $project=$this->project(); $service=app(PublicationService::class);
        $service->setSectionVisibility($this->admin,Section::where('key','projects')->firstOrFail(),false);
        $this->get('/')->assertOk()->assertDontSee('id="projects"',false)->assertDontSee('data-section="projects"',false)->assertDontSee($project->title);
        $this->get('/projects/'.$project->slug)->assertOk();
    }
    public function test_hidden_credential_and_evidence_visibility(): void
    {
        $asset=$this->asset('application/pdf'); $publication=app(PublicationService::class);
        $cert=$publication->createDraft($this->admin,Certification::class,['title'=>'Actual test credential','issuer'=>'Test issuer','issued_on'=>'2025-01-01','document_id'=>$asset->id,'credential_id'=>'PRIVATE-123','show_credential_id'=>false]);
        $this->get('/')->assertDontSee($cert->title)->assertDontSee($asset->uuid);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
        $cert=$publication->publish($this->admin,$cert);
        $this->get('/')->assertSee($cert->title)->assertSee($asset->uuid)->assertDontSee('PRIVATE-123');
        $publication->setSectionVisibility($this->admin,Section::where('key','certifications')->firstOrFail(),false);
        $this->get('/')->assertDontSee($cert->title)->assertDontSee($asset->uuid);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
    }
    public function test_cv_cta_requires_active_existing_pdf(): void
    {
        $service=app(ResumeService::class); $asset=$this->asset('application/pdf'); $resume=$service->create($this->admin,$asset,'test');
        $this->get('/')->assertSee('View CV (Unavailable)')->assertDontSee(route('portfolio.cv.download'),false);
        $service->activate($this->admin,$resume); $this->get('/')->assertSee(route('portfolio.cv.download'),false)->assertDontSee('View CV (Unavailable)');
        $service->deactivate($this->admin); $this->get('/')->assertDontSee(route('portfolio.cv.download'),false);
    }
    public function test_public_text_is_escaped_and_untrusted_urls_rejected(): void
    {
        $profile=Profile::findOrFail(1); $profile->update(['hero_description'=>'<script>alert(1)</script>']);
        $profile->socialLinks()->create(['platform'=>'Unsafe link','url'=>'javascript:alert(1)','is_visible'=>true]);
        $profile->socialLinks()->create(['platform'=>'Valid link','url'=>'https://example.org','is_visible'=>true]);
        $this->get('/')->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>',false)->assertDontSee('javascript:alert(1)',false)->assertSee('https://example.org',false);
    }
    public function test_published_technology_category_required(): void
    {
        $pub=app(PublicationService::class); $category=$pub->publish($this->admin,TechnologyCategory::firstOrFail());
        $tech=$pub->createDraft($this->admin,Technology::class,['name'=>'Test published technology','category_id'=>$category->id]);
        $pub->publish($this->admin,$tech); $this->get('/')->assertSee($tech->name);
        $category->forceFill(['status'=>'draft','published_at'=>null])->save(); $this->get('/')->assertDontSee($tech->name);
    }
}
