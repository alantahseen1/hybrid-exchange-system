<?php

namespace Database\Seeders;

use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\PriceType;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OfficeDollarPrices;
use App\Services\ReferencePriceResolver;
use App\Services\TradeRequestChatService;
use App\Services\TransactionRecorder;
use App\Support\AmountFormatter;
use App\Support\StoredText;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Two weeks of invented work of an office, for a presentation. All people and prices are examples.
 * Trades are completed by the real services, so every balance, total, and audit record fits together.
 */
class DemoSeeder extends Seeder
{
    /** @var Collection<string, Asset> */
    private Collection $assets;

    private User $owner;

    private User $employee;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly OfficeDollarPrices $officePrices,
        private readonly ReferencePriceResolver $referencePrices,
        private readonly TransactionRecorder $transactions,
        private readonly TradeRequestChatService $chat,
    ) {}

    public function run(): void
    {
        if (preg_match('/_(demo|test)$/', (string) DB::connection()->getDatabaseName()) !== 1) {
            throw new RuntimeException('Demo data can only be saved in a demo or test database.');
        }

        $this->call([RoleSeeder::class, AssetSeeder::class]);
        $this->assets = Asset::query()->get()->keyBy('code');
        $this->owner = $this->staff('Office Owner', 'Hemin Rashid', 'owner@example.com');
        $this->employee = $this->staff('Employee', 'Shilan Omer', 'employee@example.com');

        try {
            $this->fourteenDays();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function fourteenDays(): void
    {
        $this->at(14, '09:00');
        $this->prices('1.000');
        $this->officePrices->save('1670', '1680');

        $karwan = $this->client('Karwan Ahmed', 'client@example.com', '0750 000 0001', 'Koya');
        $this->balance($karwan, 'IQD', '150000000');
        $this->balance($karwan, 'USD', '5000', 'Cash brought to the office');
        $dilan = $this->client('Dilan Hassan', 'dilan@example.com', '0750 000 0002', 'Erbil');
        $this->balance($dilan, 'USD', '20000');
        $this->balance($dilan, 'GOLD21K', '100');
        $rebaz = $this->client('Rebaz Ali', 'rebaz@example.com', '0770 000 0003', 'Sulaymaniyah');
        $this->balance($rebaz, 'IQD', '80000000');
        $shno = $this->client('Shno Karim', 'shno@example.com', '0751 000 0004', 'Duhok');
        $this->balance($shno, 'SILVER999', '2000');
        $this->balance($shno, 'IQD', '10000000');

        $this->at(13, '10:15');
        $this->completed($karwan, 'buy', 'USD', '1000', '1680');
        $this->at(12, '11:30');
        $this->walkIn('sell', 'USD', '500', '1670');
        $this->completed($dilan, 'sell', 'USD', '3000', '1672');
        $this->at(11, '13:05');
        $this->rejected($rebaz, 'buy', 'GOLD21K', '50', '172000');

        $this->at(9, '09:40');
        $this->prices('1.006');
        $this->officePrices->save('1675', '1685');
        $this->completed($rebaz, 'buy', 'GOLD21K', '50', '170600');
        $this->walkIn('buy', 'GOLD18K', '10', '147000');
        $this->at(8, '15:20');
        $this->completed($shno, 'sell', 'SILVER999', '500', '2150');
        $this->at(6, '10:50');
        $this->completed($karwan, 'buy', 'GOLD18K', '100', '147200');
        $this->cancelled($dilan, 'sell', 'GOLD21K', '25');
        $this->at(5, '12:10');
        $this->walkIn('buy', 'USD', '1200', '1685');

        $this->at(3, '09:20');
        $this->prices('1.012');
        $this->officePrices->save('1680', '1690');
        $this->completed($dilan, 'sell', 'GOLD21K', '50', '171000');
        $this->at(2, '14:45');
        $this->completed($rebaz, 'buy', 'USD', '2500', '1690');
        $this->walkIn('sell', 'GOLD21K', '15', '169800');
        $this->at(1, '11:00');
        $this->completed($karwan, 'sell', 'USD', '800', '1680');

        // Open work, so that every step of the workflow can be shown.
        $this->minutesAgo(95);
        $this->prices('1.015');
        $this->minutesAgo(80);
        $accepted = $this->request($rebaz, 'buy', 'GOLD18K', '20');
        $this->minutesAgo(70);
        $this->sendPrice($accepted, '148000');
        $this->minutesAgo(55);
        $this->answer($accepted, ClientDecision::Accepted);
        $this->minutesAgo(45);
        $priced = $this->request($karwan, 'buy', 'GOLD21K', '50');
        $this->chat->send($priced, $karwan, 'سڵاو، نرخی ئەمڕۆ چەندە؟');
        $this->minutesAgo(40);
        $this->chat->send($priced, $this->employee, 'سڵاو، ئێستا لە بازاڕ دەپرسم.');
        $this->minutesAgo(30);
        $this->sendPrice($priced, '173000');
        $this->minutesAgo(15);
        $this->request($dilan, 'sell', 'USD', '2000');
        $this->minutesAgo(5);
        $this->chat->send($this->request($shno, 'buy', 'USD', '1500'), $shno, 'Can I come to the office today?');
    }

    private function at(int $daysAgo, string $time): void
    {
        Carbon::setTestNow();
        Carbon::setTestNow(Carbon::parse(now(config('app.local_timezone'))->subDays($daysAgo)->toDateString().' '.$time, config('app.local_timezone'))->utc());
    }

    private function minutesAgo(int $minutes): void
    {
        Carbon::setTestNow();
        Carbon::setTestNow(now()->subMinutes($minutes));
    }

    private function staff(string $role, string $name, string $email): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('name', $role)->sole()->id,
            'full_name' => $name,
            'email' => $email,
            'password' => 'password',
            'status' => 'active',
        ]);
    }

    private function client(string $name, string $email, string $phone, string $address): Client
    {
        $client = Client::query()->create([
            'full_name' => $name,
            'phone' => $phone,
            'email' => $email,
            'password' => 'password',
            'address' => $address,
            'status' => 'active',
            'created_by' => $this->employee->id,
        ]);
        $this->auditLogger->log($this->employee, AuditAction::ClientCreated, $client, 'Client '.$name.' created.');

        return $client;
    }

    private function balance(Client $client, string $code, string $amount, ?string $note = null): void
    {
        $asset = $this->assets[$code];
        $balance = ClientBalance::query()->create(['client_id' => $client->id, 'asset_id' => $asset->id, 'amount' => $amount]);
        $shown = $asset->isGold() ? StoredText::make(fn (): string => AmountFormatter::amount($amount, $asset)) : $amount;
        $this->auditLogger->log($this->employee, AuditAction::BalanceAdded, $balance, 'Added '.$shown.' '.$code.' to '.$client->full_name.($note === null ? '' : '. Note: '.$note).'.');
    }

    /** Example prices of the internet, in dinars, for one dollar or one gram. */
    private function prices(string $factor): void
    {
        $prices = ['GOLD24K' => '174784.3402', 'GOLD21K' => '152936.2977', 'GOLD18K' => '131088.2552', 'SILVER999' => '1997.2198', 'SILVER925' => '1849.2776'];

        foreach (['USD' => '1513.2513', ...array_map(fn (string $price): string => bcmul($price, $factor, 4), $prices)] as $code => $price) {
            ExchangeRate::query()->create([
                'asset_id' => $this->assets[$code]->id,
                'price_type' => PriceType::Reference,
                'price' => $price,
                'fetched_at' => now(),
            ]);
        }
    }

    private function request(Client $client, string $type, string $code, string $quantity): TradeRequest
    {
        $asset = $this->assets[$code];
        $dinar = $this->assets['IQD'];
        $request = TradeRequest::query()->create([
            'client_id' => $client->id,
            'trade_type' => $type,
            'asset_id' => $asset->id,
            'counter_asset_id' => $dinar->id,
            'quantity' => $quantity,
            'reference_price' => $this->referencePrices->resolve($asset, $dinar, TradeType::from($type)),
            'client_decision' => ClientDecision::Pending,
            'status' => TradeRequestStatus::New,
        ]);
        $shown = $asset->isGold() ? StoredText::make(fn (): string => AmountFormatter::amount($quantity, $asset)) : $quantity;
        $this->auditLogger->log($client, AuditAction::RequestSent, $request, $type.' '.$shown.' '.$asset->name.($type === 'buy' ? ', pay in ' : ', receive in ').'IQD.');

        return $request;
    }

    /** The price is for one dollar or one gram, as it is saved. */
    private function sendPrice(TradeRequest $request, string $price): void
    {
        $request->update([
            'bazaar_price' => $price,
            'price_entered_by' => $this->employee->id,
            'price_sent_at' => now(),
            'status' => TradeRequestStatus::PriceSent,
        ]);
        $asset = $request->asset;
        $dinar = $request->counterAsset;
        $total = $this->transactions->total($request->quantity, $price);

        $message = new ChatMessage([
            'trade_request_id' => $request->id,
            'message_text' => StoredText::make(fn (): string => ChatMessage::priceText($price, $total, $request->quantity, $asset, $dinar)),
            'is_price_message' => true,
            'sent_at' => now(),
        ]);
        $message->sender()->associate($this->employee);
        $message->save();

        $this->auditLogger->log($this->employee, AuditAction::PriceSent, $request, StoredText::make(
            fn (): string => 'Bazaar price '.AmountFormatter::amount(AmountFormatter::shownPrice($price, $asset), $dinar)
                .' per 1 '.AmountFormatter::priceUnitInWords($asset).'; total '.AmountFormatter::amount($total, $dinar).'.',
        ));
    }

    private function answer(TradeRequest $request, ClientDecision $decision): void
    {
        $isAccepted = $decision === ClientDecision::Accepted;
        $request->update([
            'client_decision' => $decision,
            'decision_at' => now(),
            'status' => $isAccepted ? TradeRequestStatus::Accepted : TradeRequestStatus::Rejected,
        ]);
        $this->auditLogger->log(
            $request->client,
            $isAccepted ? AuditAction::Accepted : AuditAction::Rejected,
            $request,
            'Client '.$decision->value.' the bazaar price.',
        );
    }

    private function completed(Client $client, string $type, string $code, string $quantity, string $price): void
    {
        $request = $this->request($client, $type, $code, $quantity);
        $this->later(10);
        $this->sendPrice($request, $price);
        $this->later(8);
        $this->answer($request, ClientDecision::Accepted);
        $this->later(12);
        $this->transactions->complete($request, $this->employee);
        $this->later(20);
    }

    private function rejected(Client $client, string $type, string $code, string $quantity, string $price): void
    {
        $request = $this->request($client, $type, $code, $quantity);
        $this->later(10);
        $this->sendPrice($request, $price);
        $this->later(8);
        $this->answer($request, ClientDecision::Rejected);
        $this->later(20);
    }

    private function cancelled(Client $client, string $type, string $code, string $quantity): void
    {
        $request = $this->request($client, $type, $code, $quantity);
        $this->later(5);
        $request->update(['status' => TradeRequestStatus::Cancelled]);
        $this->auditLogger->log($client, AuditAction::Cancelled, $request, 'Cancelled by client.');
        $this->later(20);
    }

    private function walkIn(string $type, string $code, string $quantity, string $price): void
    {
        $this->transactions->recordWalkIn([
            'trade_type' => $type,
            'asset_id' => $this->assets[$code]->id,
            'counter_asset_id' => $this->assets['IQD']->id,
            'quantity' => $quantity,
            'agreed_price' => $price,
        ], $this->owner);
        $this->later(20);
    }

    private function later(int $minutes): void
    {
        Carbon::setTestNow(now()->addMinutes($minutes));
    }
}
