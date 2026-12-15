<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\{Achievement, ActivityLog, Certification, Education, MediaAsset, Project, ProjectCategory, Section, SiteSetting, User};
use App\Services\{MediaService, MediaVisibilityService, PortfolioCacheService, PublicationService, ResumeService};
use Database\Seeders\PortfolioBaselineSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Gate, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PortfolioCoreServicesTest extends TestCase
{
    private User $admin;
    private PublicationService $publication;

    protected function setUp(): void
    {
        parent::setUp();
        // No RefreshDatabase trait: check the target BEFORE invoking migrations.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || filled(config('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Safety stop: testing requires SQLite :memory: with an empty DB_URL.');
        }
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Safety stop: effective database is not SQLite :memory:.');
        }
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        Storage::fake('local');
        $this->admin=User::factory()->create();
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
        $this->publication=app(PublicationService::class);
    }

    private function asset(string $mime='image/webp'): MediaAsset
    {
        $uuid=(string) Str::uuid(); $path='media/'.$uuid.'/original.'.($mime==='application/pdf'?'pdf':'webp');
        $bytes=$mime==='application/pdf'?"%PDF-1.4\n%%EOF\n":'fixture (authorization test only)';
        Storage::disk('local')->put($path,$bytes);
        return MediaAsset::create(['uuid'=>$uuid,'disk'=>'local','path'=>$path,'original_name'=>basename($path),'mime_type'=>$mime,'size_bytes'=>strlen($bytes),'uploaded_by'=>$this->admin->id]);
    }
    private function category(): ProjectCategory
    {
        return $this->publication->publish($this->admin,ProjectCategory::firstOrFail());
    }
    private function draftProject(?MediaAsset $asset=null): Project
    {
        return $this->publication->createDraft($this->admin,Project::class,['title'=>'A test project','short_description'=>'A test description','category_id'=>$this->category()->id,'cover_id'=>$asset?->id]);
    }
    private function rejects(callable $operation,string $field): void
    {
        try { $operation(); $this->fail('Expected validation error for '.$field); }
        catch (ValidationException $e) { $this->assertArrayHasKey($field,$e->errors()); }
    }

    public function test_draft_publish_unpublish_and_audit(): void
    {
        $project=$this->draftProject($this->asset());
        $this->assertSame(PublicationStatus::Draft,$project->status);
        $this->assertNull($project->published_at);
        $project=$this->publication->publish($this->admin,$project);
        $this->assertTrue(Project::published()->whereKey($project->id)->exists());
        $this->assertNotNull($project->published_at);
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$project,['title'=>'Changed']),'status');
        $project=$this->publication->unpublish($this->admin,$project);
        $this->assertNull($project->published_at);
        $this->assertFalse(Project::published()->whereKey($project->id)->exists());
        $this->assertDatabaseHas('activity_logs',['action'=>'unpublish','subject_id'=>$project->id,'subject_type'=>Project::class]);
    }
    public function test_publication_rejects_missing_evidence_and_unpublished_category(): void
    {
        $project=$this->draftProject();
        $this->rejects(fn ()=>$this->publication->publish($this->admin,$project),'cover_id');
        $this->publication->unpublish($this->admin,$project->category);
        $this->rejects(fn ()=>$this->publication->publish($this->admin,$project,['cover_id'=>$this->asset()->id]),'category_id');
        $this->assertSame(PublicationStatus::Draft,$project->fresh()->status);
    }
    public function test_category_in_use_cannot_be_unpublished_or_deleted(): void
    {
        $project=$this->publication->publish($this->admin,$this->draftProject($this->asset()));
        $this->rejects(fn ()=>$this->publication->unpublish($this->admin,$project->category),'status');
        $this->rejects(fn ()=>$this->publication->delete($this->admin,$project->category),'status');
        $this->assertTrue(ProjectCategory::published()->whereKey($project->category_id)->exists());
    }
    public function test_slug_is_unique_and_stable_after_unpublish(): void
    {
        $asset=$this->asset(); $p=$this->draftProject($asset); $q=$this->draftProject($asset);
        $this->assertNotSame($p->slug,$q->slug);
        $p=$this->publication->publish($this->admin,$p);
        $p=$this->publication->unpublish($this->admin,$p);
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$p,['slug'=>'new-slug']),'slug');
        $this->publication->delete($this->admin,$p);
        $r=$this->draftProject($asset);
        $this->assertNotSame($p->slug,$r->slug);
    }
    public function test_featured_limit(): void
    {
        $asset=$this->asset();
        for ($i=0;$i<6;$i++) $this->publication->publish($this->admin,$this->draftProject($asset),['is_featured'=>true]);
        $seventh=$this->draftProject($asset);
        $this->rejects(fn ()=>$this->publication->publish($this->admin,$seventh,['is_featured'=>true]),'is_featured');
        $this->assertSame(6,Project::published()->where('is_featured',true)->count());
        $this->publication->publish($this->admin,$seventh,['is_featured'=>false]);
    }
    public function test_award_and_certificate_require_real_file_reference(): void
    {
        $award=Achievement::firstOrFail();
        $this->rejects(fn ()=>$this->publication->publish($this->admin,$award),'cover_id');
        $pdf=$this->asset('application/pdf');
        $award->evidence()->create(['media_id'=>$pdf->id]);
        $this->publication->publish($this->admin,$award);
        $cert=$this->publication->createDraft($this->admin,Certification::class,['title'=>'Test','issuer'=>'Issuer','issued_on'=>'2025-01-01']);
        $this->rejects(fn ()=>$this->publication->publish($this->admin,$cert),'document_id');
        $cert=$this->publication->publish($this->admin,$cert,['document_id'=>$pdf->id]);
        $this->assertSame(PublicationStatus::Published,$cert->status);
    }
    public function test_date_gpa_link_and_protected_fields_validation(): void
    {
        $education=Education::firstOrFail();
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$education,['end_on'=>'2020-01-01']),'end_on');
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$education,['gpa'=>5]),'gpa');
        $p=$this->draftProject();
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$p,['demo_url'=>'javascript:alert(1)']),'demo_url');
        $this->rejects(fn ()=>$this->publication->saveDraft($this->admin,$p,['status'=>'published']),'data');
    }
    public function test_home_cannot_be_hidden(): void
    {
        $home=Section::where('key','home')->firstOrFail();
        $this->rejects(fn ()=>$this->publication->setSectionVisibility($this->admin,$home,false),'is_visible');
        $this->assertTrue($home->fresh()->is_visible);
    }
    public function test_public_media_requires_live_reference_and_draft_preview_requires_admin(): void
    {
        $asset=$this->asset(); $p=$this->draftProject($asset);
        $url='/media/'.$asset->uuid; $preview='/admin/media-preview/'.$asset->uuid;
        $this->get($url)->assertNotFound(); $this->get($preview)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs($this->admin)->get($preview)->assertOk();
        $this->get($url)->assertNotFound(); // public route remains public-only even for admin
        $p=$this->publication->publish($this->admin,$p);
        $response=$this->get($url)->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $this->publication->unpublish($this->admin,$p);
        $this->get($url)->assertNotFound();
    }
    public function test_shared_asset_and_hidden_section(): void
    {
        $asset=$this->asset(); $award=Achievement::firstOrFail();
        $award=$this->publication->publish($this->admin,$award,['cover_id'=>$asset->id]);
        $this->get('/media/'.$asset->uuid)->assertOk();
        $this->publication->setSectionVisibility($this->admin,Section::where('key','achievements')->firstOrFail(),false);
        $this->get('/media/'.$asset->uuid)->assertNotFound();
        $this->publication->publish($this->admin,$this->draftProject($asset));
        $this->get('/media/'.$asset->uuid)->assertOk();
    }
    public function test_media_delete_blocks_draft_and_soft_deleted_reference(): void
    {
        $asset=$this->asset(); $p=$this->draftProject($asset); $media=app(MediaService::class);
        $this->rejects(fn ()=>$media->delete($this->admin,$asset),'file');
        $this->publication->delete($this->admin,$p);
        $this->rejects(fn ()=>$media->delete($this->admin,$asset),'file');
        Storage::disk('local')->assertExists($asset->path);
        $unused=$this->asset(); $media->delete($this->admin,$unused);
        Storage::disk('local')->assertMissing($unused->path);
        $this->assertDatabaseMissing('media_assets',['id'=>$unused->id]);
    }
    public function test_upload_reencodes_image_and_rejects_svg(): void
    {
        $media=app(MediaService::class);
        $this->rejects(fn ()=>$media->upload($this->admin,UploadedFile::fake()->createWithContent('test.svg','<svg xmlns="http://www.w3.org/2000/svg"/>')),'file');
        $asset=$media->upload($this->admin,UploadedFile::fake()->image('photo.jpg',640,480));
        $this->assertSame('image/webp',$asset->mime_type);
        $this->assertSame(640,$asset->width);
        Storage::disk('local')->assertExists([$asset->path,$asset->thumbnail_path]);
        $this->assertStringStartsWith('RIFF',Storage::disk('local')->get($asset->path));
        $this->get('/media/'.$asset->uuid.'/thumb')->assertNotFound();
        $this->publication->publish($this->admin,$this->draftProject($asset));
        $this->get('/media/'.$asset->uuid.'/thumb')->assertOk()->assertHeader('Content-Type','image/webp');
    }
    public function test_only_active_resume_downloadable(): void
    {
        $service=app(ResumeService::class); $a=$this->asset('application/pdf'); $b=$this->asset('application/pdf');
        $first=$service->create($this->admin,$a,'V1'); $second=$service->create($this->admin,$b,'V2');
        $this->get('/cv/download')->assertNotFound();
        $service->activate($this->admin,$first);
        $this->get('/cv/download')->assertOk()->assertDownload('CV.pdf');
        $service->activate($this->admin,$second);
        $this->assertSame($second->id,SiteSetting::findOrFail(1)->active_resume_id);
        $this->get('/media/'.$a->uuid)->assertNotFound(); $this->get('/media/'.$b->uuid)->assertOk();
        $service->deactivate($this->admin); $this->get('/cv/download')->assertNotFound();
    }
    public function test_cache_invalidation_occurs_after_commit_not_rollback(): void
    {
        $cache=app(PortfolioCacheService::class);
        $this->assertSame('old',$cache->rememberPublic('test',fn ()=>'old'));
        DB::beginTransaction(); $cache->invalidate(); DB::rollBack();
        $this->assertSame('old',$cache->rememberPublic('test',fn ()=>'new'));
        DB::transaction(fn ()=>$cache->invalidate());
        $this->assertSame('new',$cache->rememberPublic('test',fn ()=>'new'));
    }
    public function test_policy_and_services_deny_inactive_admin(): void
    {
        $p=$this->draftProject(); $actor=$this->admin;
        $this->assertTrue(Gate::forUser($actor)->allows('update',$p));
        $this->assertFalse(Gate::forUser($actor)->allows('delete',$p));
        User::whereKey($actor->id)->update(['is_active'=>false]);
        $this->assertFalse(Gate::forUser($actor)->allows('update',$p));
        $this->expectException(AuthorizationException::class);
        $this->publication->publish($actor,$p);
    }
}
