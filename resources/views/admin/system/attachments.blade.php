@extends('layouts.app', ['title' => 'System Attachments'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Attachments" />
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search attachments" />
            <div class="w-full overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead><tr><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">File</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">User</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Mime</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Size</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Date</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($attachments as $attachment)
                        <tr>
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90">{{ $attachment->filename }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="User">{{ $attachment->user_name ?? '-' }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Mime">{{ $attachment->mime_type }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Size">{{ number_format($attachment->size / 1024, 2) }} KB</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Date">{{ $attachment->created_at }}</td>
                        </tr>
                    @empty
                        <x-empty-state columns="5" variant="activity" title="No attachments yet"
                            description="Files added to records will appear here." />
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 p-4 dark:border-gray-800">{{ $attachments->links() }}</div>
        </div>
    </div>
@endsection
