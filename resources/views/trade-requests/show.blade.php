<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Trade request #:number', ['number' => $tradeRequest->id]) }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Request information') }}</h3>
                    @include('trade-requests._status', ['status' => $tradeRequest->status])
                </div>

                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Client') }}</dt>
                        <dd><a href="{{ route('clients.show', $tradeRequest->client) }}" class="text-indigo-600 hover:text-indigo-900">{{ $tradeRequest->client->full_name }}</a></dd>
                    </div>
                    <div><dt class="text-sm text-gray-500">{{ __('Trade type') }}</dt><dd>{{ ucwords($tradeRequest->trade_type->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Asset') }}</dt><dd>{{ $tradeRequest->asset->name }} ({{ $tradeRequest->asset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Quantity') }}</dt><dd>{{ $tradeRequest->quantity }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Counter asset') }}</dt><dd>{{ $tradeRequest->counterAsset->name }} ({{ $tradeRequest->counterAsset->code }})</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Reference price') }}</dt><dd>{{ $tradeRequest->reference_price }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Client decision') }}</dt><dd>{{ ucwords($tradeRequest->client_decision->value) }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Bazaar price') }}</dt><dd>{{ $tradeRequest->bazaar_price ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Price entered by') }}</dt><dd>{{ $tradeRequest->priceEnteredBy?->full_name ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Price sent at') }}</dt><dd>{{ $tradeRequest->price_sent_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Decision at') }}</dt><dd>{{ $tradeRequest->decision_at?->format('Y-m-d H:i') ?? __('Not set') }}</dd></div>
                    <div><dt class="text-sm text-gray-500">{{ __('Created at') }}</dt><dd>{{ $tradeRequest->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>

                @if (in_array($tradeRequest->status->value, ['new', 'price_sent', 'accepted'], true))
                    <form method="POST" action="{{ route('trade-requests.cancel', $tradeRequest) }}" class="mt-6" onsubmit="return confirm('{{ __('Cancel this trade request?') }}')">
                        @csrf
                        <x-danger-button>{{ __('Cancel request') }}</x-danger-button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
