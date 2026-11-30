@extends('layouts.amigo-secreto')

@section('page-title', 'Editar Participante')

<x-amigo-secreto-form-assets />

@section('content')
<div class="as-form-page as-form-page-narrow">

    <h1 class="as-form-title">
        ✏️ Editar Participante — {{ $group->name }}
    </h1>

    <form method="POST"
          action="{{ route('participants.update', [$group, $participant]) }}"
          enctype="multipart/form-data"
          data-track-changes
          class="as-panel">

        @csrf
        @method('PUT')

        {{-- Formulário compartilhado --}}
        @include('amigo-secreto.participants._form')

        {{-- Botão de submit --}}
        <div class="as-form-actions">
            <button type="submit"
                class="as-button">
                💾 Atualizar
            </button>
        </div>
    </form>

    <a href="{{ route('groups.edit', $group, absolute: false) }}" class="mt-4 inline-block font-semibold text-indigo-700 underline">
        ← Voltar ao grupo
    </a>
</div>
@endsection
