<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participant_identities', function (Blueprint $table) {
            $table->id();
            $table->text('email');
            $table->string('email_hash', 64)->unique();
            $table->unsignedInteger('session_version')->default(1);
            $table->timestamp('verified_at');
            $table->timestamps();
        });

        Schema::create('participant_identity_links', function (Blueprint $table) {
            $table->id();
            $table->text('email');
            $table->string('token_hash', 64)->unique();
            $table->string('invite_hash', 64)->nullable();
            $table->foreignId('identity_id')->nullable()->constrained('participant_identities')->cascadeOnDelete();
            $table->unsignedInteger('session_version')->nullable();
            $table->timestamp('expires_at')->index();
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->timestamp('participant_identity_required_at')->nullable();
            $table->text('join_invite_code')->nullable();
            $table->string('join_invite_hash', 64)->nullable()->unique();
            $table->timestamp('join_invite_expires_at')->nullable();
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('identity_id')->nullable()->constrained('participant_identities')->restrictOnDelete();
            $table->string('expected_identity_hash', 64)->nullable();
            $table->string('invite_identity_hash', 64)->nullable();
            $table->unique(['group_id', 'identity_id']);
        });

        Schema::create('participant_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('identity_id')->constrained('participant_identities')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('status', 16)->default('pending');
            $table->timestamps();
            $table->unique(['group_id', 'identity_id']);
        });

        Schema::create('participant_identity_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('identity_id')->nullable()->constrained('participant_identities')->nullOnDelete();
            $table->unsignedBigInteger('group_id')->nullable();
            $table->string('type', 40);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_identity_events');
        Schema::dropIfExists('participant_join_requests');
        Schema::table('participants', function (Blueprint $table) {
            $table->dropUnique(['group_id', 'identity_id']);
            $table->dropConstrainedForeignId('identity_id');
            $table->dropColumn(['expected_identity_hash', 'invite_identity_hash']);
        });
        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(['join_invite_hash']);
            $table->dropColumn(['participant_identity_required_at', 'join_invite_code', 'join_invite_hash', 'join_invite_expires_at']);
        });
        Schema::dropIfExists('participant_identity_links');
        Schema::dropIfExists('participant_identities');
    }
};
