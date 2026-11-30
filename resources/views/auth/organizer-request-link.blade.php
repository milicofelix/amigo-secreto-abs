@extends('layouts.amigo-secreto-private')

@section('title', $stage === 'confirm' ? 'Confirmar e-mail' : 'Ativar conta de organizador')

@push('head')
    <script src="{{ asset('organizer-request-link.js') }}" defer></script>
@endpush

@section('content')
    <section class="card" aria-labelledby="organizer-link-heading">
        <h1 id="organizer-link-heading">{{ $stage === 'confirm' ? 'Confirme seu e-mail' : 'Ative sua conta de organizador' }}</h1>
        @error('token')<p class="error" role="alert">{{ $message }}</p>@enderror
        @if (isset($passwordError))
            <p class="error" role="alert">{{ $passwordError }}</p>
        @endif
        <p id="organizer-link-guidance">Abra o link completo que você recebeu por e-mail.</p>
        <noscript><p>Ative o JavaScript e abra o link do e-mail novamente.</p></noscript>
        <form id="organizer-link" method="POST" action="{{ route('organizer-request.redeem', compact('stage', 'id'), absolute: false) }}" hidden>
            @csrf
            <input type="hidden" name="token" value="{{ $retryToken ?? '' }}">
            @if ($stage === 'activate')
                <p>Se já tem conta, use sua senha atual no login após a ativação. Para uma conta nova, defina a senha abaixo.</p>
                <label for="organizer-password">Nova senha</label>
                <input id="organizer-password" type="password" name="password" autocomplete="new-password" maxlength="72">
                <label for="organizer-password-confirmation">Repita a nova senha</label>
                <input id="organizer-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" maxlength="72">
            @endif
            <button type="submit">{{ $stage === 'confirm' ? 'Confirmar e-mail' : 'Ativar conta' }}</button>
        </form>
        <p><a href="{{ route('login', absolute: false) }}">Voltar ao login</a></p>
    </section>
@endsection
