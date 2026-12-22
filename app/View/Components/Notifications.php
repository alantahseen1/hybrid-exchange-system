<?php

namespace App\View\Components;

use App\Models\Client;
use App\Models\TradeRequest;
use App\Services\NotificationFeed;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

class Notifications extends Component
{
    /** @var array<string, mixed> */
    public array $feed;

    public string $url;

    /** Each account has its own list of seen notifications in the browser. */
    public string $account;

    /** On the home page the list stays open. On other pages it is a small window for something new. */
    public bool $stays;

    /** The request that is open on this page, so it needs no notification. */
    public ?int $openRequest;

    /** The staff list shows every new request itself. */
    public bool $listsRequests;

    public function __construct(NotificationFeed $notificationFeed, public bool $forClient = false)
    {
        $client = $forClient ? Auth::guard('client')->user() : null;
        $tradeRequest = request()->route('tradeRequest');

        $this->feed = $client instanceof Client ? $notificationFeed->forClient($client) : $notificationFeed->forStaff();
        $this->url = route($forClient ? 'client.notifications' : 'notifications');
        $this->account = $forClient ? 'client-'.$client?->id : 'staff-'.Auth::guard('web')->id();
        $this->stays = request()->routeIs($forClient ? 'client.dashboard' : 'dashboard');
        $this->openRequest = $tradeRequest instanceof TradeRequest ? $tradeRequest->id : null;
        $this->listsRequests = request()->routeIs('trade-requests.index')
            && in_array(request()->query('status'), [null, '', 'new'], true);
    }

    public function render(): View
    {
        return view('components.notifications');
    }
}
