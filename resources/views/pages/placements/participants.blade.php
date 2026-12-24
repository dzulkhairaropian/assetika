@php
    $labels = [
        'requester' => ['sender' => 'IT sender', 'receiver' => 'Requester'],
        'logistics' => ['sender' => 'IT sender', 'receiver' => 'Logistics recipient'],
        'sales' => ['sender' => 'Sales sender'],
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
            <div class="min-w-0">
                @if($field === 'sales_customer_pic')
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <label for="{{ $input }}" class="text-xs font-medium text-gray-600 dark:text-gray-400">Customer PIC <span class="text-error-500">*</span></label>
                        <button type="button" class="placement-link text-xs" x-cloak x-show="sitePic" @click="$refs.recipient.value = sitePic; $refs.recipient.focus()">Use on-site PIC</button>
                    </div>
                    <input id="{{ $input }}" name="{{ $input }}" x-ref="recipient" class="placement-input mt-1 w-full"
                        value="{{ old($key, $savedParties['receiver']['name'] ?? '') }}" required maxlength="100" placeholder="Customer recipient name">
                @else
                    <x-form.searchable-select :name="$input" :label="$side ? 'Knowing · '.$side.' (optional)' : $labels[$kind][$role]"
                        :required="$side === null" :selected="old($key, $savedParties[$role]['id'] ?? null)"
                        :x-effect="App\Models\PlacementDocument::allowsInactiveEmployee($kind, $role) ? 'options = placementPeople' : 'options = placementPeople.filter(person => person.active)'"
                        :detailed="true"
                        placeholder="Select employee" input-class="placement-input w-full" />
                @endif
                @error($key)<span class="mt-1 block text-xs text-error-600 dark:text-error-400">{{ $message }}</span>@enderror
            </div>
        @endforeach
    </div>
</fieldset>
