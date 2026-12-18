<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Leagues module: league settings, join/waitlist tracking, fixture rounds,
     * knockout bracket slots and goalscorers.
     */
    public function up(): void
    {
        Schema::table('leagues', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('name');
            $table->text('registration_rules')->nullable()->after('registration_fee');

            // Points system (default 3-1-0)
            $table->unsignedTinyInteger('points_win')->default(3)->after('registration_rules');
            $table->unsignedTinyInteger('points_draw')->default(1)->after('points_win');
            $table->unsignedTinyInteger('points_loss')->default(0)->after('points_draw');

            // 1 = single round-robin, 2 = double (home & away). Set when fixtures are generated.
            $table->unsignedTinyInteger('legs')->default(1)->after('points_loss');
            $table->timestamp('fixtures_generated_at')->nullable()->after('start_date');

            $table->index(['is_public', 'status']);
        });

        Schema::table('league_team', function (Blueprint $table) {
            // pending = public request, waitlisted = priority queue, approved, rejected
            $table->string('status', 20)->default('pending')->change();
            $table->unsignedInteger('queue_position')->nullable()->after('status');
            $table->string('source', 10)->nullable()->after('queue_position'); // code | request
            $table->unsignedSmallInteger('draw_slot')->nullable()->after('source'); // knockout first-round slot

            $table->index(['league_id', 'status']);
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->unsignedSmallInteger('round')->nullable()->after('league_id');
            $table->string('round_label', 50)->nullable()->after('round');
            $table->unsignedSmallInteger('bracket_slot')->nullable()->after('round_label');
            $table->foreignId('winner_team_id')->nullable()->after('away_score')->constrained('teams')->nullOnDelete();

            $table->index(['league_id', 'status']);
            $table->index(['league_id', 'round']);
        });

        Schema::create('fixture_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();     // Team credited with the goal(s)
            $table->foreignId('player_id')->nullable()->constrained()->nullOnDelete(); // Null = own goal / unassigned
            $table->boolean('is_own_goal')->default(false);
            $table->unsignedTinyInteger('goals')->default(1);
            $table->timestamps();

            $table->index(['fixture_id', 'team_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fixture_goals');

        $isMysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        Schema::table('fixtures', function (Blueprint $table) use ($isMysql) {
            // MySQL uses these indexes for the league_id foreign key, so release it first.
            if ($isMysql) {
                $table->dropForeign(['league_id']);
            }
            $table->dropIndex(['league_id', 'status']);
            $table->dropIndex(['league_id', 'round']);
            $table->dropConstrainedForeignId('winner_team_id');
            $table->dropColumn(['round', 'round_label', 'bracket_slot']);
        });

        if ($isMysql) {
            Schema::table('fixtures', function (Blueprint $table) {
                $table->foreign('league_id')->references('id')->on('leagues')->nullOnDelete();
            });
        }

        Schema::table('league_team', function (Blueprint $table) {
            $table->dropIndex(['league_id', 'status']);
            $table->dropColumn(['queue_position', 'source', 'draw_slot']);
        });

        Schema::table('leagues', function (Blueprint $table) {
            $table->dropIndex(['is_public', 'status']);
            $table->dropColumn([
                'logo', 'registration_rules', 'points_win', 'points_draw',
                'points_loss', 'legs', 'fixtures_generated_at',
            ]);
        });
    }
};
