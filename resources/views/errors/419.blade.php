@extends('errors.layout')

@section('code', '419')
@section('heading', 'Faqja ka skaduar')
@section('message', 'Faqja qëndroi e hapur shumë gjatë, prandaj për siguri duhet rifreskuar. Ju lutem provoni përsëri.')

@section('action')
    <a href="{{ url()->previous() ?: url('/') }}" class="focus-ring rounded-full bg-taupe px-6 py-3 font-semibold text-cream shadow-lg shadow-taupe/25 transition hover:bg-taupe-dark">
        Provo përsëri
    </a>
@endsection
