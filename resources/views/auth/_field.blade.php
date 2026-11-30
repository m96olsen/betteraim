<label class="block">
    <span class="mb-1 block text-sm text-neutral-300">{{ $label }}</span>
    <input
        name="{{ $name }}"
        type="{{ $type ?? 'text' }}"
        value="{{ ($type ?? 'text') === 'password' ? '' : old($name) }}"
        @if(!empty($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
        @if(!empty($required)) required @endif
        class="w-full rounded-xl border bg-neutral-900 px-3 py-3 text-base outline-none focus:border-yellow-400 {{ $errors->has($name) ? 'border-red-500' : 'border-neutral-700' }}"
    >
    @error($name)
        <span class="mt-1 block text-sm text-red-400">{{ $message }}</span>
    @enderror
</label>
