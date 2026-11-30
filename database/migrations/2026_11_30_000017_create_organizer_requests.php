<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('status', 16)->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->uuid('notice_version')->nullable();
            $table->timestamp('link_expires_at')->nullable();
            $table->string('pending_notice', 10)->nullable();
            $table->timestamp('notice_due_at')->nullable()->index();
            $table->unsignedTinyInteger('notice_attempts')->default(0);
            $table->timestamps();
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_requests');
    }
};
