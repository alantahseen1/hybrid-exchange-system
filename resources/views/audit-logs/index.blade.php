@use('App\Enums\ActorType')
@use('App\Enums\AuditAction')
@use('App\Enums\EntityType')
<x-app-layout :title="__('Audit log')">
    <x-alerts />

    <x-card flush>
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-2 items-end gap-3 border-b border-gray-200 p-4 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto_auto_auto]">
            <div class="col-span-2 lg:col-span-1">
                <x-input-label for="search" :value="__('Person')" />
                <x-text-input id="search" name="search" type="search" class="mt-1.5 w-full" :value="request('search')" />
            </div>
            <div>
                <x-input-label for="actor_type" :value="__('Done by')" />
                <select id="actor_type" name="actor_type" class="field mt-1.5 w-full">
                    <option value="">{{ __('All') }}</option>
                    @foreach (ActorType::cases() as $actorType)
                        <option value="{{ $actorType->value }}" @selected(request('actor_type') === $actorType->value)>{{ __($actorType->label()) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="action" :value="__('Action')" />
                <select id="action" name="action" class="field mt-1.5 w-full">
                    <option value="">{{ __('All') }}</option>
                    @foreach (AuditAction::cases() as $action)
                        <option value="{{ $action->value }}" @selected(request('action') === $action->value)>{{ __($action->label()) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <x-input-label for="date_from" :value="__('From')" />
                <x-text-input id="date_from" name="date_from" type="date" class="mt-1.5 w-full" :value="request('date_from')" />
            </div>
            <div class="min-w-0">
                <x-input-label for="date_to" :value="__('To')" />
                <x-text-input id="date_to" name="date_to" type="date" class="mt-1.5 w-full" :value="request('date_to')" />
            </div>
            <x-secondary-button type="submit" class="col-span-2 lg:col-span-1">{{ __('Search') }}</x-secondary-button>
        </form>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Person') }}</th>
                        <th>{{ __('Action') }}</th>
                        <th>{{ __('Record') }}</th>
                        <th>{{ __('Details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditLogs as $auditLog)
                        @php
                            [$recordLabel, $recordUrl] = match ($auditLog->entity_type) {
                                EntityType::TradeRequest => [__('Request #:id', ['id' => $auditLog->entity_id]), route('trade-requests.show', $auditLog->entity_id)],
                                EntityType::Transaction => [__('Transaction #:id', ['id' => $auditLog->entity_id]), route('transactions.show', $auditLog->entity_id)],
                                EntityType::Client => [__('Client #:id', ['id' => $auditLog->entity_id]), route('clients.show', $auditLog->entity_id)],
                                // A balance has no page of its own. It is shown on the page of its client.
                                EntityType::ClientBalance => $auditLog->entity
                                    ? [__('Balance of client #:id', ['id' => $auditLog->entity->client_id]), route('clients.show', $auditLog->entity->client_id)]
                                    : [__('Balance #:id', ['id' => $auditLog->entity_id]), null],
                            };
                        @endphp
                        <tr>
                            <td data-label="{{ __('Date') }}" class="num whitespace-nowrap"><x-date-time :value="$auditLog->created_at" format="Y-m-d H:i:s" /></td>
                            <td data-label="{{ __('Person') }}">
                                <span>
                                    <span class="font-medium">{{ $auditLog->actor?->full_name ?? '#'.$auditLog->actor_id }}</span>
                                    <span class="block text-xs text-gray-500">{{ __($auditLog->actor_type->label()) }}</span>
                                </span>
                            </td>
                            <td data-label="{{ __('Action') }}">{{ __($auditLog->action->label()) }}</td>
                            <td data-label="{{ __('Record') }}" class="whitespace-nowrap">
                                @if ($recordUrl)
                                    <a href="{{ $recordUrl }}" class="link row-link">{{ $recordLabel }}</a>
                                @else
                                    {{ $recordLabel }}
                                @endif
                            </td>
                            <td data-label="{{ __('Details') }}"><span dir="auto" class="min-w-0 break-words">{{ $auditLog->details ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="is-empty py-10 text-center text-gray-500">{{ __('No audit log entries found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $auditLogs->links() }}
    </x-card>
</x-app-layout>
