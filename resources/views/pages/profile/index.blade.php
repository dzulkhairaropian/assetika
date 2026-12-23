@extends('layouts.app', ['title' => 'My Profile'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="My Profile" />

        @if(session('success'))
            <x-ui.alert variant="success" message="{{ session('success') }}" />
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Left Column: Profile Card -->
            <div class="space-y-4">
                <div class="asset-surface">
                    <div class="flex flex-col items-center p-5 wrap-anywhere">
                        <div class="mb-3 flex size-16 items-center justify-center rounded-full bg-brand-50 text-xl font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300" aria-hidden="true">
                            {{ collect(explode(' ', $user->name))->map(fn ($n) => mb_substr($n, 0, 1))->take(2)->join('') }}
                        </div>
                        <h2 class="text-center text-lg font-semibold text-gray-900 dark:text-white">{{ $user->name }}</h2>
                        <p class="ui-muted mb-4 text-center">{{ $user->position->name ?? 'No position' }}</p>

                        <div class="w-full space-y-3 border-t border-gray-100 dark:border-gray-800 pt-4 text-xs">
                            <div class="flex items-center gap-2.5">
                                <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-gray-50 dark:bg-gray-950 text-gray-400">
                                    <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                                </span>
                                <div class="flex flex-col">
                                    <span class="text-theme-xs text-gray-400 uppercase tracking-wider">Email</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ $user->email }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-gray-50 dark:bg-gray-950 text-gray-400">
                                    <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                                </span>
                                <div class="flex flex-col">
                                    <span class="text-theme-xs text-gray-400 uppercase tracking-wider">Phone</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ $user->phone ?? '-' }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-gray-50 dark:bg-gray-950 text-gray-400">
                                    <i data-lucide="home" class="w-3.5 h-3.5"></i>
                                </span>
                                <div class="flex flex-col">
                                    <span class="text-theme-xs text-gray-400 uppercase tracking-wider">Department</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ $user->department->name ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Edit Profile Form -->
            <div class="lg:col-span-2">
                <div class="asset-surface p-4 sm:p-5">
                    <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <!-- Section: Personal Information -->
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2 border-b border-gray-100 pb-2.5 dark:border-gray-800">
                                <i data-lucide="user" class="w-4 h-4 text-brand-500"></i>
                                Personal Information
                            </h3>
                            <div class="grid grid-cols-1 gap-x-4 gap-y-3.5 lg:grid-cols-2">
                                <div>
                                    <label for="name" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Full Name <span class="text-red-500">*</span>
                                    </label>
                                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                                        class="asset-input" />
                                    @error('name') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="email" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Email Address <span class="text-red-500">*</span>
                                    </label>
                                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                                        class="asset-input" />
                                    @error('email') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="phone" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Phone Number
                                    </label>
                                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+62..."
                                        class="asset-input" />
                                    @error('phone') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <hr class="border-gray-100 dark:border-gray-800">

                        <!-- Section: Organization Details -->
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2 border-b border-gray-100 pb-2.5 dark:border-gray-800">
                                <i data-lucide="home" class="w-4 h-4 text-brand-500"></i>
                                Organization Details
                            </h3>
                            <div class="grid grid-cols-1 gap-x-4 gap-y-3.5 lg:grid-cols-2">
                                <div>
                                    <label for="company_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Company
                                    </label>
                                    <select id="company_id" name="company_id"
                                        class="asset-input">
                                        <option value="">Select Company</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ old('company_id', $user->company_id) == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('company_id') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="department_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Department
                                    </label>
                                    <select id="department_id" name="department_id"
                                        class="asset-input">
                                        <option value="">Select Department</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" {{ old('department_id', $user->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}{{ $dept->company ? ' - ' . $dept->company->name : '' }}</option>
                                        @endforeach
                                    </select>
                                    @error('department_id') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="location_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Location
                                    </label>
                                    <select id="location_id" name="location_id"
                                        class="asset-input">
                                        <option value="">Select Location</option>
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" {{ old('location_id', $user->location_id) == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('location_id') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="position_id" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Position
                                    </label>
                                    <select id="position_id" name="position_id"
                                        class="asset-input">
                                        <option value="">Select Position</option>
                                        @foreach($positions as $pos)
                                            <option value="{{ $pos->id }}" {{ old('position_id', $user->position_id) == $pos->id ? 'selected' : '' }}>{{ $pos->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('position_id') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <hr class="border-gray-100 dark:border-gray-800">

                        <!-- Section: Security Settings -->
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2 border-b border-gray-100 pb-2.5 dark:border-gray-800">
                                <i data-lucide="lock" class="w-4 h-4 text-brand-500"></i>
                                Security Settings
                            </h3>
                            <div class="grid grid-cols-1 gap-x-4 gap-y-3.5 lg:grid-cols-2">
                                <div>
                                    <label for="password" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        New Password (Optional)
                                    </label>
                                    <input id="password" type="password" name="password" placeholder="Enter new password"
                                        class="asset-input" />
                                    @error('password') <p class="mt-1 text-theme-xs text-red-500">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="password_confirmation" class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                        Confirm New Password
                                    </label>
                                    <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Confirm new password"
                                        class="asset-input" />
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
                            <button type="submit" class="asset-primary">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
