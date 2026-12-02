<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_library_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('room_asset_folders')->noActionOnDelete();
            $table->foreignId('map_id')->nullable()->constrained('room_maps')->cascadeOnDelete();
            $table->foreignId('character_id')->nullable()->constrained('room_characters')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label', 120)->nullable();
            $table->boolean('private_scope')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['room_id', 'map_id']);
            $table->unique(['room_id', 'character_id']);
            $table->index(['room_id', 'folder_id', 'sort_order']);
        });
        DB::statement('ALTER TABLE room_library_references ADD CONSTRAINT room_library_references_one_target CHECK ((map_id IS NULL) <> (character_id IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('room_library_references');
    }
};
