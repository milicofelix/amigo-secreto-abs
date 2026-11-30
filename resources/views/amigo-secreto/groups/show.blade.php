@extends('layouts.amigo-secreto')

@section('title', $group->name)

@section('content')
    <div class="max-w-5xl mx-auto px-4 space-y-4">
        <a href="{{ route('groups.index', ['year' => $group->eventYear()]) }}" class="inline-block font-semibold text-indigo-700 underline">
            ← Voltar aos grupos
        </a>

        <section class="rounded-lg bg-white p-6 shadow" aria-labelledby="group-name">
            <p class="text-sm text-gray-600">Modo de consulta · {{ $group->eventYear() }}</p>
            <h1 id="group-name" class="text-2xl font-bold text-indigo-700">{{ $group->name }}</h1>
            @if ($group->description)
                <p class="mt-2 text-gray-700">{{ $group->description }}</p>
            @endif
            <dl class="mt-4 space-y-2">
                <div><dt class="inline font-semibold">Data do evento</dt> <dd class="inline">{{ $group->event_date ?? 'A definir' }}</dd></div>
                <div><dt class="inline font-semibold">Local</dt> <dd class="inline">{{ $group->event_location ?? 'A definir' }}</dd></div>
                <div><dt class="inline font-semibold">Sorteio</dt> <dd class="inline">{{ $hasActiveDraw ? 'Realizado' : 'Pendente' }}</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-4">
                <a href="{{ route('amigo.dashboard', $group) }}" class="font-semibold text-indigo-700 underline">Ver dashboard</a>
                @if ($hasActiveDraw)
                    <a href="{{ route('draw.show', $group) }}" class="font-semibold text-indigo-700 underline">Ver acompanhamento do sorteio</a>
                @endif
            </div>
        </section>

        <section class="rounded-lg bg-white p-6 shadow" aria-labelledby="group-participants">
            <h2 id="group-participants" class="text-xl font-semibold">Participantes ({{ $participants->count() }})</h2>
            <ul class="mt-3 space-y-2">
                @forelse ($participants as $participant)
                    <li>{{ $participant->name }} · <span class="text-sm text-gray-600">{{ $participant->participationLabel() }}</span></li>
                @empty
                    <li class="text-gray-600">Nenhum participante cadastrado.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
