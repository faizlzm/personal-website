<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $table): void {
            $table->id();
            $table->string('title',180);
            $table->string('issuer',180)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('credential_id',180)->nullable();
            $table->boolean('show_credential_id')->default(false);
            $table->string('verification_url',2048)->nullable();
            $table->foreignId('thumbnail_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->string('status',12)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'deleted_at', 'sort_order', 'id'], 'certifications_published_idx');
        });
        // CHECK constraints require a supported MySQL/MariaDB version; see preflight.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `certifications` ADD CONSTRAINT `certifications_publication_chk` CHECK ((status = 'draft' AND published_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL))");
            DB::statement("ALTER TABLE `certifications` ADD CONSTRAINT `certifications_dates_chk` CHECK (issued_on IS NULL OR expires_on IS NULL OR expires_on >= issued_on)");
        }

    }
    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};
