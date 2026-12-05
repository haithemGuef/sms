@if (session('status'))
    <p class="mb-4 rounded-xl border border-line border-l-4 border-l-navy bg-paper px-4 py-3 text-sm">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-xl border border-[#e7c7c7] border-l-4 border-l-[#8d2f2f] bg-paper px-4 py-3 text-sm text-[#8d2f2f]">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
