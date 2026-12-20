<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Create staff account') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                @include('staff._form', ['staff' => null, 'action' => route('staff.store'), 'method' => 'POST'])
            </div>
        </div>
    </div>
</x-app-layout>
