@extends('layouts.amigo-secreto-private')

@section('title', 'Resultado individual')
@section('private-body-class', 'as-celebration-page')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/amigo-secreto-celebration.css') }}?v=1">
@endpush

@section('content')
<x-amigo-secreto-celebration-hero title="Resultado individual">
    {{ $groupName }}
</x-amigo-secreto-celebration-hero>

<section class="card" aria-labelledby="one-time-result">
    <h2 id="one-time-result">Você tirou {{ $receiverName }}!</h2>
    <p class="notice" role="status">A consulta foi registrada. Anote o nome antes de sair desta página, pois o código já foi utilizado.</p>
    <a class="button secondary" href="{{ route('pwa.participant', absolute: false) }}">Voltar ao Meu Amigo Secreto</a>
</section>
<script>
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.replace(@json(route('pwa.participant', absolute: false)));
    });
</script>
@endsection
