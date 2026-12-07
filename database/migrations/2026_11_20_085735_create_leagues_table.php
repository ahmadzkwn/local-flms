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
            Schema::create('leagues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
                $table->string('name');
                $table->enum('format', ['round_robin', 'knockout'])->default('round_robin');
                $table->unsignedSmallInteger('max_teams')->default(16);
                $table->string('venue');
                $table->string('district');
                $table->string('state');
                $table->decimal('registration_fee', 8, 2)->default(0.00);
                $table->string('join_code', 10)->unique();
                $table->boolean('is_public')->default(true);
                $table->enum('status', ['open', 'ongoing', 'completed'])->default('open');
                $table->date('start_date')->nullable();
                $table->timestamps();
            });
        }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leagues');
    }
};
