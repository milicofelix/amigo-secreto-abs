@extends('layouts.amigo-secreto-private')

@section('title', 'Solicitar conta de organizador')

@section('content')
    <section class="card" aria-labelledby="organizer-request-heading">
        <h1 id="organizer-request-heading">Quero organizar um Amigo Secreto</h1>
        <p>Confirme seu e-mail para que o Super Admin possa analisar a solicitação.</p>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        <form method="POST" action="{{ route('organizer-request.store', absolute: false) }}">
            @csrf
            <label for="request-name">Nome</label>
            <input id="request-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
            @error('name')<p class="error" role="alert">{{ $message }}</p>@enderror
            <label for="request-email">E-mail</label>
            <input id="request-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
            @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
            <button type="submit">Solicitar acesso</button>
        </form>
        <p><a href="{{ route('login', absolute: false) }}">Voltar ao login</a></p>
    </section>
@endsection
