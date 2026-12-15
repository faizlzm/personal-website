<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Filament\Resources\Section\Pages\EditSection;
use App\Filament\Resources\SiteSetting\Pages\EditSiteSetting;
use App\Models\{ActivityLog, MediaAsset, Section, SiteSetting, User};
use App\Services\{MediaService, PortfolioCacheService, PortfolioQueryService, StudioDashboardService, StudioSettingsService};
use Database\Seeders\PortfolioBaselineSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

final class StudioSiteSettingsTest extends TestCase
{
    private User $admin;
    private StudioSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:' || filled(config('database.connections.sqlite.url'))) throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        if (DB::connection()->getDriverName()!=='sqlite' || DB::connection()->getDatabaseName()!==':memory:') throw new \RuntimeException('Safety stop: wrong effective database.');
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite(); Storage::fake('local');
        $this->admin=User::factory()->create();
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
        $this->service=app(StudioSettingsService::class);
    }

    private function section(string $key): Section { return Section::where('key',$key)->firstOrFail(); }
    private function reject(callable $operation,string $field): void
    {
        try { $operation(); $this->fail('Expected rejection: '.$field); }
        catch (ValidationException $e) { $this->assertArrayHasKey($field,$e->errors()); }
    }
    private function login(): void { $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin')); }
    private function image(): MediaAsset { return app(MediaService::class)->upload($this->admin,UploadedFile::fake()->image('settings.png',320,320)); }

    public function test_defaults_preserve_baseline_navigation_and_order(): void
    {
        $context=app(PortfolioQueryService::class)->context();
        $this->assertSame(array_keys(StudioSettingsService::DEFAULT_NAV),$context['sectionOrder']);
        $this->assertSame(['home','about','experience','projects','skills','education','achievements','certifications','contact'],array_keys($context['nav']));
        $this->assertSame('faiz.',SiteSetting::findOrFail(1)->brand_text);
        $this->assertFalse($this->section('affiliations')->nav_visible);
        $this->get('/')->assertOk()->assertSeeInOrder(['id="home"','id="about"','id="affiliations"','id="experience"'],false)->assertSee('Built with logic.');
    }

    public function test_general_and_seo_settings_are_applied_and_escaped(): void
    {
        $this->service->updateSettings($this->admin,['site_name'=>'Test portfolio','brand_text'=>'Test Studio','seo_title'=>'Test SEO title','seo_description'=>'Test SEO description','footer_text'=>'<script>test()</script>']);
        $this->get('/')->assertOk()->assertSee('<title>Test SEO title</title>',false)->assertSee('content="Test SEO description"',false)->assertSee('content="Test portfolio"',false)->assertSee('Test Studio')->assertSee('<script>test()</script>')->assertDontSee('<script>test()</script>',false);
        $this->assertDatabaseHas('activity_logs',['action'=>'update_site_settings','subject_id'=>1,'summary'=>null]);
        $this->assertSame('Updated site settings',app(StudioDashboardService::class)->snapshot($this->admin)['activity'][0]['action']);
    }

    public function test_colors_animation_and_marquee_are_applied(): void
    {
        $this->service->updateSettings($this->admin,['accent_color'=>'#A13B19','background_color'=>'#FFF8F2','hero_animation'=>false,'marquee_seconds'=>36]);
        $this->get('/')->assertOk()->assertSee('--blue:#A13B19',false)->assertSee('--bg:#FFF8F2',false)->assertSee('--marquee:36s',false)->assertSee('class="hero no-motion"',false);
        $this->service->updateSettings($this->admin,['hero_animation'=>true]);
        $this->get('/')->assertDontSee('class="hero no-motion"',false);
    }

    public function test_invalid_settings_are_rejected_without_partial_writes(): void
    {
        $original=SiteSetting::findOrFail(1)->site_name;
        foreach (['accent_color'=>'red;display:none','ink_color'=>'#123','hero_animation'=>null,'marquee_seconds'=>61,'seo_title'=>str_repeat('x',161),'brand_text'=>''] as $field=>$value) {
            $this->reject(fn()=>$this->service->updateSettings($this->admin,[$field=>$value,'site_name'=>'Should not save']),$field);
        }
        $this->assertSame($original,SiteSetting::findOrFail(1)->site_name);
        $this->assertDatabaseMissing('activity_logs',['action'=>'update_site_settings']);
    }

    public function test_protected_fields_and_home_invariants(): void
    {
        $home=$this->section('home');
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['active_resume_id'=>1]),'data');
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['id'=>2]),'data');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$home,['key'=>'other']),'data');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$home,['is_visible'=>false]),'is_visible');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$home,['nav_visible'=>false]),'nav_visible');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$home,['sort_order'=>7]),'sort_order');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$home,['heading'=>'Wrong editor']),'heading');
        $this->reject(fn()=>$this->service->updateSection($this->admin,$this->section('about'),['sort_order'=>0]),'sort_order');
        $this->assertTrue($home->fresh()->is_visible);
    }

    public function test_section_visibility_and_navigation_are_independent(): void
    {
        $about=$this->section('about');
        $this->service->updateSection($this->admin,$about,['nav_visible'=>false]);
        $this->get('/')->assertOk()->assertSee('id="about"',false)->assertDontSee('data-section="about"',false);
        $this->service->updateSection($this->admin,$about,['is_visible'=>false,'nav_visible'=>true]);
        $this->get('/')->assertOk()->assertDontSee('id="about"',false)->assertDontSee('data-section="about"',false)->assertSee('href="#affiliations"',false);
        $this->get('/projects')->assertOk();
    }

    public function test_section_order_headings_and_navigation_labels_are_applied(): void
    {
        $this->service->updateSection($this->admin,$this->section('about'),['sort_order'=>20,'heading'=>'Custom about heading','subtitle'=>'Custom subtitle','nav_label'=>'My story']);
        $this->service->updateSection($this->admin,$this->section('affiliations'),['nav_visible'=>true,'subtitle'=>'Organizations subtitle']);
        $this->get('/')->assertOk()->assertSeeInOrder(['data-section="home"','data-section="affiliations"','data-section="experience"','data-section="about"'],false)->assertSeeInOrder(['id="home"','id="affiliations"','id="experience"','id="about"'],false)->assertSee('aria-label="My story"',false)->assertSee('Custom about heading')->assertSee('Custom subtitle')->assertSee('Organizations subtitle');
        $this->assertDatabaseHas('activity_logs',['action'=>'update_section','subject_id'=>$this->section('about')->id,'summary'=>null]);
    }

    public function test_branding_image_reference_controls_public_access(): void
    {
        $asset=$this->image();
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
        $this->service->updateSettings($this->admin,['logo_id'=>$asset->id,'favicon_id'=>$asset->id,'og_image_id'=>$asset->id]);
        $this->get('/')->assertOk()->assertSee(route('portfolio.media.show',$asset->uuid),false)->assertSee('property="og:image"',false)->assertSee('rel="icon"',false);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertOk();
        $this->reject(fn()=>app(MediaService::class)->delete($this->admin,$asset),'file');
        $this->service->updateSettings($this->admin,['logo_id'=>null,'favicon_id'=>null,'og_image_id'=>null]);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
    }

    public function test_branding_rejects_pdf_missing_file_and_nonexistent_id(): void
    {
        $pdf=app(MediaService::class)->upload($this->admin,UploadedFile::fake()->createWithContent('test.pdf',"%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"));
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['logo_id'=>$pdf->id]),'logo_id');
        $asset=$this->image(); Storage::disk('local')->delete($asset->path);
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['og_image_id'=>$asset->id]),'og_image_id');
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['favicon_id'=>999999]),'favicon_id');
        $this->assertNull(SiteSetting::findOrFail(1)->logo_id);
    }

    public function test_cache_invalidation_occurs_after_successful_update_not_rejection(): void
    {
        $cache=app(PortfolioCacheService::class);
        $this->assertSame('old',$cache->rememberPublic('site-test',fn()=>'old'));
        $this->reject(fn()=>$this->service->updateSettings($this->admin,['marquee_seconds'=>1]),'marquee_seconds');
        $this->assertSame('old',$cache->rememberPublic('site-test',fn()=>'wrong'));
        $this->service->updateSettings($this->admin,['site_name'=>'Cache changed']);
        $this->assertSame('new',$cache->rememberPublic('site-test',fn()=>'new'));
    }

    public function test_admin_routes_render_and_create_routes_are_not_available(): void
    {
        $this->login();
        $this->get('/admin/site-settings')->assertOk();
        $this->get('/admin/site-settings/1/edit')->assertOk()->assertSee('Website name')->assertSee('Branding')->assertSee('Appearance');
        $this->get('/admin/sections')->assertOk()->assertSee('In navigation');
        $this->get('/admin/sections/'.$this->section('about')->id.'/edit')->assertOk()->assertSee('Heading override');
        $this->get('/admin/sections/'.$this->section('home')->id.'/edit')->assertOk()->assertSee('Home is always visible and first');
        $this->get('/admin/site-settings/create')->assertNotFound();
        $this->get('/admin/sections/create')->assertNotFound();
    }

    public function test_guest_non_admin_and_inactive_admin_cannot_access_configuration(): void
    {
        $this->get('/admin/site-settings')->assertRedirect();
        $this->get('/admin/sections')->assertRedirect();
        $nonAdmin=User::factory()->create(); $nonAdmin->forceFill(['is_admin'=>false,'is_active'=>true])->save();
        $this->actingAs($nonAdmin)->get('/admin/site-settings/1/edit')->assertForbidden();
        $this->admin->forceFill(['is_active'=>false])->save();
        $this->actingAs($this->admin)->get('/admin/sections')->assertForbidden();
        $this->expectException(AuthorizationException::class);
        $this->service->updateSettings($this->admin,['site_name'=>'Unauthorized']);
    }

    public function test_livewire_site_settings_form_saves_through_service(): void
    {
        $this->login();
        Livewire::test(EditSiteSetting::class,['record'=>1])->fillForm(['site_name'=>'Livewire settings','brand_text'=>'Livewire Studio'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Livewire settings',SiteSetting::findOrFail(1)->site_name);
        $this->assertDatabaseHas('activity_logs',['action'=>'update_site_settings']);
    }

    public function test_livewire_section_form_saves_through_service(): void
    {
        $this->login(); $about=$this->section('about');
        Livewire::test(EditSection::class,['record'=>$about->getRouteKey()])->fillForm(['heading'=>'Livewire section','nav_label'=>'Custom label','nav_visible'=>false])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Livewire section',$about->fresh()->heading);
        $this->assertFalse($about->fresh()->nav_visible);
        $this->assertDatabaseHas('activity_logs',['action'=>'update_section','subject_id'=>$about->id]);
    }
    public function test_livewire_home_editor_only_saves_navigation_label(): void
    {
        $this->login(); $home=$this->section('home');
        Livewire::test(EditSection::class,['record'=>$home->getRouteKey()])->fillForm(['nav_label'=>'Start'])->call('save')->assertHasNoFormErrors();
        $home->refresh();
        $this->assertSame('Start',$home->nav_label);
        $this->assertTrue($home->is_visible);
        $this->assertTrue($home->nav_visible);
        $this->assertEquals(0,$home->sort_order);
    }
}
