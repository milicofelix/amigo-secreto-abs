<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_push_subscriptions', function (Blueprint $table) {
            $table->char('device_hash', 64)->nullable()->index();
            $table->char('access_scope', 64)->nullable();
            $table->dateTime('access_expires_at')->nullable();
        });

        Schema::create('draw_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained('as_draws')->cascadeOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('participant_push_subscriptions')->nullOnDelete();
            $table->string('channel', 10);
            $table->unsignedBigInteger('recipient_key');
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->dateTime('retry_at')->nullable();
            $table->timestamps();
            $table->unique(['draw_id', 'channel', 'recipient_key']);
            $table->index(['status', 'retry_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_notifications');
        Schema::table('participant_push_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['device_hash']);
            $table->dropColumn(['device_hash', 'access_scope', 'access_expires_at']);
        });
    }
};
