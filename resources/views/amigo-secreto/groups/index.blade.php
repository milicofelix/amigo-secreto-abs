@extends('layouts.amigo-secreto')

@section('content')
<div class="max-w-5xl mx-auto mt-6 px-4">

    <h1 class="text-2xl md:text-3xl font-bold text-black">
        🎁 {{ $canConsultAllGroups ? 'Grupos de Amigo Secreto' : 'Meus Grupos de Amigo Secreto' }}
    </h1>
    <p class="mt-1 mb-6 text-sm text-gray-600">
        @if ($canConsultAllGroups)
            Consulta de grupos · {{ $selectedYear }}
        @else
            Conta de organização #{{ auth()->id() }} · {{ auth()->user()->email }}
        @endif
    </p>

    @can('create', \App\Models\AmigoSecreto\Group::class)
        <a href="{{ route('groups.create', ['year' => $selectedYear]) }}"
           class="bg-green-600 text-white px-4 py-2 rounded mb-6 inline-block hover:bg-green-700">
            + Novo Grupo
        </a>
    @endcan

    @if(session('success'))
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif


    {{-- LISTAGEM DOS GRUPOS --}}
    @forelse ($groups as $group)
        <div class="bg-white shadow rounded p-4 mb-4">
            <h2 class="font-semibold text-xl">{{ $group->name }}</h2>
            <p class="text-gray-600">{{ $group->description }}</p>

            <p class="text-sm text-gray-500 mt-2">
                <strong>Data do evento:</strong> {{ $group->event_date ?? 'não definida' }} <br>
                <strong>Local:</strong> {{ $group->event_location ?? 'não informado' }}
            </p>

            <div class="mt-4 flex flex-col sm:flex-row sm:items-center gap-2">

                <a href="{{ route($canConsultAllGroups ? 'groups.show' : 'groups.edit', $group) }}"
                   class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 w-full sm:w-auto text-center">
                    {{ $canConsultAllGroups ? 'Visualizar grupo' : 'Gerenciar' }}
                </a>

                {{-- VER RESULTADO --}}
                @if($group->has_active_draw)
                    <a href="{{ route('draw.show', ['group' => $group->id]) }}"
                       class="bg-indigo-600 text-white px-3 py-1 rounded hover:bg-indigo-700 w-full sm:w-auto text-center text-sm">
                        👁️ Ver Resultado
                    </a>
                @endif

                @can('manage', $group)
                <form method="POST"
                      action="{{ route('groups.destroy', $group) }}"
                      class="w-full sm:w-auto"
                      onsubmit="return confirm('Excluir este grupo definitivamente? Os participantes, sorteios, resultados e conversas do grupo serão apagados.')">
                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 w-full">
                        Excluir grupo
                    </button>
                </form>
                @endcan

            </div>
        </div>
    @empty
        <div class="rounded bg-white p-4 text-gray-700">
            <p>{{ $canConsultAllGroups ? 'Nenhum grupo em '.$selectedYear.'.' : 'Nenhum grupo criado por esta conta em '.$selectedYear.'.' }}</p>
        </div>
    @endforelse


</div>
@endsection
