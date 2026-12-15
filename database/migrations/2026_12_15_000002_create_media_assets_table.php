<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->char('uuid',36)->unique();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk',32)->default('local');
            $table->string('path',500)->unique();
            $table->string('original_name',255);
            $table->string('mime_type',100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('thumbnail_path',500)->nullable();
            $table->string('alt_text',255)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
