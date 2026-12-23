# Indexes and Price APIs: How They Work in Our System

This report explains two things in our project, with our own code:

- **Part 1:** how a database index works, and how we added indexes in Laravel and in MySQL.
- **Part 2:** how our system gets prices from other websites through an API.
- **Part 3:** small exercises that you can try safely.

All times in this report were measured on our own MySQL test database, on this computer.

---

# Part 1: Indexes

## 1.1 The problem

Look for the word "silver" in a book that has no index at the back. You must read every page. With an index, you find "silver, page 214" and open that page directly.

A database table is the same. Without an index, MySQL reads **every row** to find the ones you want. This is called a **full table scan**. With 50 rows nobody notices. With 150,000 rows every page of the website becomes slow.

An **index** is a second, sorted list that MySQL keeps next to the table. It holds only the chosen columns and the id of each row.

## 1.2 How MySQL finds a row in an index

The index is stored as a **B-tree**. Think of it as signs that send you in the right direction:

```text
                    [ 1 ......... 150,000 ]
                     /         |         \
           [1-50,000]  [50,001-100,000]  [100,001-150,000]
                               |
                      [70,001-75,000]
                               |
                      id 72,345  ->  the row
```

At every level MySQL throws away most of the table. It needs only about 3 or 4 steps, even for a very large table. Because the list is **sorted**, an index helps with three kinds of work:

| Work | Example in our system |
|---|---|
| Find exact values | all requests with `status = 'new'` |
| Find a range | transactions between two dates |
| Give rows already in order | the newest request first |

## 1.3 The kinds of index we have

| Kind | How it is made in Laravel | Example | What it does |
|---|---|---|---|
| Primary key | `$table->id()` | `transactions.id` | Finds one row by its id |
| Unique | `->unique()` | `clients.email` | Finds quickly **and** refuses the same value twice |
| Foreign key | `foreignId()->constrained()` | `transactions.client_id` | Connects two tables. MySQL makes an index for it |
| Normal | `$table->index('created_at')` | `transactions.created_at` | Only speed |
| Combined | `$table->index(['status', 'created_at'])` | `trade_requests` | Speed for two columns together |

The unique index on `client_balances (client_id, asset_id)` is also a safety rule. It makes it impossible for one client to have two dollar balances, even if there is a mistake in the PHP code.

## 1.4 How we chose our indexes

We did not put an index on every column. We looked at the questions that our pages ask the database, and at the tables that grow every day.

| Table | Index | The question that needs it |
|---|---|---|
| `transactions` | `created_at` | Transactions list: newest first, and the date filter |
| `trade_requests` | `created_at` | Request list: newest first |
| `trade_requests` | `status, created_at` | Requests with one status, newest first; dashboard numbers and notifications |
| `trade_requests` | `client_id, status` | One client's own requests |
| `exchange_rates` | `asset_id, fetched_at` | The latest price of one asset |
| `chat_messages` | `trade_request_id` | The messages of one chat |
| `audit_logs` | `actor_type, actor_id` | What did this person do? |
| `audit_logs` | `entity_type, entity_id` | What happened to this record? |

## 1.5 Applying them in Laravel

In Laravel, a change to the database structure is written in a **migration** file. `php artisan migrate` runs each file once. This is the main part of our file [2026_12_22_000000_add_indexes_for_large_tables.php](../database/migrations/2026_12_22_000000_add_indexes_for_large_tables.php):

```php
public function up(): void
{
    Schema::table('transactions', function (Blueprint $table) {
        $table->index('created_at');
    });

    Schema::table('trade_requests', function (Blueprint $table) {
        $table->index('created_at');
        $table->index(['status', 'created_at']);
    });

    Schema::table('exchange_rates', function (Blueprint $table) {
        $table->index(['asset_id', 'fetched_at']);
    });
}
```

