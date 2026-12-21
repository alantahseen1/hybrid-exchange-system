<x-app-layout :title="__('Edit staff account')" :back="route('staff.index')">
    <x-card class="max-w-2xl">
        @include('staff._form', ['action' => route('staff.update', $staff), 'method' => 'PUT'])
    </x-card>
</x-app-layout>
