<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name',150);
            $table->string('professional_title',150)->nullable();
            $table->string('hero_eyebrow',180)->nullable();
            $table->string('hero_headline',180);
            $table->string('hero_editorial',180)->nullable();
            $table->text('hero_description')->nullable();
            $table->foreignId('profile_photo_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->unsignedTinyInteger('photo_position_x')->default(50);
            $table->unsignedTinyInteger('photo_position_y')->default(50);
            $table->string('primary_cta',80)->nullable();
            $table->string('secondary_cta',80)->nullable();
            $table->string('about_heading',180)->nullable();
            $table->text('biography')->nullable();
            $table->string('contact_heading',180)->nullable();
            $table->text('contact_description')->nullable();
            $table->string('contact_email',254)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `profiles` ADD CONSTRAINT `profiles_crop_chk` CHECK (photo_position_x BETWEEN 0 AND 100 AND photo_position_y BETWEEN 0 AND 100)");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
