<?php

use App\Models\AmigoSecreto\AsDraw;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', fn (Blueprint $table) => $table->string('collective_reveal_timezone', 64)->nullable());

        Schema::table('as_draws', function (Blueprint $table) {
            $table->dateTime('collective_reveal_at')->nullable();
            $table->string('collective_reveal_timezone', 64)->nullable();
        });

        Schema::create('draw_pair_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained('as_draws')->cascadeOnDelete();
            $table->unsignedBigInteger('assignment_id')->unique();
            $table->text('giver_name');
            $table->text('receiver_name');
        });

        // Preserve the previous release rule for active draws. Cancelled draws may have had a different schedule.
        foreach (AsDraw::where('status', 'completed')->with('group')->lazyById() as $draw) {
            if (!$draw->cancelled_at && !$draw->collective_reveal_at && ($release = $draw->group->collectiveRevealAt())) {
                $draw->update([
                    'collective_reveal_at' => $release,
                    'collective_reveal_timezone' => config('app.timezone'),
                ]);
            }

            foreach ($draw->assignments()->with(['giver:id,group_id,name', 'receiver:id,group_id,name'])->lazyById() as $pair) {
                if ($pair->giver?->group_id == $draw->group_id && $pair->receiver?->group_id == $draw->group_id) {
                    $draw->snapshotPair($pair, $pair->giver->name, $pair->receiver->name);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_pair_snapshots');
        Schema::table('as_draws', fn (Blueprint $table) => $table->dropColumn(['collective_reveal_at', 'collective_reveal_timezone']));
        Schema::table('groups', fn (Blueprint $table) => $table->dropColumn('collective_reveal_timezone'));
    }
};