- `Schema::table` changes a table that already exists. `Schema::create` makes a new one.
- `$table->index(...)` adds the index. Laravel chooses the name: table, columns, and `_index`.
- No column and no data changes. Only the sorted lists are added.
- The file also has a `down()` function with `dropIndex`, which removes the indexes again.

## 1.6 The same thing at the database level

MySQL does not understand PHP. Laravel translates the migration to SQL and sends it. If we wrote it by hand, it would be:

```sql
CREATE INDEX transactions_created_at_index
    ON transactions (created_at);

CREATE INDEX trade_requests_created_at_index
    ON trade_requests (created_at);

CREATE INDEX trade_requests_status_created_at_index
    ON trade_requests (status, created_at);

CREATE INDEX exchange_rates_asset_id_fetched_at_index
    ON exchange_rates (asset_id, fetched_at);
```

To see the indexes of a table:

```sql
SHOW INDEX FROM trade_requests;
```

From that moment MySQL does the rest. When a row is added or changed, MySQL also updates the index. When a query arrives, a part of MySQL called the **optimizer** decides which index to use. We never write "use this index" in our code.

## 1.7 From our PHP code to the index: one full example

The website needs the latest price of 21K gold. In [ReferencePriceResolver.php](../app/Services/ReferencePriceResolver.php) we write:

```php
$rate = $asset->exchangeRates()->reference()->latest('fetched_at')->latest('id')->first();
```

Laravel turns it into this SQL (made a little shorter here):

```sql
SELECT * FROM exchange_rates
WHERE asset_id = 4 AND price_type = 'reference'
ORDER BY fetched_at DESC, id DESC
LIMIT 1;
```

The index `(asset_id, fetched_at)` looks like this inside:

```text
asset_id | fetched_at        -> id
---------+-----------------------
   3     | 23 Dec 10:15
   4     | 23 Dec 09:45
   4     | 23 Dec 10:00
   4     | 23 Dec 10:15      <- MySQL jumps here: the answer
   5     | 23 Dec 09:45
```

All prices of asset 4 are together, sorted by time. MySQL goes to the end of group 4 and reads **one** row.

## 1.8 The proof: EXPLAIN

If you put the word `EXPLAIN` before a query, MySQL tells you its plan. We filled the test database with 150,000 prices and 150,000 requests and ran each query with and without its index:

| Query | Without the index | With the index |
|---|---:|---:|
| Latest price of one asset | 81 ms | 3 ms |
| Newest 15 requests with status "new" | 225 ms | 0.9 ms |
| Count the requests with status "new" | 39 ms | 0.3 ms |

This is what `EXPLAIN` said for the first query:

| Column | Without | With | Meaning |
|---|---|---|---|
| `type` | `ALL` | `ref` | `ALL` reads the full table. `ref` looks it up in an index |
| `key` | `NULL` | `exchange_rates_asset_id_fetched_at_index` | The index that was used |
| `Extra` | `Using filesort` | `Backward index scan` | It had to sort by itself / it read the sorted list from the end |

`EXPLAIN ANALYZE` really runs the query and counts the rows. Without the index it read **150,000** rows. With the index it read **1**.

The second query is a good lesson. "Without" its own index, MySQL still had the index on `created_at` and used that. It walked back through all kinds of requests until it found 15 new ones, and that was slow. **Having an index is not enough. It must fit the question.**

## 1.9 The order of columns in a combined index

A combined index works like a phone book: sorted by family name, then by first name. You can find "Ahmed, Karwan" quickly, and all people with the family name "Ahmed". You cannot quickly find everyone with the first name "Karwan".

So `(asset_id, fetched_at)` helps when the query gives the `asset_id`. We tested a query that gives **only** `fetched_at`: MySQL used no index and read the full table (161 ms).

The simple rule: **first the column with `=`, then the column for the range or the order.**

- `WHERE status = 'new' ORDER BY created_at` needs `(status, created_at)`.
- `WHERE asset_id = 4 ORDER BY fetched_at` needs `(asset_id, fetched_at)`.

