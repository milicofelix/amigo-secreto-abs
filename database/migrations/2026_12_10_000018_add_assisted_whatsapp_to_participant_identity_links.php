<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_identity_links', function (Blueprint $table) {
            $table->foreignId('assisted_participant_id')->nullable()->constrained('participants')->cascadeOnDelete();
            $table->text('assisted_code')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('participant_identity_links', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assisted_participant_id');
            $table->dropColumn('assisted_code');
        });
    }
};
