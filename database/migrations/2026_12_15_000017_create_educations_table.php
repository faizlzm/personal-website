<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('educations', function (Blueprint $table): void {
            $table->id();
            $table->string('institution',180);
            $table->string('degree',180)->nullable();
            $table->date('start_on')->nullable();
            $table->date('end_on')->nullable();
            $table->string('start_precision',8)->nullable();
            $table->string('end_precision',8)->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('period_label',120)->nullable();
            $table->decimal('gpa',5,2)->nullable();
            $table->decimal('gpa_scale',5,2)->nullable();
            $table->foreignId('logo_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('status',12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'deleted_at', 'sort_order', 'id'], 'educations_published_idx');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `educations` ADD CONSTRAINT `educations_publication_chk` CHECK ((status = 'draft' AND published_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL))");
            DB::statement("ALTER TABLE `educations` ADD CONSTRAINT `educations_dates_chk` CHECK ((start_on IS NULL OR end_on IS NULL OR end_on >= start_on) AND (is_current = 0 OR end_on IS NULL))");
            DB::statement("ALTER TABLE `educations` ADD CONSTRAINT `educations_precision_chk` CHECK ((start_precision IS NULL OR start_precision IN ('year','month','day')) AND (end_precision IS NULL OR end_precision IN ('year','month','day')))");
            DB::statement("ALTER TABLE `educations` ADD CONSTRAINT `educations_gpa_chk` CHECK (gpa IS NULL OR (gpa_scale IS NOT NULL AND gpa_scale > 0 AND gpa >= 0 AND gpa <= gpa_scale))");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('educations');
    }
};
