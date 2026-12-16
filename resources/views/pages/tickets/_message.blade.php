<article @class(['min-w-0 p-4 sm:p-5', 'bg-amber-50/70 dark:bg-amber-950/20' => $internal])>
    <div class="flex flex-wrap items-center gap-2.5">
        @if($sender?->avatar)
            <img src="{{ $sender->avatar }}" alt="" class="size-9 shrink-0 rounded-full object-cover">
        @else
            <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 dark:bg-brand-950 dark:text-brand-300">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <h3 class="text-sm font-semibold wrap-anywhere text-gray-900 dark:text-white">{{ $name }}</h3>
            <p class="flex items-center gap-1 text-xs text-gray-600 dark:text-gray-400">
                @if($internal)
                    <i data-lucide="lock" class="size-3"></i>Internal note
                @else
                    {{ $role }}
                @endif
            </p>
        </div>
        <time datetime="{{ $date?->toAtomString() }}" title="{{ $date?->diffForHumans() }}" class="text-xs text-gray-500 dark:text-gray-400">{{ $date?->format('d M Y, H:i') }}</time>
    </div>
    <p class="mt-3 text-sm leading-relaxed whitespace-pre-wrap wrap-anywhere text-gray-700 dark:text-gray-300">{{ $body }}</p>
    @if($attachments->isNotEmpty())
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($attachments as $attachment)
                <a href="{{ Storage::url($attachment->path) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex min-w-0 items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-brand-600 hover:bg-gray-50 dark:border-gray-700 dark:text-brand-400 dark:hover:bg-gray-800">
                    <i data-lucide="paperclip" class="size-4 shrink-0"></i>
                    <span class="wrap-anywhere">{{ $attachment->filename }}</span>
                </a>
            @endforeach
        </div>
    @endif
</article>
