@extends('layouts.app', ['title' => 'System Comments'])

@section('content')
    <div class="space-y-4">
        <x-common.page-breadcrumb pageTitle="Comments" />
        <div class="asset-surface">
            <x-assets.list-toolbar placeholder="Search comments" />
            <div class="w-full overflow-x-auto">
                <table class="asset-grid ui-table ui-directory">
                    <thead><tr><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Ticket</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">User</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Body</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Internal</th><th class="pr-4 text-left text-gray-500 dark:text-gray-400" scope="col">Date</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($comments as $comment)
                        <tr>
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90">#{{ $comment->request_id ?? '-' }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="User">{{ $comment->user_name ?? '-' }}</td>
                            <td class="asset-wide pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Body">{{ \Illuminate\Support\Str::limit($comment->body, 80) }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Internal">{{ $comment->is_internal ? 'Yes' : 'No' }}</td>
                            <td class="pr-4 text-theme-sm text-gray-500 dark:text-gray-400" data-label="Date">{{ $comment->created_at }}</td>
                        </tr>
                    @empty
                        <x-empty-state columns="5" variant="activity" title="No comments yet"
                            description="Comments added to records will appear here." />
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 p-4 dark:border-gray-800">{{ $comments->links() }}</div>
        </div>
    </div>
@endsection
