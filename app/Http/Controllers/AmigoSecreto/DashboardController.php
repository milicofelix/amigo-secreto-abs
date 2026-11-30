<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AmigoSecreto\Group;

class DashboardController extends Controller
{
    public function index(Group $group)
    {
        $roster = $group->participants();
        if ($draw = $group->draws()->active()->latest('id')->first()) {
            $roster->whereIn('participants.id', $draw->assignments()->select('giver_id'));
        }

        // === Cálculos do dashboard ===
        $members = $group->participants()->orderBy('name')->get(['id', 'name']);
        $participants = $draw ? (clone $roster)->count() : $members->count();

        $reveals = (clone $roster)->whereNotNull('first_revealed_at');
        $revealed = (clone $reveals)->count();
        $notRevealed = $participants - $revealed;
        $percent = $participants > 0 ? round(($revealed / $participants) * 100, 1) : 0;
        $latestReveals = $reveals->latest('first_revealed_at')->take(5)->get(['name', 'first_revealed_at']);

        $giftIdeas = (clone $roster)->where('shared_gift_idea', true);
        $boughtGifts = (clone $roster)->where('bought_gift', true);
        $giftIdeaPosted = (clone $giftIdeas)->count();
        $giftBought = (clone $boughtGifts)->count();
        $latestGiftIdeas = $giftIdeas->latest('shared_gift_idea_at')->take(5)->get();
        $latestBoughtGifts = $boughtGifts->latest('bought_gift_at')->take(5)->get();

        return view('amigo-secreto.dashboard.index', [
            'group' => $group,
            'participants' => $participants,
            'members' => $members,
            'revealed' => $revealed,
            'notRevealed' => $notRevealed,
            'canDrawStarter' => $draw !== null && $participants > 0 && $notRevealed === 0,
            'percent' => $percent,
            'latestReveals' => $latestReveals,
            'giftIdeaPosted' => $giftIdeaPosted,
            'giftBought' => $giftBought,
            'latestGiftIdeas' => $latestGiftIdeas,
            'latestBoughtGifts' => $latestBoughtGifts
        ]);
    }

    public function startDraw(Group $group)
    {
        $participants = $group->withDrawLock(function (Group $locked) {
            $draw = $locked->draws()->active()->latest('id')->first();

            return $draw
                ? $locked->participants()->whereIn('participants.id', $draw->assignments()->select('giver_id'))
                    ->get(['id', 'name', 'first_revealed_at'])
                : collect();
        });

        if ($participants->isEmpty() || $participants->contains(fn ($participant) => $participant->first_revealed_at === null)) {
            return redirect()->route('amigo.dashboard', $group);
        }

        // nome e id para a roleta
        $nomes = $participants->map(fn($p) => [
            'id' => $p->id,
            'nome' => $p->name
        ]);

        // sorteia um
        $sorteado = $participants->random();

        return view('amigo-secreto.dashboard.sortear', [
            'group'     => $group,
            'nomes'     => $nomes,
            'sorteado'  => $sorteado
        ]);
    }

    public function home(Request $request)
    {
        if (!$request->user()?->is_organizer) {
            return view('amigo-secreto.home');
        }

        if ($request->routeIs('home') && $request->user()->can('access-super-admin')) {
            return redirect()->route('super-admin.groups');
        }

        $year = Group::selectedYear($request->query('year'));

        return redirect()->route('dashboard.select', ['year' => $year]);
    }

    public function selectGroup(Request $request)
    {
        $selectedYear = Group::selectedYear($request->query('year'));
        $groups = Group::viewableBy($request->user())->forYear($selectedYear)->withCount('participants')
            ->withExists(['draws as has_active_draw' => fn ($query) => $query->active()])
            ->orderBy('name')->get();

        return view('amigo-secreto.dashboard.select-group', compact('groups', 'selectedYear'));
    }

    public function revealedFriends(Group $group)
    {
        return $group->withDrawLock(function (Group $locked) {
            $draw = $locked->draws()->active()->latest('id')->first();
            if ($draw && !$draw->canRevealCollectively()) {
                return redirect()
                    ->route('draw.show', $locked)
                    ->with('warning', 'A revelação coletiva ainda não está disponível.');
            }

            $results = $draw?->pairSnapshots()->get()->sortBy('giver_name', SORT_NATURAL | SORT_FLAG_CASE) ?? collect();

            return view('amigo-secreto.dashboard.revealed-friends', ['group' => $locked, 'results' => $results]);
        });
    }
}
