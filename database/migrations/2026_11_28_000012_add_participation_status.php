<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('participants', 'participation_status')) {
            Schema::table('participants', fn (Blueprint $table) => $table->string('participation_status', 12)->default('pending'));
        }

        DB::table('participants')->where('participation_status', 'pending')->where(function ($participants) {
            $participants->whereNotNull('identity_id')->orWhere(function ($legacy) {
                $legacy->whereNull('expected_identity_hash')->whereNull('expected_identity_phone_hash')
                    ->whereIn('group_id', DB::table('groups')->select('id')->whereNull('participant_identity_required_at'));
            });
        })->update(['participation_status' => 'confirmed']);
    }

    public function down(): void
    {
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn('participation_status'));
    }
};
