@extends('layouts.app', ['title' => 'System Histories'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Histories" />
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search histories" />
            <div class="w-full overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead><tr><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Ticket</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">User</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Field</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Description</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Date</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($histories as $history)
                        <tr>
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90">#{{ $history->request_id ?? '-' }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="User">{{ $history->user_name ?? '-' }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Field">{{ $history->field }}</td>
                            <td class="asset-wide pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Description">{{ \Illuminate\Support\Str::limit($history->description, 80) }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Date">{{ $history->created_at }}</td>
                        </tr>
                    @empty
                        <x-empty-state columns="5" variant="activity" title="No history yet"
                            description="Recorded changes will appear here." />
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 p-4 dark:border-gray-800">{{ $histories->links() }}</div>
        </div>
    </div>
@endsection
