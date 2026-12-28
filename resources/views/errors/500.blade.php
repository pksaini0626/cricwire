@extends('errors._layout')

@section('title', 'Server error')
@section('badge', 'Error 500')
@section('code', '500')
@section('heading', 'Something went wrong on our side')
@section('message', 'We hit an unexpected problem while loading this page. Please reload in a moment. If it keeps happening, come back to the home page and try again.')

@section('actions')
    <a class="cw-btn cw-btn-primary" href="{{ url()->current() }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
        Reload this page
    </a>
    <a class="cw-btn cw-btn-secondary" href="{{ url('/') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
        Back to home
    </a>
@endsection
