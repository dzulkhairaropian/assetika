@php
    $labels = [
        'requester' => ['sender' => 'IT sender', 'receiver' => 'Requester'],
        'logistics' => ['sender' => 'IT sender', 'receiver' => 'Logistics recipient'],
        'return' => ['sender' => 'Returned by', 'receiver' => 'IT receiver'],
    ];
@endphp
<fieldset class="min-w-0 space-y-3 border-t border-gray-100 pt-3 dark:border-gray-800">
    <legend class="float-left mb-3 w-full text-theme-sm font-semibold">{{ App\Models\PlacementDocument::LABELS[$kind] }}</legend>
    <div class="clear-both grid gap-3 sm:grid-cols-2 {{ ($compact ?? false) ? 'lg:grid-cols-1' : '' }}">
        @foreach(App\Models\PlacementDocument::FIELDS[$kind] as $role => $field)
            @php
                $input = ($forReplacement ?? false) ? "replacement[$field]" : $field;
                $key = ($forReplacement ?? false) ? 'replacement.'.$field : $field;
                $side = App\Models\PlacementDocument::WITNESS_SIDES[$role][$kind] ?? null;
            @endphp
            <div @class(['min-w-0', 'sm:col-span-full' => $role === 'finance_witness'])>
                <x-form.searchable-select :name="$input" :label="$side ? 'Knowing · '.$side.' (optional)' : $labels[$kind][$role]"
                    :required="$side === null" :selected="old($key, $savedParties[$role]['id'] ?? null)"
                    :x-effect="$side ? 'options = placementPeople' : 'options = placementPeople.filter(person => person.active)'"
                    :detailed="true"
                    placeholder="Select employee" input-class="placement-input w-full" />
                @error($key)<span class="mt-1 block text-xs text-error-600 dark:text-error-400">{{ $message }}</span>@enderror
            </div>
        @endforeach
    </div>
</fieldset>
