@extends('layouts.fullscreen-layout')
@section('title', 'Create Account')

@section('content')
    <x-auth-shell heading="Create Account" subheading="Set up your account to start managing company assets." :back="true">
        @if (session('status'))
            <div role="status"><x-ui.alert :auto-close="false" variant="success" :message="session('status')" class="mb-6" /></div>
        @endif
        <form method="POST" action="{{ route('register') }}" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true" @pageshow.window="submitting = false" :aria-busy="submitting" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-auth-field name="fname" label="First Name" :value="old('fname')" autocomplete="given-name" placeholder="First name" maxlength="255" />
                <x-auth-field name="lname" label="Last Name" :value="old('lname')" autocomplete="family-name" placeholder="Last name" maxlength="255" />
            </div>
            <x-auth-field name="email" label="Email Address" type="email" :value="old('email')" autocomplete="email" placeholder="you@company.com" maxlength="255" />
            <x-auth-field name="password" label="Password" type="password" autocomplete="new-password" placeholder="Enter your password" hint="Use at least 8 characters." minlength="8" />
            <x-auth-field name="password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" placeholder="Re-enter your password" minlength="8" />
            <x-auth-submit label="Create Account" pending="Creating account..." />
        </form>
        <p class="mt-6 text-sm text-gray-600 dark:text-gray-400">Already have an account? <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">Sign In</a></p>
    </x-auth-shell>
@endsection
