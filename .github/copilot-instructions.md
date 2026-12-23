# PROJECT CONTEXT

Title: Hybrid Currency Exchange and Precious Metals Management System in Kurdistan.
A bachelor's graduation project (Software Engineering, Koya University). It is a web system for exchange offices in the Kurdistan Region (for example the Dollar Bazaar) that replaces paper ledgers.

## OBJECTIVES

- Replace paper records with a secure digital recording system.
- Show reference prices of currency, gold, and silver from free APIs (display only).
- Let the office quickly find a client's transaction history and balances in different assets.
- Keep a tamper-resistant audit trail of who did each step.
- Let clients send trade requests online, saved as their explicit instruction.
- Two-way price confirmation: the office checks the real local bazaar price, and the client accepts or rejects it before the trade is completed (Islamic rules of Ijab wa Qabul).
- Separate access for office staff and clients, with role-based access.

## USER TYPES

- Client: long-term customer, logs in, keeps assets with the office.
- Employee: staff.
- Office Owner: staff, has all employee access plus the audit log and staff management.
- Walk-in customers have no account. Staff record their trade directly.

## WORKFLOW

1. The website shows API reference prices (display only).
2. A client sends a trade request (buy or sell an asset).
3. An employee checks the real local bazaar price and sends it to the client through the chat.
4. The client accepts or rejects the price.
5. If accepted, staff complete the transaction and the client balances are updated.
6. Every step is saved in the audit log.

## TECH STACK

- Laravel with Laravel Breeze (Blade stack), one project in the repo root.
- Blade templates, Tailwind CSS, small interactions with Alpine.js or plain JavaScript.
- MySQL database.
- No separate frontend project and no public REST API.

## DATABASE (10 tables)

1. roles: id, name (Employee, Office Owner)
2. users (staff only): id, role_id, full_name, email (unique), password, status (active, inactive), remember_token, timestamps
3. clients (own login): id, full_name, phone, email (unique), password, address (nullable), status (active, inactive), created_by (users), remember_token, timestamps
4. assets: id, name, code (unique), asset_type (currency, gold, silver), purity (nullable), unit (currency, gram)
5. exchange_rates (always in IQD): id, asset_id, price_type (reference, office_buy, office_sell), price, fetched_at
6. client_balances: id, client_id, asset_id, amount, updated_at; unique (client_id, asset_id)
7. trade_requests: id, client_id, trade_type (buy, sell), asset_id, counter_asset_id, quantity, reference_price, bazaar_price (nullable), price_entered_by (nullable, users), price_sent_at (nullable), client_decision (pending, accepted, rejected), decision_at (nullable), status (new, price_sent, accepted, rejected, cancelled, completed), timestamps
8. chat_messages: id, trade_request_id, sender_type (client, staff), sender_id, message_text, is_price_message, sent_at
9. transactions: id, trade_request_id (nullable, unique), client_id (nullable), trade_type, asset_id, counter_asset_id, quantity, agreed_price, total_amount, executed_by (users), created_at
10. audit_logs: id, actor_type (client, staff), actor_id, action, entity_type (trade_request, transaction, client_balance, client), entity_id, details (nullable text), created_at

There are no permissions, role_permissions, payments, or walk-in tables. This is intentional.

## GENERAL RULES

- Stay consistent with this file. Do not add major features that are not listed here; suggest them separately.
- Work only on the phase that is given.
- Do not change the database tables. If a column seems missing, say so instead of adding it.
- Do not add a new package without asking.
- Money, prices, and quantities use decimal(20,4) and decimal-safe math. Never use float.
- Use Form Requests, Eloquent enums, and Breeze Blade components.
- Never read, print, log, or commit the .env file or any API key.
- php artisan test must pass at the end of every phase. Tests never call the real APIs. Only MySQL is used, never SQLite: tests run on the database hybrid_exchange_test, and tests/TestCase.php refuses any database whose name does not end in _test.
- All foreign keys use restrictOnDelete, never cascade delete.
- Chat senders, audit actors, and audit entities use the enforced morph map.
- Clients cannot open staff pages, and staff cannot open client pages.
- An account that becomes inactive while logged in is logged out on its next request.
- Keep the server light. Do work that only helps the user in the browser (live totals, form checks, fewer requests), and cache data that rarely changes. The server must still check every rule and calculate every amount itself.
- Every text on a page uses __() and has a Kurdish line in lang/ckb.json (a test checks this). Layout uses start/end classes, not left/right, so it also works right to left. Dates use x-date-time or LocalTime, because the database is in UTC and people see the time of Kurdistan.
- At the end of every phase, list all files created, changed, or deleted, the commands run, and any change from the instructions with the reason.

## DECISIONS