## 1.10 When an index does not help, and what it costs

- **Text in the middle.** Our name search uses `LIKE '%kar%'`. The start of the word is unknown, so the sorted list cannot help. `LIKE 'kar%'` can use an index. The client list is small, so we accept this.
- **Small tables.** With a few rows, MySQL may read the full table because that is faster. This is normal. Our `assets` table has only 7 rows.
- **Space.** For 150,000 prices, the table was 9.5 MB and this one index was 4.5 MB.
- **Slower saving.** Every new row must also be written in every index of the table.

This is why we add an index only for a question that a page really asks.

---

# Part 2: Getting Prices From Another Website

## 2.1 What an API is

A website normally answers with a page for people (HTML). An **API** answers with data for programs, usually in **JSON** format.

Think of a restaurant. You do not enter the kitchen. You give an order to the waiter, and the waiter brings the food. The API is the waiter: our server sends a **request**, and the other server sends a **response**.

You can see one now. Open this address in your browser:

```text
https://open.er-api.com/v6/latest/USD
```

This is the answer on 23 December 2026, made shorter:

```json
{
  "result": "success",
  "time_last_update_utc": "Wed, 23 Dec 2026 00:02:31 +0000",
  "base_code": "USD",
  "rates": { "USD": 1, "AED": 3.6725, "IQD": 1512.71748 }
}
```

A request and a response have these parts:

| Part | Meaning |
|---|---|
| URL | The address, and what we ask for |
| Method | `GET` means "give me data" |
| Parameters | Extra details, for example `symbolCode=XAUUSD` (gold in dollars) |
| API key | A secret password that tells them who we are |
| Status code | `200` is OK, `401` wrong key, `429` too many requests, `500` their server has a problem |
| Body | The JSON data |

## 2.2 The two services we use

| Service | Gives | Needs a key? | How often we ask |
|---|---|---|---|
| ExchangeRate-API | Dinars for 1 dollar | No | At most once every 6 hours |
| RealMarketAPI | Dollars for 1 ounce of gold (`XAUUSD`) and silver (`XAGUSD`) | Yes | Every 15 minutes, Monday to Friday; every 6 hours on weekends |

## 2.3 The full journey of a price

```text
1. Scheduler        every 15 minutes
      |
2. prices:fetch     our command
      |
3. Two clients ---> request ---> the other websites
      |        <--- JSON    <---
4. Check            is the answer correct?
      |
5. Calculate        ounce to gram, dollar to dinar, 24K to 21K and 18K
      |
6. Save             table exchange_rates
      |
7. Clear the cache
      |
8. Visitors         read our database, never the other website
```

The most important idea is step 8. **A visitor never causes an API request.** If 1,000 people open our website, the number of API requests is still zero. The page stays fast, and it still works when the other website is down.

## 2.4 Step 1: the scheduler

File [routes/console.php](../routes/console.php):

```php
Schedule::command('prices:fetch')->everyFifteenMinutes()->weekdays();
Schedule::command('prices:fetch')->everySixHours()->weekends();
```

Laravel cannot wake up by itself. Something must start the scheduler: on your computer `php artisan schedule:work`, and on a real server a small system task every minute. If the scheduler is not running, the prices stay old.

## 2.5 Step 2: the command

File [FetchReferencePrices.php](../app/Console/Commands/FetchReferencePrices.php). The name in `$signature` is what we type after `php artisan`:

```php
protected $signature = 'prices:fetch';

public function handle(ReferencePriceUpdater $updater): int
{
    try {
        $count = $updater->update();
    } catch (ReferencePriceException $exception) {
        Log::error('Reference price fetch failed.', [...]);

        return self::FAILURE;
    }

    $this->info('Saved '.$count.' reference prices.');

    return self::SUCCESS;
}
```

The command is short. It asks another class to do the work and writes an error to the log if it fails. Each class has one job:

