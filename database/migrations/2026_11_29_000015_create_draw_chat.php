<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draw_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->unique()->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->unsignedInteger('last_sequence')->default(0);
            foreach (['giver', 'receiver'] as $side) {
                $table->unsignedInteger($side.'_read')->default(0);
                $table->boolean($side.'_muted')->default(false);
                $table->dateTime($side.'_notify_at')->nullable()->index();
            }
            $table->timestamps();
        });

        Schema::create('draw_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('draw_conversations')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('sender_side', 8);
            $table->uuid('request_id');
            $table->text('body');
            $table->timestamp('created_at');
            $table->unique(['conversation_id', 'sequence']);
            $table->unique(['conversation_id', 'sender_side', 'request_id'], 'draw_messages_request_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_messages');
        Schema::dropIfExists('draw_conversations');
    }
};
