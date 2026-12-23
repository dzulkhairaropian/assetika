@extends('layouts.app', ['title' => $article ? 'Edit Article' : 'New Article'])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header :heading="$article ? 'Edit Article' : 'New Article'"
            description="Published articles are visible to everyone signed in to the knowledge base."
            :items="[['label' => 'Knowledge Base', 'url' => route('kb.index')]]" />

        @if($categories->isEmpty())
            <section class="asset-surface">
                <x-empty-state title="No active categories" description="An active knowledge base category is needed to publish an article."
                    action-label="Back to Knowledge Base" :action-href="route('kb.index')" />
            </section>
        @else
            <form method="POST" action="{{ $article ? route('kb.update', $article) : route('kb.store') }}" class="asset-form">
                @csrf
                @if($article)
                    @method('PUT')
                @endif
                <section class="asset-panel">
                    <h2 class="asset-heading"><i data-lucide="book-open" aria-hidden="true"></i>Article details</h2>
                    <label class="asset-field">Title
                        <input name="title" class="asset-input" required maxlength="255" value="{{ old('title', $article?->title) }}">
                        @error('title')<span class="text-error-700 dark:text-error-400">{{ $message }}</span>@enderror
                    </label>
                    <label class="asset-field">Category
                        <select name="category_id" required class="asset-input">
                            <option value="">Choose a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $article?->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="text-error-700 dark:text-error-400">{{ $message }}</span>@enderror
                    </label>
                    <label class="asset-field">Solution
                        <textarea class="asset-input min-h-60 resize-y" name="content" required rows="12" placeholder="Describe the problem and the steps to resolve it.">{{ old('content', $article?->content) }}</textarea>
                        @error('content')<span class="text-error-700 dark:text-error-400">{{ $message }}</span>@enderror
                    </label>
                </section>
                <x-common.form-actions :submit="$article ? 'Update Article' : 'Publish Article'" :cancel="$article ? route('kb.show', $article) : route('kb.index')" />
            </form>
        @endif
    </div>
@endsection
