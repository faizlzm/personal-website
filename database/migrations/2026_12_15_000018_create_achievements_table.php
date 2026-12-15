<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table): void {
            $table->id();
            $table->string('title',180);
            $table->string('award',120)->nullable();
            $table->string('organizer',180)->nullable();
            $table->date('awarded_on')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('status',12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'deleted_at', 'sort_order', 'id'], 'achievements_published_idx');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `achievements` ADD CONSTRAINT `achievements_publication_chk` CHECK ((status = 'draft' AND published_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL))");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
