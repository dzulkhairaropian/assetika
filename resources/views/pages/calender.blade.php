@extends('layouts.app')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-common.page-breadcrumb pageTitle="Asset Calendar" :items="[['label' => 'Calendar']]" />
                <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Schedule and monitor asset check-in due dates, maintenance windows, warranties, licenses, stock audits, and renewals.
                </p>
            </div>
        </div>

        <x-calender-area
            :isItAdmin="$isItAdmin ?? false"
            :isGaAdmin="$isGaAdmin ?? false"
            :initialDate="$initialDate ?? now()->toDateString()"
            :initialView="$initialView ?? 'dayGridMonth'"
        />
    </div>
@endsection
