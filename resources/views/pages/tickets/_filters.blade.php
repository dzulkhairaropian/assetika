<label class="asset-field">
    Date basis
    <select name="date_type" class="asset-input">
        <option value="created_at" @selected(request('date_type', 'created_at') === 'created_at')>Created date</option>
        <option value="request_date" @selected(request('date_type') === 'request_date')>Request date</option>
        <option value="both" @selected(request('date_type') === 'both')>Either date</option>
    </select>
</label>
<label class="asset-field">
    Start date
    <input class="asset-input min-w-0" type="date" name="start_date" value="{{ request('start_date', request('from_date', request('created_from'))) }}">
</label>
<label class="asset-field">
    End date
    <input class="asset-input min-w-0" type="date" name="end_date" value="{{ request('end_date', request('to_date', request('created_to'))) }}">
</label>
@foreach($filterOptions as $name => [$label, $placeholder, $options])
    <x-form.searchable-select :name="$name" :label="$label" :options="$options"
        :selected="request($name, $name === 'ticket_category_id' ? request('category_id') : null)"
        :placeholder="$placeholder" :multiple="true" class="min-w-0" input-class="asset-input" />
@endforeach
