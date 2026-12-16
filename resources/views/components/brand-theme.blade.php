@php $primary = \App\Helpers\AppSetting::get('brand_color'); @endphp
@if($primary !== config('app.brand_color'))
    <style>
        :root {
            @foreach(\App\Support\BrandPalette::variables($primary) as $token => $color)
                --color-{{ $token }}: {{ $color }};
            @endforeach
        }
    </style>
@endif
