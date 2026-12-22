<?php

namespace Tests\Feature;

use App\Enums\ActorType;
use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Http\Middleware\SetLocale;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, AssetSeeder::class]);
    }

    public function test_a_person_can_choose_kurdish_and_go_back_to_english(): void
    {
        $this->get('/')->assertSee('<html lang="en" dir="ltr">', false)->assertSee('Client login')->assertSee('کوردی');

        $this->from('/')->post(route('language.update', 'ckb'))
            ->assertRedirect('/')
            ->assertPlainCookie(SetLocale::COOKIE, 'ckb');

        $this->withUnencryptedCookie(SetLocale::COOKIE, 'ckb')->get('/')
            ->assertSee('<html lang="ckb" dir="rtl">', false)
            ->assertSee('چوونەژوورەوەی مشتەری')
            ->assertSee('English')
            ->assertDontSee('Client login');

        $this->withUnencryptedCookie(SetLocale::COOKIE, 'en')->get('/')->assertSee('Client login');
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->post(route('language.update', 'xx'))->assertNotFound();
        $this->withUnencryptedCookie(SetLocale::COOKIE, '../xx')->get('/')->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
    }

    public function test_cached_prices_are_kept_apart_for_each_language(): void
    {
        ExchangeRate::query()->create(['asset_id' => $this->asset('GOLD21K')->id, 'price' => '1000', 'fetched_at' => now()]);

        $this->get('/')->assertSee('Gold 21K')->assertSee('5,000 IQD');
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'ckb')->get('/')
            ->assertSee('زێڕی عەیار 21')->assertSee('5,000 دینار')->assertSee('بۆ یەک مسقاڵ (5 گرام)')
            ->assertDontSee('Gold 21K');
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'en')->get('/')->assertSee('Gold 21K');
    }

    public function test_saved_texts_stay_in_english_and_the_price_message_follows_the_reader(): void
    {
        $staff = User::factory()->create(['role_id' => Role::query()->where('name', 'Office Owner')->firstOrFail()->id]);
        $client = Client::factory()->create();
        $request = TradeRequest::query()->create([
            'client_id' => $client->id,
            'trade_type' => TradeType::Buy,
            'asset_id' => $this->asset('USD')->id,
            'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '100',
            'reference_price' => '1500',
            'client_decision' => ClientDecision::Pending,
            'status' => TradeRequestStatus::New,
        ]);
        $english = 'The bazaar price now is 1,684 IQD per 1 USD. Total for 100 USD: 168,400 IQD.';
        $kurdish = 'ئێستا نرخی بازاڕ بۆ 1 دۆلار بریتییە لە 1,684 دینار. کۆی گشتی بۆ 100 دۆلار دەکاتە 168,400 دینار.';

        $this->actingAs($staff, 'web')->withCredentials()->withUnencryptedCookie(SetLocale::COOKIE, 'ckb');
        $this->post(route('trade-requests.price.store', $request), ['bazaar_price' => '1684'])
            ->assertSessionHas('success', 'نرخی بازاڕ نێردرا.');

        $this->assertSame($english, ChatMessage::query()->sole()->message_text);
        $this->assertSame('Bazaar price 1,684 IQD per 1 USD; total 168,400 IQD.', AuditLog::query()->sole()->details);
        $this->get(route('trade-requests.show', $request))->assertOk()->assertSee($kurdish)->assertDontSee($english);
        $this->getJson(route('trade-requests.messages.poll', $request))->assertJsonPath('messages.0.message_text', $kurdish);
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'en')
            ->getJson(route('trade-requests.messages.poll', $request))->assertJsonPath('messages.0.message_text', $english);
    }

    public function test_a_walk_in_trade_saved_in_kurdish_has_an_english_audit_text(): void
    {
        $staff = User::factory()->create(['role_id' => Role::query()->where('name', 'Employee')->firstOrFail()->id]);
        $this->actingAs($staff, 'web')->withCredentials()->withUnencryptedCookie(SetLocale::COOKIE, 'ckb');

        $confirm = $this->post(route('transactions.walk-in.preview'), [
            'trade_type' => 'sell', 'asset_id' => $this->asset('USD')->id, 'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '100', 'agreed_price' => '1700',
        ])->headers->get('Location');
        $this->get($confirm)->assertOk()->assertSee('170,000 دینار')->assertSee('فرۆشتن');
        $this->post($confirm)->assertRedirect();

        $this->assertSame(
            'Walk-in: sell 100 USD (US Dollar) at 1,700 IQD / USD; total 170,000 IQD.',
            AuditLog::query()->sole()->details,
        );
        $this->get(route('transactions.index'))->assertSee('فرۆشتنی دۆلاری ئەمریکی');
    }

    public function test_form_errors_and_login_errors_are_kurdish(): void
    {
        $client = Client::factory()->create();
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'ckb');

        $this->post(route('client.login'), ['email' => $client->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'ئیمەیڵ یان وشەی نهێنی هەڵەیە.']);

        $this->actingAs($client, 'client')
            ->post(route('client.trade-requests.store'), ['trade_type' => 'gift', 'quantity' => '0'])
            ->assertSessionHasErrors([
                'trade_type' => 'جۆری مامەڵە هەڵبژاردەیەکی دروست نییە.',
                'asset_id' => 'خانەی دراو یان کانزا پێویستە.',
                'quantity' => 'بڕ دەبێت لە 0 زیاتر بێت.',
            ]);
        Auth::guard('client')->logout();
    }

    public function test_every_text_of_the_website_has_a_correct_kurdish_translation(): void
    {
        $translations = json_decode(File::get(lang_path('ckb.json')), true, 512, JSON_THROW_ON_ERROR);
        $texts = [];

        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())] as $file) {
            preg_match_all("/\b__\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*[,)]/", $file->getContents(), $matches);
            $texts = [...$texts, ...$matches[1]];
            preg_match_all('/\b__\(\s*"([^"]*)"\s*[,)]/', $file->getContents(), $matches);
            $texts = [...$texts, ...$matches[1]];
        }

        // Texts that come from the database and the enums.
        $values = [
            ...array_column(TradeRequestStatus::cases(), 'value'),
            ...array_column(ClientDecision::cases(), 'value'),
            ...array_column(TradeType::cases(), 'value'),
            'active', 'inactive',
        ];
        $texts = [
            ...array_diff($texts, ['auth.password']), // In lang/ckb/auth.php.
            ...array_map(static fn (string $value): string => ucwords(str_replace('_', ' ', $value)), $values),
            ...array_map(static fn (AuditAction $action): string => $action->label(), AuditAction::cases()),
            ...array_map(static fn (ActorType $type): string => $type->label(), ActorType::cases()),
            ...Asset::query()->pluck('name'),
            ...Role::query()->pluck('name'),
            'Buy :asset', 'Sell :asset', 'USD', 'IQD', 'g',
        ];

        $this->assertGreaterThan(200, count($texts));
        $this->assertSame([], array_values(array_diff(array_unique($texts), array_keys($translations))), 'Texts without a translation');

        foreach ($translations as $english => $kurdish) {
            $this->assertNotSame('', trim($kurdish), $english);
            $this->assertSame($this->placeholders($english), $this->placeholders($kurdish), $english);
            // Arabic letters that look like the Kurdish ones but are different.
            $this->assertDoesNotMatchRegularExpression('/[يكةىھ]/u', $kurdish, $english);
        }
    }

    /**
     * @return array<int, string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/', $text, $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function asset(string $code): Asset
    {
        return Asset::query()->where('code', $code)->firstOrFail();
    }
}
