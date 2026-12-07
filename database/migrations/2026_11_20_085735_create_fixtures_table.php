<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->nullable()->constrained()->nullOnDelete(); // Null = Friendly Match
            $table->foreignId('home_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('away_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('referee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('match_date');
            $table->string('venue');
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->enum('status', [
                'requested',            // Friendly challenge sent
                'scheduled',            // Accepted friendly or scheduled league match
                'pending_confirmation', // One team entered score, awaiting opponent confirmation
                'completed',            // Verified final result
                'declined'
            ])->default('requested');
            $table->foreignId('submitted_by_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->timestamps();
         });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
