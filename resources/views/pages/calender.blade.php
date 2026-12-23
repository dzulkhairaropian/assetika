@extends('layouts.app', ['title' => 'Asset Calendar'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Asset Calendar" />

        <p class="-mt-3 ui-muted">
            Schedule and monitor asset check-in due dates, maintenance windows, warranties, licenses, stock audits, and renewals.
        </p>

        <x-calender-area
            :isItAdmin="$isItAdmin ?? false"
            :isGaAdmin="$isGaAdmin ?? false"
            :initialDate="$initialDate ?? now()->toDateString()"
            :initialView="$initialView ?? 'dayGridMonth'"
        />
    </div>
@endsection
