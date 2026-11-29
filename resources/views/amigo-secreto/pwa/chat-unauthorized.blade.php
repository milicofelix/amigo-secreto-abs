@extends('layouts.amigo-secreto-private')

@section('title', 'Acesso ao chat · Amigo Secreto ABS')

@section('content')
<section class="card" aria-labelledby="chat-access-title">
    <h1 id="chat-access-title">Entre para acessar o chat</h1>
    <p>Use o e-mail da sua conta de participante para receber um link de acesso. Depois de entrar, abra <strong>Meu Amigo Secreto</strong> e selecione a conversa.</p>
    <a href="{{ route('participant.identity', absolute: false) }}" class="button">Entrar como participante</a>
</section>
@endsection
