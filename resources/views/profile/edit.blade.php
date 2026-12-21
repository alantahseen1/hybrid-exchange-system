<x-app-layout :title="__('Profile')">
    <x-card class="max-w-2xl">
        @include('profile.partials.update-profile-information-form')
    </x-card>
    <x-card class="max-w-2xl">
        @include('profile.partials.update-password-form')
    </x-card>
</x-app-layout>
