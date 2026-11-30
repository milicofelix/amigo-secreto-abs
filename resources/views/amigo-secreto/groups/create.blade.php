@extends('layouts.amigo-secreto')

@section('title', 'Criar grupo')

<x-amigo-secreto-form-assets />

@section('content')
<div class="as-form-page as-form-page-narrow">
    <a class="as-back-link" href="{{ route('groups.index', ['year' => request('year', now()->year)], absolute: false) }}">← Meus grupos</a>
    <h1 class="as-form-title">Criar novo grupo</h1>

    <form method="POST" action="{{ route('groups.store') }}" class="as-panel">
        @csrf
        @include('amigo-secreto.groups._form')
        <div class="as-form-actions">
            <button type="submit" class="as-button">Criar grupo</button>
        </div>
    </form>
</div>
@endsection
