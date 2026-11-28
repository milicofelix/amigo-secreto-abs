@extends('layouts.amigo-secreto')

@section('page-title', 'Novo Participante')

<x-amigo-secreto-form-assets />

@section('content')
<div class="as-form-page as-form-page-narrow">

    <h1 class="as-form-title">
        ➕ Novo Participante — {{ $group->name }}
    </h1>

    <form method="POST" action="{{ route('participants.store', $group) }}" 
          enctype="multipart/form-data"
          class="as-panel">
        @csrf
        @include('amigo-secreto.participants._form')

        <div class="as-form-actions">
            <button type="submit" class="as-button">
                Adicionar
            </button>
        </div>
    </form>

    <a href="{{ route('groups.edit', $group, absolute: false) }}" class="mt-4 inline-block font-semibold text-indigo-700 underline">
        ← Voltar ao grupo
    </a>
</div>
@endsection
