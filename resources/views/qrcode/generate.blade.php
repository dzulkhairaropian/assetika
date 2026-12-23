@extends('layouts.app', ['title' => 'QR Code Generator'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="QR Code Generator" />
        <figure class="asset-panel text-center">
            <div class="mx-auto w-fit max-w-full rounded-lg bg-white p-4 [&_svg]:h-auto [&_svg]:max-w-full">
                {!! $qrCode !!}
            </div>
            <figcaption class="ui-muted">Scan this QR code with your phone to open the example website.</figcaption>
        </figure>
    </div>
@endsection