| Class | Its job |
|---|---|
| `FetchReferencePrices` | Start the work and report the result |
| `ExchangeRateClient` | Talk to the dollar service |
| `RealMarketClient` | Talk to the gold and silver service |
| `ReferencePriceUpdater` | Calculate and save |

## 2.6 Step 3: sending the request

File [RealMarketClient.php](../app/Services/RealMarketClient.php), made shorter:

```php
$response = Http::acceptJson()
    ->timeout(10)
    ->retry(2, 1000, /* but not after 401 or 429 */ throw: false)
    ->beforeSending(fn () => $this->countRequest())
    ->get($baseUrl.'/price', [
        'apiKey' => $apiKey,
        'symbolCode' => $symbolCode,
        'timeFrame' => 'M1',
    ]);
```

| Line | Why |
|---|---|
| `Http::` | Laravel's tool for calling other websites |
| `acceptJson()` | We say that we want JSON |
| `timeout(10)` | Wait at most 10 seconds, not forever |
| `retry(2, 1000)` | Try at most 2 times, with 1 second between them |
| not after `401`, `429` | A wrong key or "too many requests" does not get better if we ask again |
| `beforeSending` | Count every request, also the second try |
| `get(url, [...])` | Send it. Laravel adds the parameters to the URL |

**The monthly limit.** The free plan allows 5,000 requests in a month. Each run needs 2 (gold and silver), so our schedule uses at most 4,480. The counter also stops everything at 4,900:

```php
$key = 'realmarket-requests-'.now()->format('Y-m');
Cache::add($key, 0, now()->addDays(32));

if (Cache::increment($key) > config('services.realmarket.monthly_limit')) {
    throw new ReferencePriceException(null, 'monthly_limit_reached');
}
```

**The secret key.** The key is only in the `.env` file, which is never sent to GitHub. [config/services.php](../config/services.php) reads it, and the code asks for `config('services.realmarket.api_key')`. The request is sent by our server, so a visitor can never see the key in the browser.

## 2.7 Step 4: never trust the answer

The other website is not ours. It can be down, or send something wrong. We check in this order:

1. Was there a connection? If not: `connection_error`.
2. Is the status code good? If not, we stop.
3. Is the text really JSON?
4. Is it the symbol that we asked for? We must not save silver as gold.
5. Is the price a number, and more than zero?

If one check fails, we throw an exception and **nothing is saved**. The website continues to show the last saved price with its time.

**Why we read the price as text.** PHP normally changes a JSON number to a `float`, and floats are not exact: in PHP, `0.1 + 0.2` is `0.30000000000000004`. That is not acceptable for money. So `DecimalNumber::extractJsonNumber()` takes the digits from the text, and we calculate with **BCMath**, which works with exact decimal text.

## 2.8 Step 5: the calculation

The service gives dollars for one **ounce**. Our database needs dinars for one **gram**. File [ReferencePriceUpdater.php](../app/Services/ReferencePriceUpdater.php):

```php
$gold24Price = bcdiv(
    bcmul($goldClosePrice, $usdToIqd, 16),
    '31.1034768',   // grams in one ounce
    16,
);
```

`bcmul` multiplies and `bcdiv` divides. The number 16 is how many decimals to keep.

An example with easy numbers (these are not real prices): gold is 4,000 dollars, and one dollar is 1,310 dinars.

| Step | Calculation | Result in dinars |
|---|---|---:|
| One ounce | 4,000 x 1,310 | 5,240,000 |
| One gram, 24K | 5,240,000 / 31.1034768 | 168,469.91 |
| One gram, 21K | 168,469.91 x 21 / 24 | 147,411.17 |
| One mithqal, 21K | 147,411.17 x 5 | 737,055.87 |

The last row is only for showing. The database keeps the price of one gram.

