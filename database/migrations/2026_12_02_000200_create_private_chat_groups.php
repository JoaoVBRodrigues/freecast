<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('private_chat_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index('room_id');
        });

        Schema::create('private_chat_group_members', function (Blueprint $table) {
            $table->foreignId('group_id')->constrained('private_chat_groups')->cascadeOnDelete();
            $table->foreignId('room_membership_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('joined_after_id')->default(0);
            $table->primary(['group_id', 'room_membership_id']);
            $table->index('room_membership_id');
        });

        Schema::create('private_chat_group_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('private_chat_groups')->cascadeOnDelete();
            $table->string('author');
            $table->string('persona_name')->nullable();
            $table->string('message_type', 12);
            $table->text('body');
            $table->json('roll')->nullable();
            $table->json('asset_ids')->nullable();
            $table->timestamps();
            $table->index(['group_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_chat_group_messages');
        Schema::dropIfExists('private_chat_group_members');
        Schema::dropIfExists('private_chat_groups');
    }
};
