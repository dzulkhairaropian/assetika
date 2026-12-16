@php
    $state = $component->inventoryStatus();
    $groups = \App\Models\Component::STATUS_GROUPS;
    [$tone, $symbol] = match (true) {
        in_array($state, $groups['installed'], true) => ['primary', 'cpu'],
        in_array($state, $groups['service'], true) => ['warning', 'wrench'],
        in_array($state, $groups['scrapped'], true) => ['danger', 'circle-x'],
        $component->canInstall() => ['success', 'circle-check'],
        default => ['secondary', 'info'],
    };
    if ($component->qty === 0 && in_array($state, $groups['ready'], true)) {
        $state = 'Out of Stock';
    }
@endphp
<x-ui.badge :color="$tone" :lucideIcon="$symbol" size="sm">{{ $state }}</x-ui.badge>
