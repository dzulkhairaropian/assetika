<section id="documents" class="placement-panel min-w-0 scroll-mt-24 lg:col-span-2">
    <h2 class="font-semibold">Handover &amp; documents</h2>
    @if($placement->active && $placement->handovers->isEmpty())
        <form action="{{ route('placements.handovers', $placement) }}" method="POST" class="space-y-4">
            @csrf
            <p class="ui-muted">Select the participants for two new handovers. The original document and any signed copy will stay on file.</p>
            @foreach(array_keys(App\Models\PlacementDocument::HANDOVERS) as $kind)
                @include('pages.placements.participants', ['kind' => $kind, 'compact' => true])
            @endforeach
            <button class="placement-primary w-full" @disabled($people->isEmpty())>Create Both Handovers</button>
        </form>
    @endif

    @foreach($placement->handovers->sortByDesc('kind') as $document)
        @php($parties = $document->parties)
        <div class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-medium">{{ App\Models\PlacementDocument::LABELS[$document->kind] }}</h3>
                <x-ui.badge size="sm" :color="$document->signed_path ? 'success' : 'warning'">{{ $document->signed_path ? 'Signed' : 'Awaiting signature' }}</x-ui.badge>
            </div>
            <p class="ui-muted wrap-anywhere">{{ $parties['sender']['name'] }} &rarr; {{ $parties['receiver']['name'] }}</p>
            @isset($parties['witness'])
                <p class="ui-meta">Knowing party &middot; {{ $parties['witness']['name'] }}</p>
            @endisset
            <a class="placement-link inline-flex items-center gap-2 text-xs" href="{{ route('placements.document', [$placement, $document->kind]) }}">
                <i data-lucide="download" class="size-4 shrink-0"></i>{{ $document->number }} &middot; PDF
            </a>
            @if($document->signed_path)
                <a class="placement-action w-full" href="{{ route('placements.signed', [$placement, $document->kind]) }}">Download signed {{ $document->kind }} copy</a>
            @else
                <details>
                    <summary class="placement-link cursor-pointer text-xs">Upload signed {{ $document->kind }} copy</summary>
                    @include('pages.placements.signed-upload', ['uploadUrl' => route('placements.upload', [$placement, $document->kind])])
                </details>
            @endif
        </div>
    @endforeach

    @if($placement->hasOriginalHandover())
        <details class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
            <summary class="cursor-pointer font-medium">Original customer handover</summary>
            <a class="placement-link block text-xs" href="{{ route('placements.document', [$placement, 'handover']) }}">{{ $placement->handover_number }} &middot; PDF</a>
            @if($placement->signed_path)
                <a class="placement-link block text-xs" href="{{ route('placements.signed', $placement) }}">Download original signed copy</a>
            @else
                @include('pages.placements.signed-upload', ['uploadUrl' => route('placements.upload', $placement)])
            @endif
        </details>
    @endif
    @if($placement->return_number)
        <a class="placement-action" href="{{ route('placements.document', [$placement, 'return']) }}"><i data-lucide="download" class="size-4"></i>{{ $placement->return_number }} &middot; PDF</a>
    @endif
</section>
