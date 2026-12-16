<form id="reply" action="{{ route('tickets.comment', $ticket) }}" method="POST" enctype="multipart/form-data"
      class="scroll-mt-24 p-4 sm:p-5"
      x-data="{ internal: @js($isStaff && old('is_internal') == '1'), filename: '', sending: false }"
      @submit="sending = true" @pageshow.window="sending = false">
    @csrf
    @if($errors->hasAny(['comment', 'attachment', 'is_internal']))
        <p x-init="$nextTick(() => $el.closest('form').scrollIntoView())" class="mb-2 text-xs text-error-600 dark:text-error-400">Message not sent. Review the errors and reattach any file.</p>
    @endif
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <label for="ticket-reply" class="text-sm font-semibold text-gray-900 dark:text-white" x-text="internal ? 'Note for IT staff only' : 'Your reply'">Your reply</label>
        @if($isStaff)
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="is_internal" value="1" @checked(old('is_internal')) x-model="internal" class="size-4 rounded border-gray-300 accent-brand-500">
                <i data-lucide="lock" class="size-3.5"></i>Internal note
            </label>
        @endif
    </div>
    <div class="rounded-xl border border-gray-200 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/15 dark:border-gray-700"
         :class="internal && 'bg-amber-50 dark:bg-amber-950/20'">
        <textarea id="ticket-reply" name="comment" required rows="4" aria-describedby="reply-errors"
                  :placeholder="internal ? 'Write a private note for IT staff…' : 'Write your reply…'"
                  class="block w-full resize-y rounded-t-xl border-0 bg-transparent p-3 text-sm text-gray-900 outline-none focus:ring-0 dark:text-white">{{ old('comment') }}</textarea>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 p-2.5 dark:border-gray-800">
            <input type="file" x-ref="file" name="attachment" class="hidden" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.zip,.txt"
                   @change="filename = $event.target.files[0]?.name || ''">
            <button type="button" @click="$refs.file.click()" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                <i data-lucide="paperclip" class="size-4"></i>Attach <span class="text-gray-500 dark:text-gray-400">(10 MB)</span>
            </button>
            <button type="submit" :disabled="sending" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-brand-500 px-4 text-xs font-semibold text-on-brand hover:bg-brand-hover disabled:opacity-60">
                <i data-lucide="send" class="size-4"></i><span x-text="sending ? 'Sending…' : (internal ? 'Save note' : 'Reply')">Reply</span>
            </button>
        </div>
    </div>
    <div x-show="filename" x-cloak class="mt-2 flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
        <span class="truncate" x-text="filename"></span>
        <button type="button" class="rounded p-1 hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="Remove attachment" @click="$refs.file.value = ''; filename = ''"><i data-lucide="x" class="size-4"></i></button>
    </div>
    <div id="reply-errors" role="alert" class="text-xs text-error-600 dark:text-error-400">
        @foreach(['comment', 'attachment', 'is_internal'] as $field)
            @error($field)<p class="mt-2">{{ $message }}</p>@enderror
        @endforeach
    </div>
</form>
