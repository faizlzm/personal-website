<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{ActivityLog, MediaAsset, Profile, Project, User};
use App\Services\{AuditService, PublicationService, ResumeService, StudioDashboardService};
use Database\Seeders\PortfolioBaselineSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

final class StudioDashboardTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        // Do not migrate the shared remote development database.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || filled(config('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        }
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Safety stop: wrong effective database.');
        }
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
        $this->admin = User::factory()->create(['name' => 'Faiz Test']);
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
    }

    private function snapshot(): array
    {
        return app(StudioDashboardService::class)->snapshot($this->admin);
    }

    private function asset(string $mime='image/webp'): MediaAsset
    {
        $uuid = (string) Str::uuid();
        $path = 'media/'.$uuid.'/original.'.($mime==='application/pdf'?'pdf':'webp');
        $bytes = $mime==='application/pdf'?"%PDF-1.4\n%%EOF\n":'fixture';
        Storage::disk('local')->put($path, $bytes);
        return MediaAsset::create(['uuid'=>$uuid,'disk'=>'local','path'=>$path,'original_name'=>basename($path),'mime_type'=>$mime,'size_bytes'=>strlen($bytes),'uploaded_by'=>$this->admin->id]);
    }

    public function test_baseline_statistics_are_database_driven(): void
    {
        $data=$this->snapshot();
        $this->assertSame(['total'=>25,'draft'=>25,'published'=>0,'other'=>0,'percent'=>0], $data['totals']);
        $this->assertSame(4,$data['inventory']['Projects']['total']);
        $this->assertSame(12,$data['inventory']['Technologies']['total']);
        $this->assertSame(0,$data['ready']);
        $this->assertSame(4,$data['applicable']);
        $this->assertSame('empty',$data['checklist'][3]['state']);
        $this->assertSame(10,$data['sections']->count());
        $this->assertNull($data['preview']['photo']);
    }

    public function test_counts_distinguish_draft_pending_published_and_deleted(): void
    {
        $project=Project::firstOrFail();
        $project->forceFill(['status'=>'published','published_at'=>now()->subDay()])->save();
        $this->assertSame(1,$this->snapshot()['inventory']['Projects']['other']);
        $project->category->forceFill(['status'=>'published','published_at'=>now()->subDay()])->save();
        $this->assertSame(1,$this->snapshot()['inventory']['Projects']['published']);
        $project->forceFill(['published_at'=>now()->addDay()])->save();
        $this->assertSame(1,$this->snapshot()['inventory']['Projects']['other']);
        $project->delete();
        $this->assertSame(['total'=>3,'draft'=>3,'published'=>0,'other'=>0],$this->snapshot()['inventory']['Projects']);
    }

    public function test_readiness_requires_existing_files_and_active_resume(): void
    {
        $image=$this->asset();
        Profile::findOrFail(1)->update(['profile_photo_id'=>$image->id]);
        Project::firstOrFail()->update(['cover_id'=>$image->id]);
        $resumes=app(ResumeService::class);
        $pdf=$this->asset('application/pdf');
        $resume=$resumes->create($this->admin,$pdf,'test');
        $this->assertSame('pending',$this->snapshot()['checklist'][4]['state']);
        $resumes->activate($this->admin,$resume);
        $data=$this->snapshot();
        $this->assertSame('ready',$data['checklist'][0]['state']);
        $this->assertSame(1,$data['checklist'][1]['ready']);
        $this->assertSame('ready',$data['checklist'][4]['state']);
        $this->assertSame(route('portfolio.media.show',$image->uuid),$data['preview']['photo']);
        Storage::disk('local')->delete($image->path);
        Storage::disk('local')->delete($pdf->path);
        $data=$this->snapshot();
        $this->assertNull($data['preview']['photo']);
        $this->assertSame(0,$data['checklist'][1]['ready']);
        $this->assertSame('pending',$data['checklist'][4]['state']);
    }

    public function test_recent_activity_is_limited_and_omits_raw_summary(): void
    {
        $project=Project::firstOrFail();
        for ($i=0;$i<10;$i++) app(AuditService::class)->record($this->admin,'save_draft',$project);
        ActivityLog::latest('id')->firstOrFail()->update(['summary'=>'PRIVATE-DO-NOT-RENDER']);
        $data=$this->snapshot();
        $this->assertCount(8,$data['activity']);
        $this->assertSame('Saved draft',$data['activity'][0]['action']);
        $this->assertSame('Faiz Test',$data['activity'][0]['actor']);
        $this->assertStringNotContainsString('PRIVATE-DO-NOT-RENDER',json_encode($data['activity'],JSON_THROW_ON_ERROR));
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Saved draft')->assertDontSee('PRIVATE-DO-NOT-RENDER');
    }

    public function test_dashboard_renders_dynamic_data_and_links(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Welcome back, Faiz Test.')->assertSee('Publication overview')->assertSee('of 25 records published')
            ->assertSee('Content checklist')->assertSee('Landing page preview')->assertSee('Built with logic.')
            ->assertSee(\App\Filament\Resources\Project\ProjectResource::getUrl('create', panel: 'admin'),false)->assertSee(\App\Filament\Resources\Profile\ProfileResource::getUrl('edit', ['record'=>1], panel: 'admin'),false)->assertSee(\App\Filament\Resources\Media\MediaResource::getUrl('create', panel: 'admin'),false)->assertSee(\App\Filament\Resources\Resume\ResumeResource::getUrl('index', panel: 'admin'),false)->assertSee('V0.7')->assertSee(\App\Filament\Resources\SiteSetting\SiteSettingResource::getUrl('edit', ['record'=>1], panel: 'admin'),false)->assertSee(\App\Filament\Resources\Section\SectionResource::getUrl('index', panel: 'admin'),false)->assertSee('Section visibility')
            ->assertSee(route('portfolio.home'),false)->assertSee(route('portfolio.projects.index'),false)
            ->assertSee('studio-brand',false)->assertDontSee('FilamentInfoWidget');
    }

    public function test_guest_and_non_admin_cannot_open_dashboard(): void
    {
        $this->get('/admin')->assertRedirect();
        $user=User::factory()->create();
        $user->forceFill(['is_admin'=>false,'is_active'=>true])->save();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_inactive_admin_cannot_read_snapshot_or_dashboard(): void
    {
        $this->admin->forceFill(['is_active'=>false])->save();
        $this->actingAs($this->admin)->get('/admin')->assertForbidden();
        $this->expectException(AuthorizationException::class);
        $this->snapshot();
    }

    public function test_login_brand_and_public_frontend_remain_separate(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('studio-brand',false);
        $this->get('/')->assertOk()->assertSee('Built with logic.')->assertDontSee('studio-dashboard',false)->assertDontSee('studio-brand',false);
        $this->get('/projects')->assertOk()->assertSee('No published projects yet.');
    }
}
