@props(['submit', 'cancel', 'another' => false])
<section class="asset-panel">
    <h2 class="asset-heading"><i data-lucide="save" aria-hidden="true"></i>Actions</h2>
    <div class="grid gap-2">
        <button type="submit" class="asset-primary"><i data-lucide="check" class="size-4" aria-hidden="true"></i>{{ $submit }}</button>
        @if($another)
            <button type="submit" name="create_another" value="1" class="asset-action">
                <i data-lucide="plus" class="size-4" aria-hidden="true"></i>Save &amp; Add Another
            </button>
        @endif
        <a href="{{ $cancel }}" class="asset-action">Cancel</a>
    </div>
</section>
