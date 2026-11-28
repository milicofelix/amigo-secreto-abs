<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_join_requests', fn (Blueprint $table) => $table->text('whatsapp')->nullable());
    }

    public function down(): void
    {
        Schema::table('participant_join_requests', fn (Blueprint $table) => $table->dropColumn('whatsapp'));
    }
};
