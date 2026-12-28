@extends('errors._layout')

@section('title', 'Sign in required')
@section('badge', 'Error 401')
@section('code', '401')
@section('heading', 'Please sign in to continue')
@section('message', 'This page is only available to signed-in CricWire users. Sign in with your Google account to open it, or return to the live scores.')

@section('actions')
    <a class="cw-btn cw-btn-primary" href="{{ url('/auth/google/redirect') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
        Sign in with Google
    </a>
    <a class="cw-btn cw-btn-secondary" href="{{ url('/') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
        Back to home
    </a>
@endsection
