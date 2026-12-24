<div class="flex flex-wrap gap-x-3 gap-y-1 lg:flex-col lg:items-start">
    @if($placement)
        @foreach($placement->handovers as $document)
            <x-handover-pdf :href="route('placements.document', [$placement, $document->kind])" :label="ucfirst($document->kind).' PDF'" class="asset-link min-h-7" :title="$document->number" />
        @endforeach
        @if($placement->hasOriginalHandover())
            <x-handover-pdf :href="route('placements.document', [$placement, 'handover'])" label="Handover PDF" class="asset-link min-h-7" />
        @endif
        @if($placement->return_number)
            <x-handover-pdf :href="route('placements.document', [$placement, 'return'])" label="Return PDF" class="asset-link min-h-7" />
        @endif
    @elseif($asset)
        <x-handover-pdf :href="route('assets.bast', [$asset, $checkout, \App\Services\BastService::bastUrlSlug($asset, $checkout)])" :label="$tx->in ? 'Return PDF' : 'Handover PDF'" class="asset-link min-h-7" />
        <a class="asset-link inline-flex min-h-6 items-center gap-1" href="{{ route('assets.loan-form.checkout', [$asset, $checkout, \App\Services\BastService::loanFormUrlSlug($asset, $checkout)]) }}" download>
            <i data-lucide="download" class="size-3.5" aria-hidden="true"></i>Loan PDF
        </a>
    @else
        <span class="ui-meta">—</span>
    @endif
</div>
