@if (session('status'))
    <div class="mb-4 rounded-xl border border-green-800 bg-green-950 px-4 py-3 text-sm text-green-200">{{ session('status') }}</div>
@endif
