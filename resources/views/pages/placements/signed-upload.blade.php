<form method="POST" enctype="multipart/form-data" class="mt-3 space-y-2" action="{{ $uploadUrl }}">
    @csrf
    <label class="placement-field">Signed copy &middot; PDF, JPG or PNG up to 5 MB
        <input class="placement-input w-full file:mr-2 file:font-semibold file:text-brand-600 dark:file:text-brand-300" type="file" name="signed" accept=".pdf,.jpg,.jpeg,.png" required>
    </label>
    <button class="placement-action">Upload Signed Copy</button>
</form>
