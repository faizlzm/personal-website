<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\{User, Profile, Project, Certification, SiteSetting, Section};
use Database\Seeders\PortfolioBaselineSeeder;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortfolioFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_tables_and_seed_defaults(): void
    {
        foreach (['users', 'media_assets', 'resumes', 'site_settings', 'profiles', 'profile_stats', 'social_links', 'sections', 'project_categories', 'technology_categories', 'projects', 'technologies', 'project_technology', 'project_media', 'affiliations', 'experiences', 'educations', 'achievements', 'achievement_media', 'certifications', 'activity_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->seed(PortfolioBaselineSeeder::class);
        $this->seed(PortfolioBaselineSeeder::class);
        $this->assertSame(1, Profile::count());
        $this->assertSame(1, SiteSetting::count());
        $this->assertSame(10, Section::count());
        $this->assertSame(4, Project::count());
        $this->assertSame(0, Certification::count());
        $this->assertSame(0, Project::published()->count());
        $this->assertSame(PublicationStatus::Draft, Project::firstOrFail()->status);
    }
    public function test_only_active_admin_can_access_panel(): void
    {
        $panel = Panel::make()->id('admin');
        $user = User::factory()->create();
        $this->assertFalse($user->fresh()->canAccessPanel($panel));
        $user->forceFill(['is_admin'=>true, 'is_active'=>true])->save();
        $this->assertTrue($user->fresh()->canAccessPanel($panel));
        $user->forceFill(['is_active'=>false])->save();
        $this->assertFalse($user->fresh()->canAccessPanel($panel));
    }
    public function test_guest_cannot_open_admin(): void
    {
        $this->get('/admin')->assertRedirect();
    }
}
