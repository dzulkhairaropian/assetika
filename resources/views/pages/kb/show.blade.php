@extends('layouts.app', ['title' => $article->title])

@section('content')
    <div class="space-y-4">
        <x-assets.page-header :heading="$article->title" :items="[['label' => 'Knowledge Base', 'url' => route('kb.index')]]"
            :description="$article->category->name.' · '.($article->author?->name ?? 'Admin').' · '.$article->created_at->format('d M Y').' · '.number_format($article->views_count).' '.Str::plural('view', $article->views_count)">
            @hasanyrole('super_admin|it_admin')
                <a class="asset-action" href="{{ route('kb.edit', $article) }}"><i data-lucide="pencil" class="size-4" aria-hidden="true"></i>Edit Article</a>
            @endhasanyrole
            <a class="asset-action" href="{{ route('kb.index') }}"><i data-lucide="arrow-left" class="size-4" aria-hidden="true"></i>Back to Knowledge Base</a>
        </x-assets.page-header>

        <div @class(['asset-form' => $relatedArticles->isNotEmpty()])>
            <article class="asset-panel">
                <h2 class="asset-heading"><i data-lucide="file-text" aria-hidden="true"></i>Solution</h2>
                <p class="max-w-prose text-theme-sm leading-6 wrap-anywhere whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $article->content }}</p>
            </article>
            @if($relatedArticles->isNotEmpty())
                <aside class="asset-panel">
                    <h2 class="asset-heading">Related articles</h2>
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($relatedArticles as $related)
                            <li><a class="asset-link block py-3 wrap-anywhere" href="{{ route('kb.show', $related) }}">{{ $related->title }}</a></li>
                        @endforeach
                    </ul>
                </aside>
            @endif
        </div>
    </div>
@endsection