1. asset_id is the asset being bought or sold. counter_asset_id is the asset used to pay (for example IQD or USD). The supervisor may remove counter_asset_id later, but keep it for now. The dinar (IQD) is always the payment and never the asset_id, because prices are dinars for one dollar or one gram. Dollar to dinar is "sell USD, paid in IQD", and dinar to dollar is "buy USD, paid in IQD".
2. trade_type is always from the client's point of view. When a trade is completed, update both balances inside one database transaction. Buy: asset goes up by quantity, counter asset goes down by total_amount. Sell: asset goes down by quantity, counter asset goes up by total_amount.
3. The client sees the unit price and the exact total, and accepts or rejects both.
4. There is no automatic expiry (future work). A rejected or cancelled request is closed, and the client can send a new request.
5. All trade requests belong to a client with an account. Walk-in trades are recorded only by staff, with an empty client_id and trade_request_id.
6. Before completing a trade, check that the client has enough of the asset that goes out. If not, the trade is not completed.
7. total_amount = quantity x agreed_price, in the unit of the counter asset. There is no debt and no partial payment. No other conversion is applied.
8. Audit logs, completed transactions, accepted prices, and chat messages cannot be edited or deleted.
9. API prices are for display only and are never used to complete a trade. If an API fails, show the last saved price with its time. Each purity is a separate row in assets. The two office dollar prices (office_buy, office_sell) are typed by staff. When they are saved, they replace the internet dollar rate on the website: the dollar shows both office prices, and gold and silver are calculated with the office selling price. They are also filled in for staff in dollar trades paid in dinars, but the price of a trade is always the one that staff send or confirm.
10. The role names are exactly Employee and Office Owner. One staff user has one role. Access is checked by role in the code.
11. Inactive clients and inactive staff cannot log in or do any action.
12. Email is unique in users and unique in clients. Phone is not unique. There is no password recovery.
13. Employee and Office Owner can view and search all clients. Only the Office Owner can view the audit log and manage staff.
14. The chat is only for trade requests. Each chat belongs to one trade request.
15. The audit log saves business actions: request_sent, price_sent, accepted, rejected, cancelled, completed, walk-in trade recorded, client_created, balance_added. Do not log login, logout, failed validation, price fetching, chat messages, or staff changes.
16. Manual balance entry: staff can add an amount of an asset to a client's balance (for example when a client brings 5,000 USD to store with the office). The audit action is balance_added, with the amount in details. Clients cannot change their own balance. Completed trades are the only other way a balance changes.
17. Walk-in transactions also have asset_id and counter_asset_id. Payment is made in person, and no client balance changes.
18. A client can cancel only their own request, and only before answering the price. After the client accepts, only staff can cancel, before completion. Cancelling changes only the status; the price and decision stay as history.
19. Manual balance entry is positive only and only for an active client. Reducing a balance is future work. A short note is optional and goes in audit_logs.details.
20. The bazaar price can be sent only once per request. There is no repeated negotiation. If the price was wrong, staff cancel the request and the client sends a new one.

## CURRENT STATE

