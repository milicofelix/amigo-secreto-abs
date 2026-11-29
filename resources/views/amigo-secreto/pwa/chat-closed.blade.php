@extends('layouts.amigo-secreto-private')

@section('title', 'Chat anônimo')

@section('content')
<section class="card">
    <h1>Esta conversa foi encerrada.</h1>
    <p>As conversas ficam disponíveis até a revelação coletiva ou o cancelamento do sorteio.</p>
    <a href="{{ route('pwa.participant', absolute: false) }}" class="button">Voltar ao Meu Amigo Secreto</a>
</section>
@endsection
