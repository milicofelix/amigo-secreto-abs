@extends('layouts.amigo-secreto')

@section('title', 'Super Admin · Solicitações de organizador')

@section('content')
<section class="mx-auto max-w-5xl rounded-lg bg-white p-5 shadow">
    <a href="{{ route('super-admin.groups', absolute: false) }}" class="text-sm text-indigo-700 underline">Voltar ao painel Super Admin</a>
    <h1 class="mt-3 text-2xl font-bold text-indigo-700">Solicitações de organizador</h1>
    <x-auth-session-status class="mt-3" :status="session('status')" />
    @if ($errors->any())
        <p class="mt-3 text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="GET" action="{{ route('super-admin.organizer-requests.index', absolute: false) }}" class="my-5 flex flex-wrap items-end gap-3">
        <div>
            <label for="organizer-request-status" class="mb-1 block font-semibold">Situação</label>
            <select id="organizer-request-status" name="status" class="rounded border border-gray-300 bg-white p-2">
                <option value="" @selected($status === null)>Todas</option>
                @foreach ($labels as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded bg-indigo-600 px-4 py-2 font-semibold text-white">Filtrar</button>
    </form>

    <ul class="divide-y">
        @forelse ($applications as $application)
            <li class="flex flex-wrap items-start justify-between gap-3 py-4">
                <div class="break-words">
                    <h2 class="font-semibold">{{ $application->name }}</h2>
                    <p>{{ $application->email }}</p>
                    <p class="text-sm text-gray-700">Solicitada em {{ $application->created_at->format('d/m/Y H:i') }} · {{ $labels[$application->status] }}</p>
                    @if ($application->verified_at)
                        <p class="text-sm text-gray-700">E-mail confirmado em {{ $application->verified_at->format('d/m/Y H:i') }}</p>
                    @endif
                    @if ($application->decided_at)
                        <p class="text-sm text-gray-700">Decisão em {{ $application->decided_at->format('d/m/Y H:i') }} · {{ $application->reviewer?->name ?? 'Conta removida' }}</p>
                    @endif
                    @if ($application->pending_notice)
                        <p class="text-sm text-gray-700">{{ $application->notice_due_at ? 'Aviso pendente de envio' : 'Aviso sem entrega confirmada' }}</p>
                    @endif
                </div>
                @if ($application->status === \App\Models\OrganizerRequest::REVIEW)
                    <form method="POST" action="{{ route('super-admin.organizer-requests.decide', $application, absolute: false) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <button name="decision" value="approve" class="rounded bg-indigo-600 px-3 py-2 font-semibold text-white">Aprovar</button>
                        <button name="decision" value="reject" class="rounded border border-red-300 px-3 py-2 font-semibold text-red-700">Recusar</button>
                    </form>
                @elseif ($application->status === \App\Models\OrganizerRequest::APPROVED || ($application->pending_notice === 'reject' && !$application->notice_due_at))
                    <form method="POST" action="{{ route('super-admin.organizer-requests.resend', $application, absolute: false) }}">
                        @csrf
                        <button class="rounded border border-indigo-300 px-3 py-2 font-semibold text-indigo-700">{{ $application->status === \App\Models\OrganizerRequest::APPROVED ? 'Reenviar ativação' : 'Reenviar aviso de recusa' }}</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="py-3 text-gray-700">Nenhuma solicitação para esta situação.</li>
        @endforelse
    </ul>
    {{ $applications->links() }}
</section>
@endsection
