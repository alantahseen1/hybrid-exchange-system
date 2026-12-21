@if (session('success'))
    <div role="status" class="flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm font-medium text-brand-800">
        <x-icon name="check" />
        <p>{{ session('success') }}</p>
    </div>
@endif
@if ($errors->any())
    <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800">
        <x-icon name="alert" />
        <div class="space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    </div>
@endif
