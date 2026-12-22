<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\NotificationFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/** The browser asks for this while a page is open. */
class NotificationController extends Controller
{
    public function __construct(private readonly NotificationFeed $feed) {}

    public function staff(): JsonResponse
    {
        return response()->json($this->feed->forStaff());
    }

    public function client(): JsonResponse
    {
        $client = Auth::guard('client')->user();
        abort_unless($client instanceof Client, 403);

        return response()->json($this->feed->forClient($client));
    }
}
