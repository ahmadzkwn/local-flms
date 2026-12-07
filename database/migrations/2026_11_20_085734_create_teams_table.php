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
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manager_id')->constrained('users')->cascadeOnDelete();
            $table->string('name')->unique();
            $table->string('crest')->nullable();
            $table->string('home_venue')->nullable();
            $table->string('district');
            $table->string('state');
            $table->enum('skill_tier', ['Casual', 'Intermediate', 'Competitive'])->default('Intermediate');
            $table->string('kit_colors')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('instagram_handle')->nullable();

        // Friendly Match Discovery
            $table->boolean('open_for_friendlies')->default(true);
            $table->string('preferred_days')->nullable();

        // Verified Public Record
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('draws')->default(0);
            $table->unsignedInteger('losses')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
