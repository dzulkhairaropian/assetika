@extends('layouts.fullscreen-layout')
@section('title', 'Forgot Password')

@section('content')
    <x-auth-shell heading="Forgot Password" subheading="Enter your account email and we will send you a password reset link." :back="true">
        @if (session('status'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('status')" class="mb-6" /></div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true" @pageshow.window="submitting = false" :aria-busy="submitting" class="space-y-6">
            @csrf
            <x-auth-field name="email" label="Email Address" type="email" :value="old('email')" autocomplete="email" placeholder="you@company.com" maxlength="255" />
            <x-auth-submit label="Send Reset Link" pending="Sending reset link..." />
        </form>
    </x-auth-shell>
@endsection
