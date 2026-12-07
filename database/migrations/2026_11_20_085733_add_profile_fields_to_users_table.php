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
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->unique()->after('name');
                $table->string('avatar')->nullable()->after('password');
                $table->text('bio')->nullable()->after('avatar');

        // Location Preferences (used for Nearby Discovery on Home)
                $table->string('district')->nullable()->after('bio');
                $table->string('state')->nullable()->after('district');

            // External Coordination Links
                $table->string('whatsapp_number')->nullable()->after('state');
                $table->string('instagram_handle')->nullable()->after('whatsapp_number');
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
