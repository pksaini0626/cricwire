@extends('errors._layout')

@section('title', 'Page not found')
@section('badge', 'Error 404')
@section('code', '404')
@section('heading', 'We could not find that page')
@section('message', 'The link may be broken, or the page may have moved. Check the address or head back to the live scores to keep following the action.')

@section('actions')
    <a class="cw-btn cw-btn-primary" href="{{ url('/live-scores') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        Go to live scores
    </a>
    <a class="cw-btn cw-btn-secondary" href="{{ url('/') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
        Back to home
    </a>
@endsection
