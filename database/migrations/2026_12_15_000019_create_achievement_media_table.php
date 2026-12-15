<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('achievement_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('achievement_id')->constrained('achievements')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media_assets')->restrictOnDelete();
            $table->string('label',150)->nullable();
            $table->string('caption',500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['achievement_id', 'media_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('achievement_media');
    }
};
