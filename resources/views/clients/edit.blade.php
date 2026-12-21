<x-app-layout :title="__('Edit client')" :back="route('clients.show', $client)">
    <x-card class="max-w-2xl">
        @include('clients._form', ['action' => route('clients.update', $client), 'method' => 'PUT'])
    </x-card>
</x-app-layout>
