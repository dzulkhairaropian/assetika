@if($asset)<input type="hidden" name="asset_id" value="{{ $asset->id }}">@endif
<label class="placement-field">Site name
    <input class="placement-input" name="site" maxlength="150" required value="{{ $record?->name ?? old('site') }}">
</label>
<label class="placement-field">Site address
    <input class="placement-input" name="address" maxlength="300" required value="{{ $record?->address ?? old('address') }}">
</label>
