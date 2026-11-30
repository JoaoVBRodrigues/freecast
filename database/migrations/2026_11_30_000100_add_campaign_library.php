<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_asset_folders', function (Blueprint $table) {
            $table->boolean('private_scope')->nullable();
            $table->unsignedInteger('revision')->default(1);
        });

        Schema::create('room_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('room_asset_folders')->noActionOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 120);
            $table->text('body');
            $table->boolean('private_scope')->default(false);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->index(['room_id', 'folder_id']);
        });

        Schema::create('room_document_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_membership_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->index(['room_document_id', 'revoked_at']);
            $table->index('room_membership_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_document_grants');
        Schema::dropIfExists('room_documents');
        Schema::table('room_asset_folders', function (Blueprint $table) {
            $table->dropColumn(['private_scope', 'revision']);
        });
    }
};
