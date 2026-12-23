@role('super_admin')
    <nav aria-label="Users and roles" class="flex gap-1 border-b border-gray-200 dark:border-gray-800">
        @foreach(['users' => 'Users', 'roles' => 'Roles'] as $section => $label)
            <a href="{{ route($section.'.index') }}" @if(request()->routeIs($section.'.*')) aria-current="page" @endif
               class="-mb-px inline-flex min-h-10 items-center gap-2 border-b-2 border-transparent px-3 text-theme-sm font-medium text-gray-600 hover:text-gray-900 aria-[current=page]:border-brand-500 aria-[current=page]:text-brand-600 dark:text-gray-400 dark:hover:text-white dark:aria-[current=page]:text-brand-400">
                <i data-lucide="{{ $section === 'users' ? 'users' : 'shield-check' }}" class="size-4" aria-hidden="true"></i>{{ $label }}
            </a>
        @endforeach
    </nav>
@endrole
