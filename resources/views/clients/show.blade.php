<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $client->full_name }}</h2>
            <a href="{{ route('clients.edit', $client) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Edit client') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Client information') }}</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-gray-500">{{ __('Full name') }}</dt><dd>{{ $client->full_name }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Phone') }}</dt><dd>{{ $client->phone }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Email') }}</dt><dd>{{ $client->email }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Status') }}</dt><dd>{{ $client->status->value }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-sm text-gray-500">{{ __('Address') }}</dt><dd>{{ $client->address ?: __('Not provided') }}</dd></div>
                </dl>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Current balances') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Asset') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($client->balances as $balance)
                                <tr>
                                    <td class="px-6 py-4">{{ $balance->asset->name }} ({{ $balance->asset->code }})</td>
                                    <td class="px-6 py-4 text-right">{{ $balance->amount }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-6 py-6 text-center text-gray-500">{{ __('No balances recorded.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Add balance') }}</h3>
                @if ($client->status->value === 'active')
                    <form method="POST" action="{{ route('clients.balances.store', $client) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <x-input-label for="asset_id" :value="__('Asset')" />
                            <select id="asset_id" name="asset_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                                <option value="">{{ __('Choose an asset') }}</option>
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->name }} ({{ $asset->code }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="amount" :value="__('Amount')" />
                            <x-text-input id="amount" name="amount" type="number" min="0.0001" step="0.0001" class="mt-1 block w-full" :value="old('amount')" required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="note" :value="__('Note (optional)')" />
                            <textarea id="note" name="note" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('note') }}</textarea>
                            <x-input-error :messages="$errors->get('note')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2"><x-primary-button>{{ __('Add to balance') }}</x-primary-button></div>
                    </form>
                @else
                    <p class="mt-2 text-sm text-gray-600">{{ __('Balance entries are unavailable for inactive clients.') }}</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
