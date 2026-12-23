@extends('layouts.app', ['title' => 'Knowledge Base'])

@section('content')
<div class="space-y-4" x-data="{
    selectedItems: [],
    selectAll: false,
    toggleAll() {
        this.selectAll = !this.selectAll;
        if (this.selectAll) {
            this.selectedItems = Array.from(document.querySelectorAll('.row-checkbox')).map(el => Number(el.value));
        } else {
            this.selectedItems = [];
        }
    },
    toggleItem(id) {
        if (this.selectedItems.includes(id)) {
            this.selectedItems = this.selectedItems.filter(i => i !== id);
        } else {
            this.selectedItems.push(id);
        }
        this.selectAll = this.selectedItems.length === document.querySelectorAll('.row-checkbox').length;
    }
}">
    <x-common.page-breadcrumb pageTitle="Knowledge Base" />

    <p class="-mt-3 ui-muted">
        Find instructions and solutions for common support issues.
    </p>

    @if(session('success'))
        <x-ui.alert variant="success" message="{{ session('success') }}" />
    @endif
    @if(session('error'))
        <x-ui.alert variant="error" message="{{ session('error') }}" />
    @endif

    @php($canManage = auth()->user()->hasAnyRole(['super_admin', 'it_admin']))
    @if($canManage)
        <!-- Bulk Delete Form -->
        <form id="bulkDeleteForm" action="{{ route('kb.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="id in selectedItems" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
        </form>

        <!-- Bulk Action Bar -->
        <div x-show="selectedItems.length > 0"
            x-transition
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-100 bg-brand-50/50 p-3 dark:border-brand-900/30 dark:bg-brand-500/10"
            style="display: none;">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 text-brand-500"></i>
                <span class="text-xs font-semibold text-brand-700 dark:text-brand-400">
                    <span x-text="selectedItems.length"></span> items selected.
                </span>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected articles?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-500 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-600">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete Selected
                </button>
            </div>
        </div>

    @endif
    <div class="asset-surface">
        <x-assets.list-toolbar placeholder="Search articles"
            :filter-keys="['category_id']" :selectable="$canManage && $articles->isNotEmpty()">
            @if($canManage)
                <x-slot:actions>
                    <a class="asset-primary" href="{{ route('kb.create') }}"><i data-lucide="plus" aria-hidden="true" class="size-4"></i>New Article</a>
                </x-slot:actions>
            @endif
            <x-slot:summary><span class="ui-meta tabular-nums max-sm:hidden">{{ number_format($articles->total()) }} {{ Str::plural('record', $articles->total()) }}</span></x-slot:summary>
            <label class="asset-field">Category
                <select name="category_id" class="asset-input">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->articles_count }})
                        </option>
                    @endforeach
                </select>
            </label>
        </x-assets.list-toolbar>

        <div class="min-w-0 lg:overflow-x-auto">
            <table class="asset-grid ui-table ui-directory">
                <thead>
                    <tr>
                        @if($canManage)
                            <th class="w-12 text-center" scope="col"><input type="checkbox" :checked="selectAll" @change="toggleAll()" aria-label="Select page" class="asset-select" @disabled($articles->isEmpty())></th>
                        @endif
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Title</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Category</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Author</th>
                        <th class="text-start font-medium text-gray-500 dark:text-gray-400" scope="col">Views</th>
                        <th class="text-end font-medium text-gray-500 dark:text-gray-400" scope="col">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($articles as $article)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition" :aria-selected="selectedItems.includes({{ $article->id }})">
                            @if($canManage)
                                <td class="asset-pick text-center"><input type="checkbox" value="{{ $article->id }}" class="row-checkbox asset-select" :checked="selectedItems.includes({{ $article->id }})" @click="toggleItem({{ $article->id }})" aria-label="Select record {{ $article->id }}"></td>
                            @endif
                            <td class="asset-identity font-medium text-gray-900 dark:text-white/90">
                                <a href="{{ route('kb.show', $article) }}" class="font-semibold text-gray-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-400">
                                    {{ $article->title }}
                                </a>
                            </td>
                            <td data-label="Category">
                                <x-ui.badge color="primary" variant="light" size="sm">
                                    {{ $article->category->name }}
                                </x-ui.badge>
                            </td>
                            <td class="text-gray-600 dark:text-gray-400" data-label="Author">
                                {{ $article->author->name ?? 'Admin' }}
                            </td>
                            <td class="text-gray-600 dark:text-gray-400" data-label="Views">
                                {{ number_format($article->views_count) }}
                            </td>
                            <td class="asset-wide ui-directory-actions text-end">
                                <div class="flex items-center justify-end gap-2 text-gray-500">
                                    <a href="{{ route('kb.show', $article) }}" class="hover:text-brand-600 transition" title="View Article">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :columns="$canManage ? 6 : 5" title="No articles yet"
                            description="Published help articles will appear here." />
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        <x-common.table-pagination :paginator="$articles" />
    </div>
</div>
@endsection
