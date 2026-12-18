<section x-data="{ category: 'all' }" aria-labelledby="distribution-heading" class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="distribution-heading" class="ui-title">Asset Distribution</h2>
        <label class="flex max-w-full items-center gap-2">
            <span class="ui-muted max-sm:sr-only">Category</span>
            <x-ui.input type="select" x-model="category" class="max-w-60 cursor-pointer">
                <option value="all">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </x-ui.input>
        </label>
    </div>
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 xl:gap-5">
        <x-dashboard.breakdown title="Status Breakdown" :series="$chartDataByCategory" ring class="md:max-lg:col-span-2" />
        <x-dashboard.breakdown title="Assets by Department" :series="$deptDataByCategory" :url="route('departments.index')" />
        <x-dashboard.breakdown title="Top Products" :series="$productDataByCategory" :url="route('products.index')" />
    </div>
</section>
