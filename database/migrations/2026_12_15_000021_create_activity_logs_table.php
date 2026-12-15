<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action',50);
            $table->string('subject_type',100);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('summary',500)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['user_id', 'created_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
