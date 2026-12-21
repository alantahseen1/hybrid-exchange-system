<x-app-layout :title="__('Create staff account')" :back="route('staff.index')">
    <x-card class="max-w-2xl">
        @include('staff._form', ['staff' => null, 'action' => route('staff.store'), 'method' => 'POST'])
    </x-card>
</x-app-layout>
