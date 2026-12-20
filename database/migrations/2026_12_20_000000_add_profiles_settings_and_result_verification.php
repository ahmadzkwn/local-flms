<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profiles + settings (cover photos, WhatsApp visibility, privacy switches),
     * three-way league result verification and mutual friendly corrections.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cover_photo')->nullable()->after('avatar');
            // Privacy (Settings > Privacy). WhatsApp is hidden until the user switches it on.
            $table->boolean('whatsapp_visible')->default(false)->after('whatsapp_number');
            $table->boolean('show_location')->default(true)->after('whatsapp_visible');
            $table->boolean('discoverable')->default(true)->after('show_location'); // "Players near you"
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->string('cover_photo')->nullable()->after('crest');
            $table->text('about')->nullable()->after('cover_photo');
            // Team contact numbers were always public, so they stay visible unless the manager hides them.
            $table->boolean('whatsapp_visible')->default(true)->after('whatsapp_number');
        });

        Schema::table('fixtures', function (Blueprint $table) {
            // Plain string so new verification steps need no enum changes:
            // requested | scheduled | pending_confirmation | pending_approval | disputed | completed | declined
            $table->string('status', 30)->default('requested')->change();

            // League: why the opponent disputed the submitted score.
            $table->string('dispute_reason', 255)->nullable()->after('submitted_by_team_id');

            // Friendly: a requested edit/delete of a verified result, waiting for the other manager.
            $table->json('correction')->nullable()->after('dispute_reason');
            $table->foreignId('correction_by_team_id')->nullable()->after('correction')->constrained('teams')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('correction_by_team_id');
            $table->dropColumn(['correction', 'dispute_reason']);
        });

        DB::table('fixtures')->whereIn('status', ['pending_approval', 'disputed'])->update(['status' => 'pending_confirmation']);

        Schema::table('fixtures', function (Blueprint $table) {
            $table->enum('status', ['requested', 'scheduled', 'pending_confirmation', 'completed', 'declined'])
                ->default('requested')->change();
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['cover_photo', 'about', 'whatsapp_visible']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['cover_photo', 'whatsapp_visible', 'show_location', 'discoverable']);
        });
    }
};
