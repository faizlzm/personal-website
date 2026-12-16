<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Filament\Resources\Media\Pages\UploadMedia;
use App\Filament\Resources\Resume\Pages\CreateResume;
use App\Models\{Achievement, ActivityLog, MediaAsset, Profile, Project, ProjectCategory, Resume, User};
use App\Services\{MediaService, ResumeService, StudioContentService, StudioMediaService};
use Database\Seeders\PortfolioBaselineSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

final class StudioMediaDocumentsTest extends TestCase
{
    private User $admin;
    private MediaService $media;
    private StudioMediaService $studio;
    private StudioContentService $cms;
    private ResumeService $resumes;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:' || filled(config('database.connections.sqlite.url'))) throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        if (DB::connection()->getDriverName()!=='sqlite' || DB::connection()->getDatabaseName()!==':memory:') throw new \RuntimeException('Safety stop: wrong effective database.');
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite(); Storage::fake('local');
        config(['livewire.temporary_file_upload.disk'=>'local']);
        $this->admin=User::factory()->create();
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
        $this->media=app(MediaService::class); $this->studio=app(StudioMediaService::class);
        $this->cms=app(StudioContentService::class); $this->resumes=app(ResumeService::class);
    }

    private function reject(callable $operation, string $field): void
    {
        try { $operation(); $this->fail('Expected validation rejection: '.$field); }
        catch (ValidationException $e) { $this->assertArrayHasKey($field,$e->errors()); }
    }

    private function pdfUpload(): UploadedFile
    {
        // Minimal, synthetic PDF fixture for MIME/header checks. Not a real resume.
        return UploadedFile::fake()->createWithContent('fixture.pdf',"%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }
    private function pdf(): MediaAsset { return $this->media->upload($this->admin,$this->pdfUpload()); }
    private function image(): MediaAsset { return $this->media->upload($this->admin,UploadedFile::fake()->image('fixture.png',640,480),'Synthetic test image'); }
    private function project(): Project
    {
        $category=$this->cms->publish($this->admin,ProjectCategory::firstOrFail());
        return $this->cms->create($this->admin,Project::class,['title'=>'Media test','short_description'=>'Test only','category_id'=>$category->id]);
    }
    private function login(): void
    {
        $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_upload_is_private_and_preview_requires_active_admin(): void
    {
        $asset=$this->image();
        $this->assertSame('image/webp',$asset->mime_type);
        Storage::disk('local')->assertExists([$asset->path,$asset->thumbnail_path]);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
        $this->get(route('portfolio.media.thumbnail',$asset->uuid))->assertNotFound();
        $this->get(route('portfolio.media.preview',$asset->uuid))->assertForbidden();
        $this->login();
        $this->get(route('portfolio.media.preview',$asset->uuid))->assertOk()->assertHeader('Content-Type','image/webp');
    }

    public function test_alt_metadata_audited_without_changing_storage(): void
    {
        $asset=$this->image(); $this->studio->updateAlt($this->admin,$asset,'Updated alt');
        $this->assertSame('Updated alt',$asset->fresh()->alt_text);
        $this->assertSame($asset->path,$asset->fresh()->path);
        $this->assertDatabaseHas('activity_logs',['action'=>'update_media','subject_id'=>$asset->id,'summary'=>null]);
        $this->reject(fn()=>$this->studio->updateAlt($this->admin,$asset,str_repeat('x',256)),'alt_text');
    }

    public function test_profile_photo_and_alignment_use_existing_media_validation(): void
    {
        $asset=$this->image(); $pdf=$this->pdf(); $profile=Profile::findOrFail(1);
        $this->reject(fn()=>$this->cms->update($this->admin,$profile,['profile_photo_id'=>$pdf->id]),'profile_photo_id');
        $this->reject(fn()=>$this->cms->update($this->admin,$profile,['photo_position_x'=>101]),'photo_position_x');
        $this->reject(fn()=>$this->cms->update($this->admin,$profile,['photo_position_y'=>null]),'photo_position_y');
        $this->cms->update($this->admin,$profile,['profile_photo_id'=>$asset->id,'photo_position_x'=>40,'photo_position_y'=>60]);
        $this->assertEquals($asset->id,$profile->fresh()->profile_photo_id);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertOk();
        $this->reject(fn()=>$this->media->delete($this->admin,$asset),'file');
        $this->cms->update($this->admin,$profile,['profile_photo_id'=>null]);
        $this->get(route('portfolio.media.show',$asset->uuid))->assertNotFound();
    }

    public function test_project_gallery_order_publication_and_draft_only_edit(): void
    {
        $project=$this->project(); $a=$this->image(); $b=$this->image();
        $this->studio->replaceGallery($this->admin,$project,[['media_id'=>$b->id,'label'=>'Second file first'],['media_id'=>$a->id,'caption'=>'Second position']]);
        $this->assertEquals([$b->id,$a->id],$project->gallery()->orderBy('sort_order')->pluck('media_id')->all());
        $this->get(route('portfolio.media.show',$a->uuid))->assertNotFound();
        $this->cms->publish($this->admin,$project);
        $this->get(route('portfolio.media.show',$a->uuid))->assertOk();
        $this->reject(fn()=>$this->studio->replaceGallery($this->admin,$project,[]),'items');
        $this->assertCount(2,$project->gallery()->get());
        $this->cms->unpublish($this->admin,$project);
        $this->studio->replaceGallery($this->admin,$project,[]);
        $this->assertCount(0,$project->gallery()->get());
        $this->get(route('portfolio.media.show',$a->uuid))->assertNotFound();
        $this->reject(fn()=>$this->cms->publish($this->admin,$project),'cover_id');
    }

    public function test_gallery_invalid_file_duplicate_and_protected_fields_do_not_replace(): void
    {
        $project=$this->project(); $a=$this->image(); $pdf=$this->pdf();
        $this->studio->replaceGallery($this->admin,$project,[['media_id'=>$a->id]]);
        $this->reject(fn()=>$this->studio->replaceGallery($this->admin,$project,[['media_id'=>$pdf->id]]),'items');
        $this->reject(fn()=>$this->studio->replaceGallery($this->admin,$project,[['media_id'=>$a->id],['media_id'=>$a->id]]),'items.0.media_id');
        $this->reject(fn()=>$this->studio->replaceGallery($this->admin,$project,[['media_id'=>$a->id,'project_id'=>999]]),'items.0');
        $this->assertCount(1,$project->gallery()->get());
    }

    public function test_achievement_evidence_supports_pdf_and_protects_reference(): void
    {
        $asset=$this->pdf(); $award=$this->cms->create($this->admin,Achievement::class,['title'=>'Media award']);
        $this->studio->replaceGallery($this->admin,$award,[['media_id'=>$asset->id,'label'=>'Evidence']]);
        $this->assertDatabaseHas('achievement_media',['achievement_id'=>$award->id,'media_id'=>$asset->id]);
        $this->reject(fn()=>$this->media->delete($this->admin,$asset),'file');
        $this->studio->replaceGallery($this->admin,$award,[]);
        $this->media->delete($this->admin,$asset);
        $this->assertDatabaseMissing('media_assets',['id'=>$asset->id]);
        Storage::disk('local')->assertMissing($asset->path);
    }

    public function test_soft_deleted_project_still_protects_gallery_file(): void
    {
        $project=$this->project(); $asset=$this->image();
        $this->studio->replaceGallery($this->admin,$project,[['media_id'=>$asset->id]]);
        $this->cms->delete($this->admin,$project);
        $this->reject(fn()=>$this->media->delete($this->admin,$asset),'file');
        Storage::disk('local')->assertExists($asset->path);
    }

    public function test_resume_versions_activate_switch_deactivate_and_delete(): void
    {
        $a=$this->pdf(); $b=$this->pdf();
        $one=$this->resumes->create($this->admin,$a,'v1'); $two=$this->resumes->create($this->admin,$b,'v2');
        $this->get('/cv/download')->assertNotFound();
        $this->resumes->activate($this->admin,$one);
        $this->get('/cv/download')->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->reject(fn()=>$this->studio->deleteResume($this->admin,$one),'file_id');
        $this->resumes->activate($this->admin,$two);
        $this->assertEquals($b->id,$this->resumes->activeFile()->id);
        $this->get(route('portfolio.media.show',$a->uuid))->assertNotFound();
        $this->reject(fn()=>$this->studio->deactivateResume($this->admin,$one),'file_id');
        $this->reject(fn()=>$this->media->delete($this->admin,$a),'file');
        $this->studio->deleteResume($this->admin,$one);
        $this->media->delete($this->admin,$a);
        $this->studio->deactivateResume($this->admin,$two);
        $this->get('/cv/download')->assertNotFound();
        $this->assertDatabaseHas('activity_logs',['action'=>'delete_resume','subject_id'=>$one->id,'summary'=>null]);
    }

    public function test_inactive_admin_cannot_change_media(): void
    {
        $asset=$this->image(); $this->admin->forceFill(['is_active'=>false])->save();
        $this->expectException(AuthorizationException::class);
        $this->studio->updateAlt($this->admin,$asset,'Not allowed');
    }

    public function test_admin_media_and_resume_routes_are_protected_and_render(): void
    {
        foreach(['/admin/media','/admin/media/create','/admin/resumes','/admin/resumes/create'] as $url) $this->get($url)->assertRedirect();
        $nonAdmin=User::factory()->create(); $nonAdmin->forceFill(['is_admin'=>false,'is_active'=>true])->save();
        $this->actingAs($nonAdmin)->get('/admin/media')->assertForbidden();
        $this->login(); $asset=$this->pdf(); $this->resumes->create($this->admin,$asset,'Route fixture');
        $this->get('/admin/media')->assertOk()->assertSee('fixture.pdf');
        $this->get('/admin/media/create')->assertOk()->assertSee('Media file');
        $this->get('/admin/resumes')->assertOk()->assertSee('Route fixture');
        $this->get('/admin/resumes/create')->assertOk()->assertSee('CV PDF');
    }

    public function test_livewire_upload_and_create_resume(): void
    {
        $this->login();
        Livewire::test(UploadMedia::class)->fillForm(['alt_text'=>'PDF fixture'])->set('data.file',[$this->pdfUpload()])->call('create')->assertHasNoFormErrors();
        $asset=MediaAsset::where('original_name','fixture.pdf')->firstOrFail();
        Storage::disk('local')->assertExists($asset->path);
        Livewire::test(CreateResume::class)->fillForm(['file_id'=>$asset->id,'version'=>'UI version'])->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('resumes',['version'=>'UI version','file_id'=>$asset->id]);
        $this->get('/cv/download')->assertNotFound();
    }

    public function test_high_resolution_image_is_optimized(): void
    {
        $previousLimit = ini_set('memory_limit', '384M');

        $this->assertNotFalse($previousLimit);

        try {
            $file = UploadedFile::fake()->image(
                'high-resolution.jpg',
                4000,
                3300
            );

            $asset = $this->media->upload(
                $this->admin,
                $file,
                'High resolution test image'
            );

            $this->assertSame('image/webp', $asset->mime_type);
            $this->assertEquals(1920, $asset->width);
            $this->assertEquals(1584, $asset->height);

            $disk = Storage::disk('local');

            $disk->assertExists([
                $asset->path,
                $asset->thumbnail_path,
            ]);

            $main = getimagesize($disk->path($asset->path));
            $thumb = getimagesize($disk->path($asset->thumbnail_path));

            $this->assertSame(1920, $main[0]);
            $this->assertSame(1584, $main[1]);
            $this->assertSame(480, $thumb[0]);
            $this->assertSame(396, $thumb[1]);

            $this->get(
                route('portfolio.media.show', $asset->uuid)
            )->assertNotFound();
        } finally {
            ini_set('memory_limit', $previousLimit);
        }
    }
    public function test_image_exceeding_maximum_side_is_rejected(): void
    {
        $before = MediaAsset::count();

        $file = UploadedFile::fake()->image(
            'oversized-side.png',
            8001,
            10
        );

        try {
            $this->media->upload($this->admin, $file);
            $this->fail('Expected oversized image rejection.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(
                '8000 px',
                $e->errors()['file'][0]
            );
        }

        $this->assertSame($before, MediaAsset::count());
    }

    public function test_image_exceeding_maximum_pixels_is_rejected(): void
    {
        $previousLimit = ini_set('memory_limit', '384M');

        $this->assertNotFalse($previousLimit);

        try {
            $before = MediaAsset::count();

            $file = UploadedFile::fake()->image(
                'oversized-pixels.png',
                5100,
                5000
            );

            try {
                $this->media->upload($this->admin, $file);
                $this->fail('Expected oversized image rejection.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString(
                    '25 megapixels',
                    $e->errors()['file'][0]
                );
            }

            $this->assertSame($before, MediaAsset::count());
        } finally {
            ini_set('memory_limit', $previousLimit);
        }
    }
    public function test_image_is_rejected_when_processing_memory_is_insufficient(): void
    {
        $before = MediaAsset::count();

        $file = UploadedFile::fake()->image(
            'memory-limit.jpg',
            2000,
            2000
        );

        $previousLimit = ini_get('memory_limit');

        $limit = memory_get_usage(true) + (32 * 1024 * 1024);

        $this->assertNotFalse(
            ini_set('memory_limit', (string) $limit)
        );

        try {
            try {
                $this->media->upload($this->admin, $file);

                $this->fail(
                    'Expected insufficient memory rejection.'
                );
            } catch (ValidationException $e) {
                $this->assertStringContainsString(
                    'requires more processing memory',
                    $e->errors()['file'][0]
                );
            }

            $this->assertSame($before, MediaAsset::count());
        } finally {
            ini_set('memory_limit', $previousLimit);
        }
    }
}
