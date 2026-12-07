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
        Schema::create('referee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('fam_class', ['Class 3', 'Class 2', 'Class 1', 'National']);
            $table->string('certificate_path')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('coverage_district');
            $table->string('coverage_state');
            $table->decimal('match_fee', 8, 2)->default(0.00);
            $table->json('availability')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referee_profiles');
    }
};
