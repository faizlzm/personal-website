<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('technologies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('technology_categories')->restrictOnDelete();
            $table->string('name',120)->unique();
            $table->foreignId('icon_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('website_url',2048)->nullable();
            $table->string('status',12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'deleted_at', 'sort_order', 'id'], 'technologies_published_idx');
            $table->index(['category_id', 'status', 'deleted_at', 'sort_order'], 'technologies_category_idx');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `technologies` ADD CONSTRAINT `technologies_publication_chk` CHECK ((status = 'draft' AND published_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL))");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('technologies');
    }
};
