<x-app-layout :title="__('Create client')" :back="route('clients.index')">
    <x-card class="max-w-2xl">
        @include('clients._form', ['client' => null, 'action' => route('clients.store'), 'method' => 'POST'])
    </x-card>
</x-app-layout>
