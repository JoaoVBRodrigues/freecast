<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_character_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_character_id')->constrained('room_characters')->cascadeOnDelete();
            $table->string('key', 40);
            $table->string('name', 100);
            $table->string('kind', 20)->default('custom');
            $table->unsignedInteger('intensity')->default(1);
            $table->string('source', 100)->nullable();
            $table->foreignId('origin_character_id')->nullable()->constrained('room_characters')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('started_round')->default(1);
            $table->unsignedInteger('duration_rounds')->nullable();
            $table->unsignedInteger('expires_round')->nullable();
            $table->string('visibility', 12)->default('public');
            $table->json('effects')->default('{}');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['room_character_id', 'key']);
            $table->index(['room_id', 'visibility']);
        });

        Schema::create('room_character_concentrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_character_id')->unique()->constrained('room_characters')->cascadeOnDelete();
            $table->string('source_name', 100);
            $table->string('spell_name', 100)->nullable();
            $table->string('status', 12)->default('active');
            $table->unsignedInteger('started_round')->default(1);
            $table->unsignedInteger('revision')->default(1);
            $table->string('visibility', 12)->default('public');
            $table->json('effects')->default('{}');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_character_concentrations');
        Schema::dropIfExists('room_character_conditions');
    }
};
