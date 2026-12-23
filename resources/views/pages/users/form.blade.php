@php
    $selectedRoles = collect(session()->hasOldInput() ? old('roles', []) : ($userRoles ?? []))->map(fn ($id) => (string) $id)->values();
    $active = (string) old('is_active', $account ? (int) $account->is_active : 1);
    $fields = [
        'company_id' => ['Company', $companies],
        'department_id' => ['Department', $departments],
        'position_id' => ['Job Position', $positions],
        'location_id' => ['Office Location', $locations],
    ];
@endphp
<div class="space-y-4">
    <x-assets.page-header :heading="$account ? 'Edit User' : 'Add User'"
        :description="$account ? 'Update contact details, organization and access for '.$account->name.'.' : 'Set up an employee account and choose the roles it needs.'"
        :items="[['label' => 'Users', 'url' => route('users.index')]]">
        <a class="asset-link inline-flex items-center gap-1.5" href="{{ route('users.index') }}"><i data-lucide="arrow-left" class="size-4" aria-hidden="true"></i>Back to Users</a>
    </x-assets.page-header>
    <form action="{{ $account ? route('users.update', $account) : route('users.store') }}" method="POST" class="asset-form"
          x-data="{ assigned: @js($selectedRoles), active: @js($active) }">
        @csrf
        @if($account)
            @method('PUT')
        @endif
        <div class="min-w-0 space-y-4">
            <section class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="user-round" aria-hidden="true"></i>Account information</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-assets.entry-field name="name" label="Full Name" required class="sm:col-span-2">
                        <input class="asset-input" id="name" name="name" value="{{ old('name', $account?->name) }}" required maxlength="255" autocomplete="name" placeholder="Employee name">
                    </x-assets.entry-field>
                    <x-assets.entry-field name="email" label="Email Address" required>
                        <input class="asset-input" id="email" name="email" type="email" value="{{ old('email', $account?->email) }}" required maxlength="255" autocomplete="email" placeholder="name@company.com">
                    </x-assets.entry-field>
                    <x-assets.entry-field name="phone" label="Phone Number">
                        <input class="asset-input" id="phone" name="phone" type="tel" value="{{ old('phone', $account?->phone) }}" maxlength="50" autocomplete="tel" placeholder="+62 812 3456 7890">
                    </x-assets.entry-field>
                </div>
            </section>
            <section class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="building-2" aria-hidden="true"></i>Organization</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($fields as $key => [$label, $items])
                        <div>
                            <x-form.searchable-select :name="$key" :label="$label" :placeholder="'Select '.strtolower($label)"
                                :options="$items->map(fn ($item) => ['id' => $item->id, 'text' => $item->name.($key === 'department_id' && $item->company ? ' · '.$item->company->name : '')])->all()"
                                :selected="old($key, $account?->{$key})" input-class="asset-input" />
                            @error($key)<p class="mt-1 text-xs text-error-700 dark:text-error-400" role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="lock-keyhole" aria-hidden="true"></i>{{ $account ? 'Change password' : 'Password' }}</h2>
                <p id="password-help" class="ui-meta">{{ $account ? 'Leave both fields blank to keep the current password.' : 'Use at least 8 characters.' }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach(['password' => $account ? 'New Password' : 'Password', 'password_confirmation' => 'Confirm Password'] as $key => $label)
                        <x-assets.entry-field :name="$key" :label="$label" :required="!$account">
                            <div class="relative" x-data="{ visible: false }">
                                <input class="asset-input pr-11" id="{{ $key }}" name="{{ $key }}" type="password" :type="visible ? 'text' : 'password'"
                                    autocomplete="new-password" minlength="8" @required(!$account) aria-describedby="password-help">
                                <button type="button" @click="visible = !visible" :aria-pressed="visible" aria-label="Show {{ strtolower($label) }}"
                                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-lg text-gray-500 hover:text-brand-600 dark:text-gray-400">
                                    <span x-show="!visible"><i data-lucide="eye" class="size-4" aria-hidden="true"></i></span>
                                    <span x-show="visible" x-cloak><i data-lucide="eye-off" class="size-4" aria-hidden="true"></i></span>
                                </button>
                            </div>
                        </x-assets.entry-field>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="min-w-0 space-y-4">
            <section class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="shield-check" aria-hidden="true"></i>Account access</h2>
                <x-assets.entry-field name="is_active" label="Account Status">
                    <select id="is_active" name="is_active" class="asset-input" x-model="active">
                        <option value="1" @selected($active === '1')>Active</option>
                        <option value="0" @selected($active === '0')>Inactive</option>
                    </select>
                    <span class="ui-meta" x-show="active === '0'" x-cloak>Inactive users cannot sign in.</span>
                </x-assets.entry-field>
                <fieldset class="min-w-0 border-t border-gray-100 pt-3 dark:border-gray-800">
                    <legend class="float-left mb-2 flex w-full items-center justify-between gap-2">
                        <span class="font-semibold">System roles *</span>
                        <span class="ui-meta" aria-live="polite"><span x-text="assigned.length">{{ $selectedRoles->count() }}</span> selected</span>
                    </legend>
                    <div class="clear-both max-h-80 space-y-1 overflow-y-auto">
                        @forelse($roles as $item)
                            <label class="flex min-h-10 cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-theme-sm wrap-anywhere hover:bg-gray-50 has-checked:bg-brand-50 has-checked:text-brand-700 dark:hover:bg-white/5 dark:has-checked:bg-brand-500/15 dark:has-checked:text-brand-300">
                                <input type="checkbox" name="roles[]" value="{{ $item->id }}" class="asset-select shrink-0" x-model="assigned" @checked($selectedRoles->contains($item->id))>
                                <span title="{{ $item->name }}">{{ \App\Helpers\AccessLabel::format($item->name) }}</span>
                            </label>
                        @empty
                            <p class="ui-muted">Create a role before assigning account access.</p>
                        @endforelse
                    </div>
                    @error('roles')<p class="mt-2 text-xs text-error-700 dark:text-error-400" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                @role('super_admin')
                    <a class="asset-link inline-flex items-center gap-1.5" href="{{ route('roles.index') }}" target="_blank" rel="noopener">
                        Manage roles<i data-lucide="arrow-up-right" class="size-4" aria-hidden="true"></i>
                    </a>
                @endrole
                <div class="grid gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="submit" class="asset-primary" @disabled($roles->isEmpty())>
                        <i data-lucide="check" class="size-4" aria-hidden="true"></i>{{ $account ? 'Save Changes' : 'Save User' }}
                    </button>
                    @unless($account)
                        <button type="submit" class="asset-action" name="create_another" value="1" @disabled($roles->isEmpty())>
                            <i data-lucide="plus" class="size-4" aria-hidden="true"></i>Save &amp; Add Another
                        </button>
                    @endunless
                    <a class="asset-action" href="{{ route('users.index') }}">Cancel</a>
                </div>
            </section>
        </aside>
    </form>
</div>
