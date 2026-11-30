@extends('layouts.amigo-secreto')

@section('title', 'Entrar como organizador')
@section('layout-class', 'as-groups-page as-login-page')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/groups-list.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/organizer-login.css') }}?v=1">
    <script src="{{ asset('organizer-login.js') }}?v=1" defer></script>
@endpush

@section('content')
<svg class="as-groups-sprite" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <symbol id="login-email" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
    <symbol id="login-lock" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></symbol>
    <symbol id="login-eye" viewBox="0 0 24 24"><path d="M2 12s3.7-6 10-6 10 6 10 6-3.7 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/></symbol>
    <symbol id="login-eye-closed" viewBox="0 0 24 24"><path d="M3 3l18 18M10 6.2c.6-.1 1.3-.2 2-.2 6.3 0 10 6 10 6a17.2 17.2 0 0 1-3.3 3.4M6.5 7.8A18.1 18.1 0 0 0 2 12s3.7 6 10 6c1.6 0 3.1-.4 4.3-1"/></symbol>
</svg>

<div class="as-login-stage">
    <div class="as-login-decoration" aria-hidden="true">
        <img class="as-login-gifts as-login-gifts-left" src="{{ asset('images/participant-gifts.webp') }}" width="640" height="427" alt="">
        <img class="as-login-gifts as-login-gifts-right" src="{{ asset('images/participant-gifts.webp') }}" width="640" height="427" alt="">
        <div class="as-login-tag">Amigo<br>Secreto <span>♡</span></div>
    </div>

    <section class="as-login-card" aria-labelledby="login-heading">
        <span class="as-login-gift" aria-hidden="true">🎁</span>
        <h1 id="login-heading">Amigo Secreto ABS</h1>
        <p class="as-login-intro">Acesse sua conta de organizador para gerenciar seus grupos e acompanhar os sorteios.</p>
        <x-auth-session-status class="as-login-status" role="status" :status="session('status')" />

        <form method="POST" action="{{ route('login', absolute: false) }}" class="as-login-form">
            @csrf
            <div class="as-login-field">
                <label for="email">E-mail</label>
                <div class="as-login-input">
                    <svg class="as-groups-icon" aria-hidden="true"><use href="#login-email"/></svg>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           placeholder="Seu e-mail" @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
                </div>
                <x-input-error id="login-email-error" :messages="$errors->get('email')" class="as-login-error" role="alert" />
            </div>
            <div class="as-login-field">
                <label for="password">Senha</label>
                <div class="as-login-input">
                    <svg class="as-groups-icon" aria-hidden="true"><use href="#login-lock"/></svg>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="Sua senha" @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror>
                    <button type="button" class="as-login-toggle" data-login-password-toggle aria-controls="password" aria-label="Mostrar senha" hidden>
                        <svg class="as-groups-icon" aria-hidden="true"><use href="#login-eye"/></svg>
                    </button>
                </div>
                <x-input-error id="login-password-error" :messages="$errors->get('password')" class="as-login-error" role="alert" />
            </div>
            <button type="submit" class="as-login-submit">Entrar</button>
            <div class="as-login-options">
                <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Lembrar meu acesso</label>
                <a href="{{ route('password.request', absolute: false) }}">Esqueci minha senha</a>
            </div>
        </form>

        <p class="as-login-request">Não tem conta de organizador? <a href="{{ route('organizer-request.create', absolute: false) }}">Cadastre-se</a></p>
    </section>
</div>
@endsection
