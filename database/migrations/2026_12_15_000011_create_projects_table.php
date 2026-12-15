<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('project_categories')->restrictOnDelete();
            $table->string('title',180);
            $table->string('slug',200)->unique();
            $table->text('short_description')->nullable();
            $table->unsignedSmallInteger('project_year')->nullable();
            $table->string('role',150)->nullable();
            $table->longText('overview')->nullable();
            $table->longText('problem')->nullable();
            $table->longText('solution')->nullable();
            $table->longText('process')->nullable();
            $table->longText('responsibilities')->nullable();
            $table->longText('results')->nullable();
            $table->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('repository_url',2048)->nullable();
            $table->string('demo_url',2048)->nullable();
            $table->string('documentation_url',2048)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('seo_title',160)->nullable();
            $table->string('meta_description',320)->nullable();
            $table->string('status',12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'deleted_at', 'sort_order', 'id'], 'projects_published_idx');
            $table->index(['category_id', 'status', 'deleted_at', 'sort_order'], 'projects_category_idx');
            $table->index(['status', 'deleted_at', 'is_featured', 'sort_order'], 'projects_featured_idx');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `projects` ADD CONSTRAINT `projects_publication_chk` CHECK ((status = 'draft' AND published_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL))");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
