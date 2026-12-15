<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Profile\Pages\EditProfile;
use App\Filament\Resources\Project\Pages\{CreateProject, EditProject, ListProject};
use App\Models\{ActivityLog, Achievement, Affiliation, Certification, Education, Experience, MediaAsset, Profile, ProfileStat, Project, ProjectCategory, SocialLink, Technology, TechnologyCategory, User};
use App\Services\StudioContentService;
use Database\Seeders\PortfolioBaselineSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

final class StudioContentManagementTest extends TestCase
{
    private User $admin;
    private StudioContentService $cms;

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || filled(config('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        }
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Safety stop: wrong effective database.');
        $this->artisan('migrate')->assertExitCode(0);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin'=>true,'is_active'=>true])->save();
        $this->cms = app(StudioContentService::class);
    }

    private function reject(callable $callback, string $field): void
    {
        try { $callback(); $this->fail('Expected validation error for '.$field); }
        catch (ValidationException $e) { $this->assertArrayHasKey($field, $e->errors()); }
    }

    private function asset(): MediaAsset
    {
        $uuid = (string)Str::uuid(); $path='media/'.$uuid.'/original.webp';
        Storage::disk('local')->put($path,'fixture');
        return MediaAsset::create(['uuid'=>$uuid,'disk'=>'local','path'=>$path,'original_name'=>'cover.webp','mime_type'=>'image/webp','size_bytes'=>7,'uploaded_by'=>$this->admin->id]);
    }

    private function project(bool $withCover = false): Project
    {
        $category=$this->cms->publish($this->admin,ProjectCategory::firstOrFail());
        return $this->cms->create($this->admin,Project::class,['title'=>'CMS test project','category_id'=>$category->id,'short_description'=>'Test description','cover_id'=>$withCover?$this->asset()->id:null]);
    }

    public function test_profile_edits_update_public_home_and_audit(): void
    {
        $this->cms->update($this->admin,Profile::findOrFail(1),['hero_headline'=>'Updated CMS headline']);
        $this->get('/')->assertOk()->assertSee('Updated CMS headline');
        $this->assertDatabaseHas('activity_logs',['action'=>'update_content','subject_type'=>Profile::class,'summary'=>null]);
    }

    public function test_profile_stat_and_social_link_crud(): void
    {
        $stat=$this->cms->create($this->admin,ProfileStat::class,['label'=>'CMS metric','value'=>'12']);
        $this->assertSame(1,(int)$stat->profile_id);
        $this->cms->update($this->admin,$stat,['value'=>'13','is_visible'=>false]);
        $this->assertDatabaseHas('profile_stats',['id'=>$stat->id,'value'=>'13','is_visible'=>false]);
        $link=$this->cms->create($this->admin,SocialLink::class,['platform'=>'GitHub','url'=>'https://github.com/example']);
        $this->reject(fn()=>$this->cms->update($this->admin,$link,['url'=>'javascript:alert(1)']),'url');
        $this->cms->delete($this->admin,$stat); $this->cms->delete($this->admin,$link);
        $this->assertDatabaseMissing('profile_stats',['id'=>$stat->id]);
        $this->assertDatabaseMissing('social_links',['id'=>$link->id]);
    }

    public function test_project_draft_and_technology_sync(): void
    {
        $tech=Technology::firstOrFail();
        $record=$this->cms->create($this->admin,Project::class,['title'=>'CMS draft','technology_ids'=>[$tech->id]]);
        $this->assertSame(PublicationStatus::Draft,$record->status);
        $this->assertSame('cms-draft',$record->slug);
        $this->assertDatabaseHas('project_technology',['project_id'=>$record->id,'technology_id'=>$tech->id]);
        $this->cms->update($this->admin,$record,['title'=>'CMS edited','technology_ids'=>[]]);
        $this->assertDatabaseMissing('project_technology',['project_id'=>$record->id]);
        $this->assertSame('cms-draft',$record->fresh()->slug);
        $this->get('/projects/cms-draft')->assertNotFound();
    }

    public function test_published_edits_are_revalidated_and_keep_status(): void
    {
        $record=$this->cms->publish($this->admin,$this->project(true));
        $this->cms->update($this->admin,$record,['title'=>'Live project edit']);
        $this->assertSame(PublicationStatus::Published,$record->fresh()->status);
        $this->get('/projects/'.$record->slug)->assertOk()->assertSee('Live project edit');
        $this->reject(fn()=>$this->cms->update($this->admin,$record,['cover_id'=>null]),'cover_id');
        $this->assertNotNull($record->fresh()->cover_id);
        $this->cms->unpublish($this->admin,$record);
        $this->get('/projects/'.$record->slug)->assertNotFound();
    }

    public function test_media_requirements_and_category_dependency(): void
    {
        $record=$this->project();
        $this->reject(fn()=>$this->cms->publish($this->admin,$record),'cover_id');
        $asset=$this->asset(); Storage::disk('local')->delete($asset->path);
        $this->reject(fn()=>$this->cms->update($this->admin,$record,['cover_id'=>$asset->id]),'cover_id');
        $record=$this->cms->update($this->admin,$record,['cover_id'=>$this->asset()->id]);
        $record=$this->cms->publish($this->admin,$record);
        $this->reject(fn()=>$this->cms->delete($this->admin,$record->category),'status');
        $this->assertSame(PublicationStatus::Published,$record->category->fresh()->status);
    }

    public function test_project_delete_is_soft_delete_and_audited(): void
    {
        $record=$this->project(true);
        $this->cms->publish($this->admin,$record);
        $this->cms->delete($this->admin,$record);
        $this->assertSoftDeleted('projects',['id'=>$record->id]);
        $this->get('/projects/'.$record->slug)->assertNotFound();
        $this->assertDatabaseHas('activity_logs',['action'=>'delete','subject_id'=>$record->id,'subject_type'=>Project::class]);
    }

    public function test_protected_fields_and_invalid_relations_do_not_write(): void
    {
        $before=Project::count(); $logs=ActivityLog::count();
        $this->reject(fn()=>$this->cms->create($this->admin,Project::class,['title'=>'Injected','status'=>'published']),'data');
        $this->reject(fn()=>$this->cms->create($this->admin,Project::class,['title'=>'Bad relationship','technology_ids'=>[999999]]),'technology_ids');
        $this->reject(fn()=>$this->cms->update($this->admin,Profile::findOrFail(1),['profile_photo_id'=>1]),'data');
        $this->assertSame($before,Project::count()); $this->assertSame($logs,ActivityLog::count());
    }

    public function test_all_publication_modules_support_drafts(): void
    {
        foreach ([ProjectCategory::class=>['name'=>'CMS category'],TechnologyCategory::class=>['name'=>'CMS tech category'],Technology::class=>['name'=>'CMS technology'],Affiliation::class=>['name'=>'CMS organization'],Experience::class=>['position'=>'CMS job'],Education::class=>['institution'=>'CMS school'],Achievement::class=>['title'=>'CMS award'],Certification::class=>['title'=>'CMS credential']] as $class=>$fields) {
            $record=$this->cms->create($this->admin,$class,$fields);
            $this->assertSame(PublicationStatus::Draft,$record->status);
            $this->cms->update($this->admin,$record,['sort_order'=>20]);
            $this->assertEquals(20,$record->fresh()->sort_order);
            $this->cms->delete($this->admin,$record);
            $this->assertSoftDeleted($record->getTable(),['id'=>$record->id]);
        }
    }

    public function test_validation_preserves_date_and_gpa_rules(): void
    {
        $this->reject(fn()=>$this->cms->create($this->admin,Education::class,['institution'=>'Invalid GPA','gpa'=>5,'gpa_scale'=>4]),'gpa');
        $this->reject(fn()=>$this->cms->create($this->admin,Experience::class,['position'=>'Invalid dates','start_on'=>'2025-05-01','end_on'=>'2025-01-01']),'end_on');
        $this->reject(fn()=>$this->cms->create($this->admin,Certification::class,['title'=>'Invalid expiry','issued_on'=>'2025-05-01','expires_on'=>'2025-01-01']),'expires_on');
    }

    public function test_admin_routes_render_and_activity_summary_is_not_exposed(): void
    {
        $this->cms->update($this->admin,Profile::findOrFail(1),['hero_headline'=>'CMS admin title']);
        ActivityLog::latest('id')->firstOrFail()->update(['summary'=>'PRIVATE-RAW-LOG']);
        $this->actingAs($this->admin);
        foreach (['profile','profile-statistics','social-links','projects','project-categories','experiences','affiliations','technologies','technology-categories','education','achievements','certifications','activity-log'] as $slug) $this->get('/admin/'.$slug)->assertOk();
        $this->get('/admin/projects/create')->assertOk();
        $this->get('/admin/profile/1/edit')->assertOk();
        $this->get('/admin/activity-log')->assertOk()->assertDontSee('PRIVATE-RAW-LOG');
    }

    public function test_guest_non_admin_and_inactive_admin_cannot_access_resources(): void
    {
        $this->get('/admin/projects')->assertRedirect();
        $nonAdmin=User::factory()->create();
        $nonAdmin->forceFill(['is_admin'=>false,'is_active'=>true])->save();
        $this->actingAs($nonAdmin)->get('/admin/projects')->assertForbidden();
        $this->admin->forceFill(['is_active'=>false])->save();
        $this->actingAs($this->admin)->get('/admin/profile/1/edit')->assertForbidden();
        $this->expectException(AuthorizationException::class);
        $this->cms->create($this->admin,Project::class,['title'=>'Unauthorized']);
    }

    public function test_livewire_create_and_edit_project_form(): void
    {
        $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(CreateProject::class)->fillForm(['title'=>'UI draft','short_description'=>'UI description','sort_order'=>0])->call('create')->assertHasNoFormErrors();
        $project=Project::where('slug','ui-draft')->firstOrFail();
        Livewire::test(EditProject::class,['record'=>$project->getRouteKey()])->fillForm(['title'=>'UI edited'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('UI edited',$project->fresh()->title);
        $this->assertSame(PublicationStatus::Draft,$project->fresh()->status);
    }

    public function test_livewire_profile_editor_saves_public_text(): void
    {
        $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(EditProfile::class,['record'=>1])->fillForm(['hero_headline'=>'Livewire profile edit'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Livewire profile edit',Profile::findOrFail(1)->hero_headline);
    }

    public function test_livewire_table_publication_actions_use_core_service(): void
    {
        $project=$this->project(true);
        $this->actingAs($this->admin); Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListProject::class)->callAction(TestAction::make('publish')->table($project));
        $this->assertSame(PublicationStatus::Published,$project->fresh()->status);
        Livewire::test(ListProject::class)->callAction(TestAction::make('unpublish')->table($project->fresh()));
        $this->assertSame(PublicationStatus::Draft,$project->fresh()->status);
    }
}
