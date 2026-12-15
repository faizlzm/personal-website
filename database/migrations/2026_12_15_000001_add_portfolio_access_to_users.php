<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('name', 150)->change();
            $table->string('email', 254)->change();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_active')->default(true);
        });
    }
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['is_admin', 'is_active']);
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
