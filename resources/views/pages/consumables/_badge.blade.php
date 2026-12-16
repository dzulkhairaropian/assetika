@if($consumable->isOutOfStock())
    <x-ui.badge color="error" size="sm" lucideIcon="circle-x">Out of Stock</x-ui.badge>
@elseif($consumable->isLowStock())
    <x-ui.badge color="warning" size="sm" lucideIcon="triangle-alert">Low Stock</x-ui.badge>
@else
    <x-ui.badge color="success" size="sm" lucideIcon="circle-check">In Stock</x-ui.badge>
@endif
