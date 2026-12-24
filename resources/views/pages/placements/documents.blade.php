<section id="documents" class="placement-panel min-w-0 scroll-mt-24 lg:col-span-2">
    <h2 class="font-semibold">Handover &amp; documents</h2>
    @if($placement->active && $placement->handovers->isEmpty())
        <form action="{{ route('placements.handovers', $placement) }}" method="POST" class="space-y-4">
            @csrf
            <p class="ui-muted">The original handover and any signed copy will stay on file.</p>
            @include('pages.placements.handover-editor', ['compact' => true])
            <button class="placement-primary w-full" @disabled($people->doesntContain('active', true))>Create Selected Handovers</button>
        </form>
    @endif

    @foreach($placement->handovers as $document)
        <div class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-medium">{{ App\Models\PlacementDocument::LABELS[$document->kind] }}</h3>
                <x-ui.badge size="sm" :color="$document->signed_path ? 'success' : 'warning'">{{ $document->signed_path ? 'Signed' : 'Awaiting signature' }}</x-ui.badge>
            </div>
            @include('pages.placements.parties')
            <x-handover-pdf :href="route('placements.document', [$placement, $document->kind])" :label="$document->number.' · PDF'" class="placement-link min-h-8 text-xs" />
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
            <x-handover-pdf :href="route('placements.document', [$placement, 'handover'])" :label="$placement->handover_number.' · PDF'" class="placement-link min-h-8 text-xs" />
            @if($placement->signed_path)
                <a class="placement-link block text-xs" href="{{ route('placements.signed', $placement) }}">Download original signed copy</a>
            @else
                @include('pages.placements.signed-upload', ['uploadUrl' => route('placements.upload', $placement)])
            @endif
        </details>
    @endif
    @if($placement->return_number)
        <x-handover-pdf :href="route('placements.document', [$placement, 'return'])" :label="$placement->return_number.' · PDF'" class="placement-action" />
    @endif
</section>
