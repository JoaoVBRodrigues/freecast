<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_characters', function (Blueprint $table) {
            $table->jsonb('sheet_data')->default('{}');
        });
    }

    public function down(): void
    {
        Schema::table('room_characters', fn (Blueprint $table) => $table->dropColumn('sheet_data'));
    }
};
