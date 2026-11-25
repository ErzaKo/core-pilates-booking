@extends('layouts.admin')

@section('title', 'Paneli')

@section('content')
    <h1 class="text-xl font-semibold">Mirë se vini, {{ auth()->user()->name }}</h1>
    <p class="mt-2">Këtu do të shfaqen rezervimet dhe orari.</p>
@endsection
