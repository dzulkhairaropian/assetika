<div class="grid gap-5 md:gap-6 lg:grid-cols-2">
    <section class="ui-panel ui-panel-body">
        <h2 class="ui-title">Buttons</h2>
        <p class="ui-muted mt-1">Choose an action to preview its confirmation dialog.</p>
        <div class="mt-5 flex flex-wrap gap-3">
            @foreach(['primary' => 'Primary', 'outline' => 'Outline', 'secondary' => 'Secondary', 'danger' => 'Danger'] as $variant => $label)
                <x-ui.button :variant="$variant" x-data @click="$dispatch('preview-dialog', '{{ $label }}')">{{ $label }}</x-ui.button>
            @endforeach
            <x-ui.button disabled>Disabled</x-ui.button>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            @foreach(['sm' => 'Small', 'md' => 'Default', 'lg' => 'Large'] as $size => $label)
                <x-ui.button :size="$size" x-data @click="$dispatch('preview-dialog', '{{ $label }}')">
                    <i data-lucide="plus" class="size-4" aria-hidden="true"></i> {{ $label }}
                </x-ui.button>
            @endforeach
        </div>
        <div class="mt-6 border-t border-gray-100 pt-5 dark:border-gray-800" x-data="{ action: '' }" @preview-dialog.window="action = $event.detail">
            <h2 class="ui-title">Modal</h2>
            <x-ui.button variant="outline" class="mt-4" @click="$dispatch('preview-dialog', 'Default')">
                <i data-lucide="panels-top-left" aria-hidden="true" class="size-4"></i> Open modal
            </x-ui.button>
            <x-ui.modal @preview-dialog.window="open = true" label="Action preview" class="max-w-md">
                <div class="p-6 sm:p-8">
                    <h3 class="ui-title pr-12"><span x-text="action"></span> button</h3>
                    <p class="ui-muted mt-3">This is a preview. Closing this dialog will leave your data unchanged.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <x-ui.button variant="outline" @click="open = false">Cancel</x-ui.button>
                        <x-ui.button @click="open = false">Done</x-ui.button>
                    </div>
                </div>
            </x-ui.modal>
        </div>
    </section>

    <section class="ui-panel ui-panel-body space-y-4">
        <h2 class="ui-title">Form controls</h2>
        <div>
            <x-ui.input label="Asset name" placeholder="Enter a device name" hint="Use the name shown in Inventory." />
        </div>
        <div>
            <x-ui.input type="select" label="Category">
                <option>Notebook</option>
                <option>Monitor</option>
                <option>Keyboard</option>
            </x-ui.input>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-ui.input label="Serial number" value="SN-001" error="This serial number is already in use." />
            </div>
            <div>
                <x-ui.input label="Asset tag" value="DB/NB/261215/001" disabled />
            </div>
        </div>
    </section>
    <section class="ui-panel ui-panel-body">
        <h2 class="ui-title">Status badges</h2>
        @foreach(['light' => 'Light', 'solid' => 'Solid'] as $style => $title)
            <h3 class="ui-muted mt-5 mb-3">{{ $title }}</h3>
            <div class="flex flex-wrap gap-2">
                @foreach(['primary' => 'Deployed', 'success' => 'Ready', 'warning' => 'In service', 'error' => 'Overdue', 'info' => 'On loan', 'secondary' => 'Retired'] as $color => $label)
                    <x-ui.badge :variant="$style" :color="$color">{{ $label }}</x-ui.badge>
                @endforeach
            </div>
        @endforeach
    </section>
    <section class="ui-panel ui-panel-body space-y-3">
        <h2 class="ui-title">Alerts</h2>
        @foreach(['success' => 'Assignment complete', 'warning' => 'Warranty expiring soon', 'error' => 'Check-in failed', 'info' => 'Handover pending'] as $variant => $title)
            <x-ui.alert :variant="$variant" :title="$title" :auto-close="false" />
        @endforeach
    </section>
</div>
