@foreach(['success', 'error'] as $variant)
    @if(session($variant))
        <x-ui.alert :variant="$variant" :message="session($variant)" />
    @endif
@endforeach
@if($errors->any())
    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
        @foreach($errors->all() as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
