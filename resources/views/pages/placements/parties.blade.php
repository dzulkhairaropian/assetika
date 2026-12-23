<p class="ui-muted wrap-anywhere">{{ $document->parties['sender']['name'] }} &rarr; {{ $document->parties['receiver']['name'] }}</p>
@foreach(App\Models\PlacementDocument::WITNESS_SIDES as $role => $sides)
    @isset($document->parties[$role])
        <p class="ui-meta wrap-anywhere">Knowing · {{ $sides[$document->kind] }} &middot; {{ $document->parties[$role]['name'] }}</p>
    @endisset
@endforeach
