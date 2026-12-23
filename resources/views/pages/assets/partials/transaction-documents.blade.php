<div class="flex flex-wrap gap-x-3 gap-y-1 lg:flex-col lg:items-start">
    @if($placement)
        @foreach($placement->handovers as $document)
            <a class="asset-link inline-flex min-h-6 items-center gap-1" href="{{ route('placements.document', [$placement, $document->kind]) }}" title="{{ $document->number }}">
                <i data-lucide="download" class="size-3.5" aria-hidden="true"></i>{{ ucfirst($document->kind) }} PDF
            </a>
        @endforeach
        @if($placement->hasOriginalHandover())
            <a class="asset-link" href="{{ route('placements.document', [$placement, 'handover']) }}">Handover PDF</a>
        @endif
        @if($placement->return_number)
            <a class="asset-link" href="{{ route('placements.document', [$placement, 'return']) }}">Return PDF</a>
        @endif
    @elseif($asset)
        <a class="asset-link inline-flex min-h-6 items-center gap-1" href="{{ route('assets.bast', [$asset, $checkout, \App\Services\BastService::bastUrlSlug($asset, $checkout)]) }}" download>
            <i data-lucide="file-text" class="size-3.5" aria-hidden="true"></i>{{ $tx->in ? 'Return' : 'Handover' }} PDF
        </a>
        <a class="asset-link inline-flex min-h-6 items-center gap-1" href="{{ route('assets.loan-form.checkout', [$asset, $checkout, \App\Services\BastService::loanFormUrlSlug($asset, $checkout)]) }}" download>
            <i data-lucide="download" class="size-3.5" aria-hidden="true"></i>Loan PDF
        </a>
    @else
        <span class="ui-meta">—</span>
    @endif
</div>
