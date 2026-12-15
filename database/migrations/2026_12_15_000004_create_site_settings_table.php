<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('site_name',150);
            $table->foreignId('logo_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('favicon_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('active_resume_id')->nullable()->constrained('resumes')->restrictOnDelete();
            $table->char('accent_color',7)->default('#C45120');
            $table->char('background_color',7)->default('#FAF9F6');
            $table->char('ink_color',7)->default('#142338');
            $table->char('soft_color',7)->default('#F8D5BA');
            $table->char('border_color',7)->default('#E8E3DC');
            $table->boolean('hero_animation')->default(true);
            $table->unsignedSmallInteger('marquee_seconds')->default(24);
            $table->string('seo_title',160)->nullable();
            $table->string('seo_description',320)->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('footer_text',255)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `site_settings` ADD CONSTRAINT `site_settings_marquee_chk` CHECK (marquee_seconds BETWEEN 12 AND 60)");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
