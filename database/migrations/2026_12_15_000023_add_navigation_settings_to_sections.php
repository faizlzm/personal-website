<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table): void {
            $table->string('nav_label', 60)->nullable();
            $table->boolean('nav_visible')->default(true);
        });
        // Preserve the original rail (the affiliations strip had no navigation icon).
        DB::table('sections')->where('key', 'affiliations')->update(['nav_visible' => false]);
    }
    public function down(): void
    {
        Schema::table('sections', fn (Blueprint $table) => $table->dropColumn(['nav_label', 'nav_visible']));
    }
};
