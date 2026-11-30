<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_identities', function (Blueprint $table) {
            $table->text('email')->nullable()->change();
            $table->string('email_hash', 64)->nullable()->change();
            $table->text('phone')->nullable();
            $table->string('phone_hash', 64)->nullable()->unique();
        });

        Schema::table('participant_identity_links', function (Blueprint $table) {
            $table->text('email')->nullable()->change();
            $table->text('phone')->nullable();
            $table->string('otp_hash', 64)->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->string('expected_identity_phone_hash', 64)->nullable();
            $table->string('invite_identity_phone_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (\DB::table('participant_identities')->whereNull('email')->exists()) {
            throw new RuntimeException('Contas sem e-mail precisam de outro canal verificado antes do rollback.');
        }

        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn([
            'expected_identity_phone_hash', 'invite_identity_phone_hash',
        ]));
        \DB::table('participant_identity_links')->whereNull('email')->delete();
        Schema::table('participant_identity_links', function (Blueprint $table) {
            $table->dropColumn(['phone', 'otp_hash', 'otp_attempts']);
            $table->text('email')->nullable(false)->change();
        });
        Schema::table('participant_identities', function (Blueprint $table) {
            $table->dropUnique(['phone_hash']);
            $table->dropColumn(['phone', 'phone_hash']);
            $table->text('email')->nullable(false)->change();
            $table->string('email_hash', 64)->nullable(false)->change();
        });
    }
};
