@extends('layouts.fullscreen-layout')
@section('title', 'Reset Password')

@section('content')
    <x-auth-shell heading="Reset Password" subheading="Choose a new password for your account." :back="true">
        @if (session('status'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('status')" class="mb-6" /></div>
        @endif
        @error('token')
            <div role="alert"><x-ui.alert :auto-close="false" variant="error" :message="$message" class="mb-6" /></div>
        @enderror
        @error('email')
            <div role="alert" class="mb-6 rounded-lg border border-error-200 bg-error-50 p-4 text-sm text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-400">
                <p>{{ $message }}</p>
                <a href="{{ route('password.request') }}" class="mt-2 inline-flex min-h-11 items-center font-medium underline">Request a new reset link</a>
            </div>
        @enderror
        <form method="POST" action="{{ route('password.update') }}" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true" @pageshow.window="submitting = false" :aria-busy="submitting" class="space-y-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email) }}">
            <x-auth-field name="password" label="New Password" type="password" autocomplete="new-password" placeholder="Enter your password" hint="Use at least 8 characters." minlength="8" />
            <x-auth-field name="password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" placeholder="Re-enter your password" minlength="8" />
            <x-auth-submit label="Reset Password" pending="Resetting password..." />
        </form>
    </x-auth-shell>
@endsection