- Phase 0: project setup, Laravel with Breeze (Blade).
- Phase 1: migrations, models, enums, and seeders for the 10 tables. AuditLog, Transaction, and ChatMessage cannot be updated or deleted.
- Phase 2: authentication. Guard "web" is for staff (/login, /dashboard). Guard "client" is for clients (/client/login, /client/dashboard). No registration, email verification, password recovery, or delete account. Middleware "role" checks the staff role name.
- Phase 3: staff management (Office Owner only, /staff), client management (Employee and Office Owner, /clients), manual balance entry, AuditLogger service. Accounts are never deleted.
- Phase 4: reference prices. Command prices:fetch (every 15 minutes Monday to Friday, every 6 hours on weekends, UTC) saves IQD prices to exchange_rates from RealMarketAPI (gold, silver) and ExchangeRate-API (USD to IQD, fetched again only after 6 hours). RealMarketAPI allows 5,000 requests per month: the schedule uses at most 4,480, and RealMarketClient stops at 4,900, retries included. Keys are in .env. The reference price table shows gold per mithqal (5 g), with the gram price in small text.
- Phase 5: trade requests. Clients create, view, and cancel their own requests (/client/trade-requests). Staff list, view, and cancel requests (/trade-requests). reference_price is in the unit of the counter asset. The counter asset must be a currency. Maximum quantity is 1,000,000. The trade forms of clients and staff have quick buttons for dollar to dinar and dinar to dollar.
- Phase 6: bazaar price and chat. Staff send the bazaar price once per request, with a system-generated price message in the chat. The client accepts or rejects the exact total. The chat is read-only when the request is rejected, cancelled, or completed. The chat updates by polling: every 5 seconds while active, slowing to 30 seconds when quiet, and never when the tab is hidden or the request is closed.
- Phase 7: transactions. Staff complete accepted requests, which updates both client balances in one database transaction (TransactionRecorder service). Staff record walk-in trades with a confirmation step (/transactions/walk-in). Staff see all transactions (/transactions), and clients see their own balances and transactions (/client/transactions). AmountFormatter is the one formatter for all balances, quantities, prices, and totals.
- Design refresh (after Phase 7): green and gold theme in tailwind.config.js, shared classes in resources/css/app.css (btn, field, card, data-table, form-stack), and shared Blade components (x-card, x-fact, x-alerts, x-icon, x-balances). Staff pages use a sidebar; client pages use a top bar and a bottom tab bar on phones. Forms that need confirmation use data-confirm. The add balance form shows the typed amount with commas and its unit (data-readable-amount) and repeats it in the confirm question. New pages must reuse these. In lists, the main link has the class row-link, which makes the whole row clickable. A button shows a spinner while its form is sent.
- Growth work (after the design refresh): indexes for the large tables (transactions, trade_requests, exchange_rates), a faster latest-price query, and dashboard counts for open requests only. The browser handles live totals, form checks, and chat timing (resources/js). The results are in docs/server-to-browser-report.md.
- Phase 8: audit log page (/audit-logs), Office Owner only and read-only. Newest first, with filters by person, staff or client, action, and date, and links to the related records.
- Kurdish (after Phase 8): the website is in English (default) and Central Kurdish (ckb, right to left, Vazirmatn font). The language button saves the choice in a cookie (SetLocale middleware). Saved texts (audit details, price messages) are always stored in English with StoredText; the price message is shown in the reader's language. The reference prices also show two warnings: jewellers add making cost and profit, and (only when no office price is saved) the internet dollar rate is usually lower than the bazaar rate.
- Office dollar prices (trial, after Kurdish): Employee and Office Owner save one buying and one selling dollar price (/office-prices, OfficeDollarPrices service). Old prices stay as history. The API code saves and uses only price_type reference (ExchangeRate::reference()), so the saved internet prices never contain an office price. ReferencePriceResolver is the one place that turns saved prices into the shown prices: it takes the internet dollar rate out of gold and silver and puts the office selling price in. The price table and the reference_price of new requests both use it. The internet dollar rate stays in the small text of the price table. The price table and /office-prices show and take the price of 100 dollars, like the bazaar. The database and every trade use the price of 1 dollar. Office price changes are not in the audit log, and the table does not save who typed them.
- Gold in mithqal (after the office prices): people type, see, and price gold in mithqal (1 mithqal = 5 g), with the grams next to it. The database did not change: it keeps grams and the price of one gram. The request, walk-in, and add balance forms have a unit choice (quantity_unit: mithqal or gram, only for gold; without it the server uses grams). The bazaar price of gold is always per mithqal; in the walk-in form the agreed price is for the chosen unit. GoldUnit does the conversion (a price per mithqal has at most 3 decimals, so it stays exact), and AmountFormatter shows it. Silver stays in grams. The client's request form shows an approximate total with the reference price while typing (display only, calculated in the browser, whole dinars or 2 decimals for dollars). Its Max button fills in the most the client can trade with the current balance: when buying, the counter asset balance divided by the reference price, rounded down; when selling, the whole balance of the asset.
- Phase 9: security and usability. Times and date filters use Asia/Baghdad (LocalTime), while the database and the schedule stay in UTC. Own error pages in both languages (resources/views/errors). Security headers on every page, and logged-in pages are not kept by the browser (AddSecurityHeaders). Limits: 10 trade requests and 30 chat messages per minute for each person. The search of clients and staff is validated. One balance entry is at most 1,000,000,000,000. The language cookie is not encrypted, so that error pages can read it.
- Notifications (after Phase 9): staff are told about new requests, clients about a price from the office, and both sides about a new chat message. They are only inside the website. The home page of each side shows a list, other pages show a small window for something not seen yet, and the menu and the browser tab show the number. NotificationFeed reads it from trade_requests and chat_messages (a chat counts when the other side wrote last), and resources/js/notifications.js asks /notifications or /client/notifications every 15 seconds, or every 60 seconds while the tab is hidden. What was seen is remembered only in the browser, for each account, not in the database. An open staff page keeps its login active; a client page stops asking after 30 minutes without use.
- Phase 10: final delivery. "php artisan demo" fills its own database (hybrid_exchange_demo) with two weeks of invented office work (DemoSeeder) and opens the website on port 8010; it never touches the real database and refuses production. "php artisan owner:create" makes the first Office Owner of a new installation. The normal seeder makes no test accounts in production. README.md is the setup guide (install, scheduler, demo, tests, real server). docs/indexing-and-api-report.md (and .pdf) explains the indexes and the price APIs with our code. /staff/login opens /login, and a form address opened directly shows the normal "Page not found" page (405).
