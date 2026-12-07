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
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('full_name');
            $table->string('photo')->nullable();
            $table->string('preferred_position')->nullable(); // GK, DEF, MID, FWD
            $table->enum('dominant_foot', ['Right', 'Left', 'Both'])->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('link_code', 8)->unique(); // Allows unlinked players to link to a User later
            $table->timestamps();
        });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