If the office has saved its own dollar prices, the website replaces the internet dollar rate in gold and silver with the office selling price when it shows them. The saved internet prices do not change.

## 2.9 Steps 6 and 7: save, and clear the cache

```php
DB::transaction(function () use ($rows, $fetchedAt): void {
    foreach ($rows as $row) {
        ExchangeRate::query()->create([
            ...$row,
            'price_type' => PriceType::Reference,
            'fetched_at' => $fetchedAt,
        ]);
    }
});

ReferencePrices::clearCache();
```

- `DB::transaction` means **all or nothing**. If the fourth price fails, the first three are removed too.
- We always **add** new rows and never change old ones, so we have a price history. This is why `exchange_rates` grows every day, and why it needs the index from Part 1.
- The **cache** keeps the finished price table ready for 10 minutes, so the server does not calculate it again for every visitor. New prices clear it, so people see them on the next page load.

## 2.10 Step 8: showing the price

File [ReferencePrices.php](../app/View/Components/ReferencePrices.php):

```php
$shown = Cache::remember($key, now()->addMinutes(10), fn () => /* read the latest prices */);
```

`Cache::remember` means: "If you have it, give it to me. If not, run this function and remember the answer." The function runs the query from section 1.7. **Here the two parts of this report meet:** the API fills the table, and the index finds the newest row in it.

## 2.11 How we test it without the real websites

A test must not use our monthly requests, and must not fail because another website is down. Laravel lets us give a false answer:

```php
Http::fake([
    'exchange.test/*' => Http::response(['result' => 'success', 'rates' => ['IQD' => 1000]]),
    'realmarket.test/*' => Http::response([], 500),
]);

$this->artisan('prices:fetch')->assertExitCode(1);
```

This test says: "The dollar service works, but the gold service is broken. The command must fail." The full tests are in [ReferencePricesTest.php](../tests/Feature/ReferencePricesTest.php).

---

# Part 3: Try It Yourself

Use the **demo database**, so that your real data is safe. In a new VS Code terminal:

```powershell
php artisan demo --reset --no-server
$env:DB_DATABASE = 'hybrid_exchange_demo'
php artisan tinker
```

Tinker lets you type Laravel code and see the answer. First check where you are. It must say `hybrid_exchange_demo`:

```php
DB::getDatabaseName()
```

**Exercise 1: see the SQL and the plan of a query.** Find `type` and `key` in the second answer.

```php
App\Models\TradeRequest::where('status', 'new')->latest('created_at')->toRawSql()
App\Models\TradeRequest::where('status', 'new')->latest('created_at')->explain()
```

**Exercise 2: make an index and remove it.** Run the `EXPLAIN` line before and after you make the index, and compare `type` and `key`.

```php
DB::select('EXPLAIN SELECT * FROM transactions WHERE quantity = 100')
Schema::table('transactions', fn ($t) => $t->index('quantity', 'practice_index'))
DB::select('EXPLAIN SELECT * FROM transactions WHERE quantity = 100')
Schema::table('transactions', fn ($t) => $t->dropIndex('practice_index'))
```

**Exercise 3: call an API.** This service is free and needs no key.

```php
$r = Http::timeout(10)->get('https://open.er-api.com/v6/latest/USD')
$r->status()
$r->json('rates.IQD')
```

Type `exit` when you finish, and **close that terminal**, because it still points to the demo database.

---

# Short Answers for Your Presentation

**What is an index?** A sorted list next to the table. MySQL finds rows with it without reading the full table.

**Why not index every column?** Every index uses space and makes saving slower. We index only what our pages search or sort by.

**How do you know it works?** `EXPLAIN` shows the index in the `key` column, and we measured it: 81 ms became 3 ms with 150,000 prices.

**What happens if the price service is down?** Nothing wrong is saved. The error goes to the log, and the website shows the last price with its time.

**Are these prices used in a trade?** No. They are for display only. Staff send the real bazaar price, and the client accepts or rejects it.
