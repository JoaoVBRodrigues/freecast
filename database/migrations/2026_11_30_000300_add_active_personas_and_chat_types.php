<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_characters', function (Blueprint $table) {
            $table->boolean('is_npc')->default(false);
        });

        Schema::table('room_memberships', function (Blueprint $table) {
            $table->foreignId('active_character_id')->nullable()->constrained('room_characters')->nullOnDelete();
        });

        Schema::table('room_messages', function (Blueprint $table) {
            $table->foreignId('persona_character_id')->nullable()->constrained('room_characters')->nullOnDelete();
            $table->string('persona_name', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('persona_character_id');
            $table->dropColumn('persona_name');
        });
        Schema::table('room_memberships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_character_id');
        });
        Schema::table('room_characters', function (Blueprint $table) {
            $table->dropColumn('is_npc');
        });
    }
};
