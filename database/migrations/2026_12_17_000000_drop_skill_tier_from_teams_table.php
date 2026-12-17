<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skill Tier has been removed from the app completely.
     * Drops the column from databases that were migrated before the removal.
     */
    public function up(): void
    {
        if (Schema::hasColumn('teams', 'skill_tier')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropColumn('skill_tier');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('teams', 'skill_tier')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->enum('skill_tier', ['Casual', 'Intermediate', 'Competitive'])->nullable()->after('state');
            });
        }
    }
};
