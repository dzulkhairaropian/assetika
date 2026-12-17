@extends('layouts.app', ['title' => 'Asset Management'])

@section('content')
    <div class="space-y-4" x-data="{
        selectedAssets: [],
        plannerUrl: '',
        plannerTag: '',
        selectAll: false,
        bulkStatusModalOpen: false,
        loanFormModalOpen: false,
        loanBorrower: '',
        loanDepartment: '',
        loanDate: '{{ date('Y-m-d') }}',
        loanReturnDate: '',
        loanPurpose: '',
        toggleAll() {
            this.selectAll = !this.selectAll;
            if (this.selectAll) {
                this.selectedAssets = Array.from(document.querySelectorAll('.asset-checkbox')).map(el => JSON.parse(el.dataset.asset));
            } else {
                this.selectedAssets = [];
            }
        },
        toggleAsset(asset) {
            const index = this.selectedAssets.findIndex(a => a.id === asset.id);
            if (index > -1) {
                this.selectedAssets.splice(index, 1);
            } else {
                this.selectedAssets.push(asset);
            }
            this.selectAll = this.selectedAssets.length === document.querySelectorAll('.asset-checkbox').length;
        },
        submitBulkLabels() {
            if (!this.selectedAssets || !this.selectedAssets.length) return;
            const copies = document.getElementById('labelCopies') ? document.getElementById('labelCopies').value : 1;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("labels.generate", [], false) }}';
            form.target = '_blank';

            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            form.appendChild(csrf);

            this.selectedAssets.forEach(a => {
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'ids[]';
                inputId.value = a.id;
                form.appendChild(inputId);
            });

            const inputCopies = document.createElement('input');
            inputCopies.type = 'hidden';
            inputCopies.name = 'copies';
            inputCopies.value = copies;
            form.appendChild(inputCopies);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        exportSelectedAssets(assets = this.selectedAssets) {
            const selected = assets && assets.length ? assets : this.selectedAssets;
            if (!selected || !selected.length) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("assets.export") }}';

            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = '{{ csrf_token() }}';
            form.appendChild(csrf);

            selected.forEach(asset => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = asset.id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    }">
        <x-assets.page-header heading="Asset Management"
            description="Find IT equipment, review its lifecycle and manage assignments." :navigation="true" />
        @if($canManagePlanner)
            <dialog x-ref="plannerDialog" aria-labelledby="planner-title" @close="$refs.plannerForm.reset()"
                class="fixed inset-0 m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl bg-white p-5 text-gray-900 shadow-xl backdrop:bg-gray-950/50 dark:bg-gray-900 dark:text-white">
                <form x-ref="plannerForm" method="POST" :action="plannerUrl" class="space-y-4">
                    @csrf
                    <div>
                        <h2 id="planner-title" class="text-base font-semibold">Add to Replacement Planner</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Submit <strong x-text="plannerTag"></strong> for early review. Its status and replacement date will stay the same.
                        </p>
                    </div>
                    <div>
                        <label for="planner-reason" class="text-sm font-medium">Reason (optional)</label>
                        <textarea id="planner-reason" name="replacement_request_reason" rows="3" maxlength="500" autofocus
                            placeholder="e.g. The laptop keeps restarting after repairs."
                            class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="$refs.plannerDialog.close()" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">Cancel</button>
                        <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Submit Request</button>
                    </div>
                </form>
            </dialog>
        @endif

        <!-- Bulk Action Form -->
        <form id="bulkDeleteForm" action="{{ route('assets.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <template x-for="asset in selectedAssets" :key="asset.id">
                <input type="hidden" name="ids[]" :value="asset.id">
            </template>
        </form>

        <!-- Bulk Action Bar -->
        <div x-show="selectedAssets.length > 0"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="sticky top-20 z-30 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-brand-200 bg-brand-50/95 p-3 shadow-sm backdrop-blur-sm dark:border-brand-900/50 dark:bg-brand-950/40"
            style="display: none;">
            <div class="flex items-center gap-2.5">
                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-100 text-brand-700 dark:bg-brand-900/50 dark:text-brand-300">
                    <i data-lucide="check-square" class="w-4 h-4"></i>
                </div>
                <span class="text-xs font-semibold text-brand-900 dark:text-brand-200">
                    <span class="font-bold text-brand-700 dark:text-brand-400" x-text="selectedAssets.length"></span> assets selected
                </span>
                <button type="button" @click="selectedAssets = []; selectAll = false" class="text-[11px] font-medium text-brand-600 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300 hover:underline">
                    Deselect All
                </button>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-2 py-1 dark:border-brand-900/50 dark:bg-gray-900">
                    <label for="labelCopies" class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Copies:</label>
                    <input type="number" id="labelCopies" min="1" max="10" value="1"
                        class="w-10 rounded border-0 bg-transparent p-0 text-center text-xs font-bold text-gray-800 focus:outline-none focus:ring-0 dark:text-white">
                </div>
                <button type="button" @click="
                    const form = document.createElement('form');
                    form.method = 'GET';
                    form.action = '{{ route('assets.bulk-checkout') }}';
                    selectedAssets.forEach(a => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = a.id;
                        form.appendChild(input);
                    });
                    document.body.appendChild(form);
                    form.submit();
                " class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 active:scale-[0.98]">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    Bulk Checkout
                </button>
                <button type="button" @click="bulkStatusModalOpen = true; $nextTick(() => { if (window.createIcons && window.lucideIcons) { window.createIcons({ icons: window.lucideIcons }); } })"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-gray-800 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 active:scale-[0.98]">
                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                    Change Status
                </button>
                <button type="button" @click="submitBulkLabels()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-600 active:scale-[0.98]">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    Print Labels
                </button>
                <button type="button" @click="loanFormModalOpen = true; $nextTick(() => { if (window.createIcons && window.lucideIcons) { window.createIcons({ icons: window.lucideIcons }); } })"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 dark:border-indigo-800 dark:bg-gray-900 dark:text-indigo-300 dark:hover:bg-gray-800 active:scale-[0.98]">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    Loan Form
                </button>
                <button type="button" @click="exportSelectedAssets(selectedAssets)"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 shadow-sm transition hover:bg-brand-50 dark:border-brand-800 dark:bg-gray-900 dark:text-brand-300 dark:hover:bg-gray-800 active:scale-[0.98]">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    Export
                </button>
                <button type="button" @click="if (confirm('Are you sure you want to delete the selected assets?')) { document.getElementById('bulkDeleteForm').submit(); }"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 active:scale-[0.98]">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    Delete
                </button>
            </div>
        </div>

        <!-- Bulk Change Status Modal -->
        <div x-show="bulkStatusModalOpen" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 backdrop-blur-sm p-4" style="display: none;">
            <div @click.away="bulkStatusModalOpen = false" class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10">
                            <i data-lucide="edit-3" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Bulk Change Status & Location</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Update <strong x-text="selectedAssets.length"></strong> selected assets</p>
                        </div>
                    </div>
                    <button type="button" @click="bulkStatusModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form action="{{ route('assets.bulk-edit') }}" method="POST" class="mt-4 space-y-4 text-left">
                    @csrf
                    <template x-for="asset in selectedAssets" :key="asset.id">
                        <input type="hidden" name="ids[]" :value="asset.id">
                    </template>

                    <div>
                        <x-form.searchable-select name="status_id" label="New Status (Optional)" :options="$statuses->map(fn($s) => ['id' => $s->id, 'text' => $s->name])->toArray()" placeholder="Keep Current Status" />
                    </div>

                    <div>
                        <x-form.searchable-select name="department_id" label="New Department (Optional)" :options="$departments->map(fn($d) => ['id' => $d->id, 'text' => $d->name])->toArray()" placeholder="Keep Current Department" />
                    </div>

                    <div>
                        <x-form.searchable-select name="location_id" label="New Location (Optional)" :options="$locations->map(fn($l) => ['id' => $l->id, 'text' => $l->name])->toArray()" placeholder="Keep Current Location" />
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button type="button" @click="bulkStatusModalOpen = false" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 transition">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Cancel</span>
                        </button>
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-sm transition">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>Apply Update</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Download Equipment Loan Form Modal -->
        <div x-show="loanFormModalOpen" x-cloak
            class="fixed inset-0 z-[999999] flex items-center justify-center overflow-y-auto bg-gray-900/50 backdrop-blur-sm p-4" style="display: none;">
            <div @click.away="loanFormModalOpen = false" class="my-auto max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            <i data-lucide="file-text" class="h-5 w-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Download Equipment Loan Form</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                <span x-show="selectedAssets.length > 0">Pre-filled with <strong x-text="selectedAssets.length"></strong> selected item(s), or leave fields blank for manual form.</span>
                                <span x-show="selectedAssets.length === 0">Generate a printable PDF loan form (leave fields blank for manual write-in).</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="loanFormModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <form action="{{ route('assets.loan-form.download') }}" method="GET" class="mt-4 space-y-3.5 text-left" @submit="loanFormModalOpen = false">
                    <template x-for="asset in selectedAssets" :key="asset.id">
                        <input type="hidden" name="asset_ids[]" :value="asset.id">
                    </template>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Borrower Name (Optional)</label>
                            <input type="text" name="borrower_name" x-model="loanBorrower" placeholder="Leave blank for manual fill"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Department (Optional)</label>
                            <input type="text" name="department" x-model="loanDepartment" placeholder="e.g. Sales / Finance"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Loan Date (Optional)</label>
                            <input type="date" name="loan_date" x-model="loanDate"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Expected Return Date (Optional)</label>
                            <input type="date" name="return_date" x-model="loanReturnDate"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Purpose / Location of Use (Optional)</label>
                        <input type="text" name="purpose" x-model="loanPurpose" placeholder="e.g. Client demo / Temporary replacement unit"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-none dark:border-gray-800 dark:bg-gray-950 dark:text-white" />
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <a href="{{ route('assets.loan-form.download') }}" @click="loanFormModalOpen = false"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 transition">
                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                            <span>Download Blank Form</span>
                        </a>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="loanFormModalOpen = false" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-300 transition">
                                <span>Cancel</span>
                            </button>
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-sm transition">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Download PDF</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="asset-surface">
            @php
                $tabs = [
                    ['key' => null,       'label' => 'All Assets',      'count' => $inventorySummary['total'],      'badge' => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300'],
                    ['key' => 'today',    'label' => 'Added Today',     'count' => $inventorySummary['today'],      'badge' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400'],
                    ['key' => 'draft',    'label' => 'Draft',           'count' => $inventorySummary['draft'],      'badge' => 'bg-slate-100 text-slate-600 dark:bg-slate-500/15 dark:text-slate-400'],
                    ['key' => 'placed',   'label' => 'At Customer', 'count' => $inventorySummary['placed'], 'badge' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'],
                    ['key' => 'ready',    'label' => 'Ready to Deploy', 'count' => $inventorySummary['ready'],      'badge' => 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'],
                    ['key' => 'deployed', 'label' => 'Deployed',        'count' => $inventorySummary['deployed'],   'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
                    ['key' => 'service',  'label' => 'Service & Repair','count' => $inventorySummary['in_service'], 'badge' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-500'],
                    ['key' => 'broken',   'label' => 'Broken',          'count' => $inventorySummary['broken'],     'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'],
                    ['key' => 'retired',  'label' => 'Retired',         'count' => $inventorySummary['retired'],    'badge' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400'],
                    ['key' => 'sold',     'label' => 'Sold / For Sale', 'count' => $inventorySummary['sold'],       'badge' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'],
                    ['key' => 'aged',     'label' => 'Aged (≥4y)',      'count' => $inventorySummary['aged'],       'badge' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'],
                ];
            @endphp
            <x-assets.list-toolbar :tabs="$tabs" :current="request('tab')"
                placeholder="Search assets…"
                :filter-keys="['company_id', 'status_id', 'category_id', 'product_id', 'department_id', 'location_id', 'year', 'aging', 'created_from', 'created_to']"
                :selectable="true"
                :sorts="['asset_tag' => 'Asset tag', 'serial_number' => 'Serial', 'status' => 'Status', 'notes' => 'Notes', 'holder' => 'Holder', 'age' => 'Age', 'warranty_expiry_date' => 'Warranty']">
                <x-slot:actions>
                    <button type="button" @click="loanFormModalOpen = true; $nextTick(() => { if (window.createIcons && window.lucideIcons) { window.createIcons({ icons: window.lucideIcons }); } })"
                        class="asset-action">
                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-brand-500"></i>
                        <span>Loan Form</span>
                    </button>
                    <a href="{{ route('assets.export', request()->query()) }}" class="asset-action">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-gray-500"></i>
                        <span>Export <span class="hidden sm:inline">Excel</span></span>
                    </a>
                    <a href="{{ route('assets.create') }}" class="asset-primary">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        Add Asset
                    </a>
                </x-slot:actions>
                <div class="min-w-0">
                    <x-form.searchable-select name="company_id" label="Company" :options="isset($companies) ? $companies->map(fn($cmp) => ['id' => $cmp->id, 'text' => $cmp->name])->toArray() : []" :selected="request('company_id')" placeholder="All Companies" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="status_id" label="Status" :options="$statuses->map(fn($s) => ['id' => $s->id, 'text' => $s->name])->toArray()" :selected="request('status_id')" placeholder="All Statuses" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="category_id" label="Category" :options="$categories->map(fn($c) => ['id' => $c->id, 'text' => $c->name])->toArray()" :selected="request('category_id')" placeholder="All Categories" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="product_id" label="Product Model" :options="$products->map(fn($p) => ['id' => $p->id, 'text' => $p->name])->toArray()" :selected="request('product_id')" placeholder="All Models" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="department_id" label="Department" :options="$departments->map(fn($d) => ['id' => $d->id, 'text' => $d->name])->toArray()" :selected="request('department_id')" placeholder="All Departments" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="location_id" label="Location" :options="$locations->map(fn($l) => ['id' => $l->id, 'text' => $l->name])->toArray()" :selected="request('location_id')" placeholder="All Locations" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="year" label="Release / Purchase Year" :options="isset($availableYears) ? $availableYears->map(fn($yr) => ['id' => $yr, 'text' => (string)$yr])->toArray() : []" :selected="request('year')" placeholder="All Years" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <x-form.searchable-select name="aging" label="Lifecycle Aging" :options="[
                        ['id' => '0-1', 'text' => 'New (< 1 Year)'],
                        ['id' => '1-2', 'text' => '1 - 2 Years'],
                        ['id' => '2-3', 'text' => '2 - 3 Years'],
                        ['id' => '3-4', 'text' => '3 - 4 Years'],
                        ['id' => '4+',  'text' => 'Aged (≥ 4 Years)']
                    ]" :selected="request('aging')" placeholder="All Ages" :multiple="true" />
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-created_from">Created From (Input Date)</label>
                    <input type="date" name="created_from" id="filter-created_from" value="{{ request('created_from') }}"
                        class="asset-input">
                </div>

                <div class="min-w-0">
                    <label class="asset-field" for="filter-created_to">Created To (Input Date)</label>
                    <input type="date" name="created_to" id="filter-created_to" value="{{ request('created_to') }}"
                        class="asset-input">
                </div>
            </x-assets.list-toolbar>
            <div class="lg:overflow-x-auto">
                <table class="asset-grid">
                    <thead>
                        <tr>
                            <th scope="col" class="w-10">
                                <input type="checkbox" class="asset-select" :checked="selectAll" @change="toggleAll()" aria-label="Select all assets on this page">
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="asset_tag" label="Asset Tag / Device" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="serial_number" label="Hardware & Serial" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="status" label="Status & Lifecycle" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="notes" label="Notes" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="holder" label="Assigned Holder" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="age" label="Age & Acquisition" />
                            </th>
                            <th scope="col">
                                <x-common.sortable-header column="warranty_expiry_date" label="Warranty" />
                            </th>
                            <th scope="col" class="asset-controls">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $asset)
                            @php
                                $statusName = $asset->placementStatus();
                                $statusColor = optional($asset->status)->color ?? 'gray';
                                $isAged = $asset->isDueForReplacement();
                                $ageYears = $asset->age_years;
                                $startDate = $asset->release_date ?? $asset->purchase_date;

                                $statusSlug = strtolower($statusName);

                            @endphp
                            <tr :aria-selected="selectedAssets.some(a => a.id === {{ $asset->id }})" class="transition-colors hover:bg-gray-50/80 dark:hover:bg-white/[0.03]">
                                <td class="asset-pick">
                                    <label class="flex size-10 cursor-pointer items-center justify-center">
                                        <input type="checkbox" class="asset-checkbox asset-select"
                                               :checked="selectedAssets.some(a => a.id === {{ $asset->id }})"
                                               @change="toggleAsset(JSON.parse($el.dataset.asset))"
                                               aria-label="Select {{ $asset->asset_tag }}"
                                               data-asset="{{ json_encode([
                                                   'id' => $asset->id,
                                                   'tag' => $asset->asset_tag,
                                                   'sn' => $asset->serial_number ?? '-',
                                                   'company' => $asset->department?->company?->name ?? '-',
                                                   'url' => rtrim(config('services.url_production'), '/') . '/scan/asset/' . $asset->id,
                                               ]) }}">
                                    </label>
                                </td>
                                <td class="asset-identity lg:whitespace-nowrap">
                                    <div class="flex flex-col">
                                        <a href="{{ route('assets.show', $asset) }}" class="asset-link font-mono tracking-tight">{{ $asset->asset_tag }}</a>
                                        <span class="text-[11px] font-mono text-gray-500 dark:text-gray-400">{{ $asset->device_name ?? 'Unnamed Device' }}</span>
                                    </div>
                                </td>
                                <td data-label="Hardware &amp; serial">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-800 dark:text-gray-200">
                                            {{ trim($asset->product?->brand?->name.' '.($asset->product?->model ?: $asset->product?->name)) ?: '—' }}
                                        </span>
                                        <span class="font-mono text-[11px] tracking-tight text-gray-500 dark:text-gray-400">S/N: {{ $asset->serial_number ?? '-' }}</span>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <div class="flex flex-col gap-1 items-start">
                                        <x-ui.badge :color="$statusColor" variant="light" size="sm" :lucideIcon="optional($asset->status)->icon">
                                            {{ $statusName }}
                                        </x-ui.badge>
                                        @if($isAged)
                                            <x-ui.badge color="warning" variant="light" size="sm" lucideIcon="refresh-cw" title="Lifecycle target reached ({{ $ageYears }}y / Target: {{ $asset->useful_life_years }}y)">
                                                Replace ({{ $ageYears }}y)
                                            </x-ui.badge>
                                        @endif
                                        @if($canManagePlanner && $asset->replacement_requested_at)
                                            <a href="{{ route('assets.replacements', ['tab' => 'manual', 'search' => $asset->asset_tag]) }}" class="text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">
                                                Manual review
                                            </a>
                                        @endif
                                        @if($asset->is_components_stripped)
                                            <x-ui.badge color="warning" variant="light" size="sm" lucideIcon="cpu">
                                                Stripped
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="asset-wide" data-label="Notes">
                                    @if(filled($asset->notes))
                                        <div class="flex items-start gap-1.5 lg:min-w-[135px] lg:max-w-[240px] text-xs leading-relaxed text-gray-700 dark:text-gray-300" title="{{ $asset->notes }}">
                                            <i data-lucide="file-text" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-500 dark:text-amber-400"></i>
                                            <span class="line-clamp-2 break-words">{{ $asset->notes }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 italic">—</span>
                                    @endif
                                </td>
                                <td class="lg:whitespace-nowrap" data-label="Assigned holder">
                                    @if($placement = $asset->activePlacement)
                                        <div class="text-xs">
                                            @if($canManagePlanner)
                                                <strong>{{ $placement->site->customer->name }}</strong>
                                                <div class="text-gray-500 dark:text-gray-400">{{ $placement->site->name }}</div>
                                            @else
                                                Customer site
                                            @endif
                                        </div>
                                    @elseif($asset->isCurrentlyCheckedOut())
                                        @php $holderName = $asset->currentCheckout->checkedOutToUser->name ?? '-'; @endphp
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ strtoupper(substr($holderName, 0, 1)) }}
                                            </span>
                                            <div class="flex flex-col min-w-0">
                                                <div class="flex items-center gap-1">
                                                    <span class="font-medium text-gray-900 dark:text-white lg:max-w-[140px] lg:truncate">{{ $holderName }}</span>
                                                    @if($asset->isOverdue())
                                                        <span class="inline-flex items-center rounded bg-red-100 px-1 py-0.2 text-[9px] font-bold text-red-700 dark:bg-red-950/40 dark:text-red-400">
                                                            Overdue
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="text-[11px] text-gray-500 lg:max-w-[140px] lg:truncate dark:text-gray-400">
                                                    {{ $asset->currentCheckout->checkedOutToUser->department->name ?? '-' }}
                                                </span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-50 text-[11px] text-gray-400 dark:bg-gray-800/40">
                                                —
                                            </span>
                                            <div class="flex flex-col">
                                                <span class="text-xs text-gray-400 italic">Not Assigned</span>
                                                @if($asset->lastCheckout && $asset->lastCheckout->checkedOutToUser)
                                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Prev: {{ $asset->lastCheckout->checkedOutToUser->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td class="lg:whitespace-nowrap" data-label="Age &amp; acquisition">
                                    <div class="flex flex-col">
                                        <span class="font-medium text-gray-900 dark:text-white tabular-nums">
                                            {{ $ageYears !== null ? $ageYears . ' Years' : '—' }}
                                        </span>
                                        <span class="text-[11px] text-gray-400 tabular-nums">
                                            {{ $startDate ? $startDate->format('M Y') : 'Unknown' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="lg:whitespace-nowrap" data-label="Warranty">
                                    @if($asset->warranty_expiry_date)
                                        @if($asset->warranty_expiry_date->isPast())
                                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700 dark:bg-red-500/10 dark:text-red-400">
                                                <i data-lucide="shield-alert" class="w-3 h-3 text-red-600 dark:text-red-400"></i>
                                                Expired
                                            </span>
                                        @elseif(($daysLeft = (int) ceil(now()->diffInDays($asset->warranty_expiry_date, false))) <= 30)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                                                <i data-lucide="shield-off" class="w-3 h-3 text-amber-600 dark:text-amber-400"></i>
                                                {{ max(0, $daysLeft) }}d left
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600 dark:text-emerald-400"></i>
                                                {{ $asset->warranty_expiry_date->format('d/m/Y') }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-gray-400 italic text-[11px]">—</span>
                                    @endif
                                </td>
                                <td class="asset-controls asset-row-menu">
                                    <x-assets.row-actions :tag="$asset->asset_tag">
                                        <a href="{{ route('assets.show', $asset) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="eye" class="w-3.5 h-3.5 text-gray-400"></i>
                                            View Details
                                        </a>

                                        <a href="{{ route('assets.edit', $asset) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Edit
                                        </a>

                                        <a href="{{ route('assets.clone', $asset) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="copy" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Clone
                                        </a>

                                        @if($placeableIds->has($asset->id))
                                            <a href="{{ route('placements.create', ['asset_id' => $asset->id]) }}" class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-500/10">
                                                <i data-lucide="building-2" class="size-3.5"></i> Place at Customer
                                            </a>
                                        @elseif($canManagePlanner && $asset->activePlacement)
                                            <a href="{{ route('placements.show', $asset->activePlacement) }}" class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-500/10">
                                                <i data-lucide="file-signature" class="size-3.5"></i> View Placement
                                            </a>
                                        @endif

                                        @if($canManagePlanner && $asset->isActiveForReplacement())
                                            @if($plannerIds->has($asset->id))
                                                <a href="{{ route('assets.replacements', ['search' => $asset->asset_tag]) }}"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10">
                                                    <i data-lucide="list-checks" class="size-3.5"></i>
                                                    View in Planner
                                                </a>
                                            @else
                                                <button type="button" aria-haspopup="dialog" data-tag="{{ $asset->asset_tag }}" data-url="{{ route('assets.replacements.request', $asset) }}"
                                                    @click="open = false; plannerUrl = $el.dataset.url; plannerTag = $el.dataset.tag; $refs.plannerDialog.showModal()"
                                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10">
                                                    <i data-lucide="list-plus" class="size-3.5"></i>
                                                    Add to Planner
                                                </button>
                                            @endif
                                        @endif

                                        @if($asset->isCurrentlyCheckedOut())
                                            <a href="{{ route('assets.checkin', $asset) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-amber-600 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-500/10 transition-colors">
                                                <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                                                Check-in
                                            </a>
                                        @elseif(!$asset->activePlacement && !in_array($statusSlug, ['broken', 'service', 'in repair', 'service & repair', 'maintenance', 'retired', 'disposed', 'disposal', 'sold']))
                                            <a href="{{ route('assets.checkout', $asset) }}" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/10 transition-colors">
                                                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                                Check-out
                                            </a>
                                        @endif

                                        <a href="{{ route('labels.print-single', $asset) }}" target="_blank" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
                                            <i data-lucide="printer" class="w-3.5 h-3.5 text-gray-400"></i>
                                            Print Label
                                        </a>

                                        <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>

                                        <form action="{{ route('assets.destroy', $asset) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this asset?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 transition-colors">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                Delete Asset
                                            </button>
                                        </form>
                                    </x-assets.row-actions>
                                </td>

                            </tr>
                        @empty
                            <x-empty-state columns="9" title="No assets yet"
                                description="Add your first IT asset or import inventory from a CSV file."
                                action-label="Add Asset" :action-href="auth()->user()->hasAnyRole(['super_admin', 'group_admin', 'it_admin']) ? route('assets.create') : null"
                                secondary-label="Import CSV" :secondary-href="route('import.index')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-common.table-pagination :paginator="$assets" />
        </div>
</div>
@endsection

@push('scripts')

@endpush
