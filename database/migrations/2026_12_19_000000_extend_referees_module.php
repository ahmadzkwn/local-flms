<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Referees module: uncertified class, certificate approval by an admin,
     * optional fee and Telegram, officiating requests. The weekly availability
     * schedule is dropped (bookings are checked against fixture kick-off times).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Set with `php artisan flms:make-admin {email}`; never mass-assignable.
            $table->boolean('is_admin')->default(false)->after('instagram_handle');
        });

        Schema::table('referee_profiles', function (Blueprint $table) {
            // Plain string (checked by the app) so "Uncertified" can be added without enum changes.
            $table->string('fam_class', 20)->change();
            $table->decimal('match_fee', 8, 2)->nullable()->default(null)->change(); // null = Negotiable

            $table->string('verification_status', 20)->default('none')->after('certificate_path'); // none | pending | verified | rejected
            $table->string('rejection_reason', 255)->nullable()->after('verification_status');
            $table->timestamp('verified_at')->nullable()->after('rejection_reason');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->string('telegram_handle', 60)->nullable()->after('match_fee');

            $table->index(['coverage_state', 'coverage_district']);
            $table->index('verification_status');
        });

        DB::table('referee_profiles')->where('is_verified', true)->update(['verification_status' => 'verified']);
        DB::table('referee_profiles')
            ->where('is_verified', false)
            ->whereNotNull('certificate_path')
            ->update(['verification_status' => 'pending']);

        Schema::table('referee_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'availability']);
        });

        Schema::create('officiating_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            // pending | accepted | declined | cancelled (by requester or reschedule) | withdrawn (by referee)
            $table->string('status', 20)->default('pending');
            $table->string('message', 500)->nullable();
            $table->string('requester_whatsapp', 25);
            $table->string('closed_reason', 255)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['referee_id', 'status']);
            $table->index(['fixture_id', 'status']);
            $table->index(['requested_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('officiating_requests');

        Schema::table('referee_profiles', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false);
            $table->json('availability')->nullable();
        });

        DB::table('referee_profiles')->where('verification_status', 'verified')->update(['is_verified' => true]);

        Schema::table('referee_profiles', function (Blueprint $table) {
            $table->dropIndex(['coverage_state', 'coverage_district']);
            $table->dropIndex(['verification_status']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'rejection_reason', 'verified_at', 'telegram_handle']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
