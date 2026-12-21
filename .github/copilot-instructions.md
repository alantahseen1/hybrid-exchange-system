PROJECT
Title: Hybrid Currency Exchange and Precious Metals Management System in Kurdistan.
It is a bachelor's graduation project (Software Engineering, Koya University). It is a web system for exchange offices in the Kurdistan Region (for example the Dollar Bazaar) that replaces paper ledgers.

OBJECTIVES

- Replace paper records with a secure digital recording system.
- Show reference prices of currency, gold, and silver taken from a free API (display only).
- Let the office quickly find a client's transaction history and balances in different assets.
- Keep a tamper-resistant audit trail of who did each step.
- Let clients send trade requests online, saved as their explicit instruction.
- Two-way price confirmation: the office checks the real local bazaar price, and the client accepts or rejects it before the trade is completed (Islamic rules of Ijab wa Qabul).
- Separate access for office staff and clients, with role-based access.

USER TYPES

- Client (long-term customer, logs in, keeps assets with the office)
- Employee (staff)
- Office Owner (staff, has all employee access plus audit log and user management)
  Walk-in customers have no account. The employee records their trade directly.

ASSETS
Currency (USD, IQD), gold, silver. Gold and silver have purity (for example 21K, 925).

WORKFLOW

1. The website shows API reference prices (display only).
2. A client sends a trade request (buy or sell an asset).
3. An employee goes to the local bazaar, checks the real price, and sends it to the client through the chat.
4. The client accepts or rejects the price.
5. If accepted, the employee completes the transaction and the client balance is updated.
6. Every step is saved in the audit log.
   There is no debt: every trade is fully paid, with no partial payments.

TECH STACK

- Laravel with Laravel Breeze (Blade stack), one project in the repo root
- Pages are rendered with Blade templates, styled with Tailwind CSS (comes with Breeze), small interactions with Alpine.js
- Database: MySQL
- No separate frontend project and no REST API for now

DATABASE (10 tables)

1. roles: id, name (Employee, Office Owner)
2. users (staff only): id, role_id, full_name, email, password_hash, status, timestamps
3. clients (long-term customers, own login): id, full_name, phone, email, password_hash, address (optional), status, created_by (users), timestamps
4. assets: id, name, code, asset_type (currency, gold, silver), purity, unit
5. exchange_rates (API reference prices, in IQD): id, asset_id, price, fetched_at
6. client_balances: id, client_id, asset_id, amount, updated_at (unique per client and asset)
7. trade_requests: id, client_id, trade_type (buy, sell), asset_id, counter_asset_id, quantity, reference_price, bazaar_price, price_entered_by (users), price_sent_at, client_decision (pending, accepted, rejected), decision_at, status (new, price_sent, accepted, rejected, completed, cancelled), timestamps
8. chat_messages: id, trade_request_id, sender_type (client, staff), sender_id, message_text, is_price_message, sent_at
9. transactions: id, trade_request_id (empty for walk-in), client_id (empty for walk-in), trade_type, asset_id, counter_asset_id, quantity, agreed_price, total_amount, executed_by (users), created_at
10. audit_logs: id, actor_type, actor_id, action, entity_type, entity_id, created_at (rows are never edited or deleted)

RULES

- Stay consistent with this description. Do not add major features that are not listed here; suggest them separately instead.
- Staff log in through users, clients log in through clients (two separate login tables).
- Breeze creates the default users table and login; we will change it to match our users table and add a separate login for clients later.
- I will give you the work phase by phase.

1. counter_asset_id: the asset used to pay for the trade (for example IQD or USD). asset_id is the asset being bought or sold. The supervisor may remove counter_asset_id later, but keep it for now.

2. Balances: update both balances automatically when the transaction is completed, inside one database transaction.

- Buy: asset balance goes up by quantity, counter asset balance goes down by total_amount.
- Sell: asset balance goes down by quantity, counter asset balance goes up by total_amount.

3. Price acceptance: show the client the unit price and the total amount. The client accepts or rejects the exact price and total.

4. Cancel and expiry: no automatic expiry for now (it is future work). A client can cancel their own request before answering the price. Staff can also cancel a request before it is completed. A rejected request is closed, and the client can send a new request. Every cancel is saved in the audit log.

5. Client requests: all trade requests belong to a client with an account. Walk-in trades are recorded only by employees, with an empty client_id and trade_request_id.

6. Sufficient balance: before completing a trade, check that the client has enough of the asset or counter asset that goes out. If not, the trade is not completed.

7. Total: total_amount = quantity x agreed_price, in the unit of the counter asset. No other conversion.

8. Immutable records: audit_logs, completed transactions, accepted prices, and chat messages must not be edited or deleted.

9. API prices: they are for display only. If the API fails, show the last saved price with its fetched_at time. Never use API prices to complete a trade. Each purity (for example Gold 21K, Gold 24K) is a separate row in assets.

10. Roles: the names are exactly Employee and Office Owner. One staff user has one role. Office Owner has all employee access plus audit log and user management.

11. Client status: active or inactive. An inactive client cannot log in or send requests. Same for staff users.

12. Login: email is unique in users and unique in clients. Phone is not unique. Password recovery for clients is not part of the first phases.

13. Access: staff (Employee and Office Owner) can view and search all clients. Only the Office Owner can view the audit log.

14. Chat: only for trade requests. Messages cannot be edited or deleted.

15. Audit log: save the business actions (request sent, price sent, accepted, rejected, cancelled, completed, walk-in trade recorded, client created). Do not log failed validation or login and logout for now.

16. Manual balance entry: an employee or the office owner can add an amount of an asset to a client's balance (for example when a client brings 5,000 USD to store with the office). No new table is needed. The client_balances row is updated, and the action is saved in the audit log with the amount and the staff member who did it. Clients cannot change their own balance. Completed trades are the only other way a balance changes.
    Good.

17. Walk-in trades: the transaction has asset_id and counter_asset_id (for example USD and IQD). Payment is made in person, and no balance changes, because there is no client account.
18. Cancellation: a client can cancel only their own request, and only before answering the price. After the client accepts, only staff can cancel, before completion. The accepted price and decision stay unchanged in the request, and only the status changes. Statuses: new, price_sent, accepted, rejected (client rejected the price), cancelled (client or staff cancelled), completed.
19. Manual balance entry: only a positive amount, only for an active client, by an Employee or Office Owner. Reducing a balance is not allowed (future work). A short note is optional and goes in audit_logs.details. The audit action name is balance_added.
    PHASE 1: Database layer only. Follow .github/copilot-instructions.md.

Create the migrations, Eloquent models, relationships, and seeders for the 10 tables. Do NOT create controllers, routes, views, or business logic. Do NOT change the Breeze login and register pages yet (they will be changed in Phase 2, so the default register page may break, and that is fine).

NAMING RULES

- In Laravel the password column is named "password" (not password_hash), because Breeze needs it. Same meaning.
- users has full_name (instead of Breeze's default "name"). Edit the default users migration, do not create a second users table. Remove columns we do not use (email_verified_at can stay only if Breeze needs it; remember_token stays).
- Keep Breeze's other default tables (password_reset_tokens, sessions, cache, jobs) as they are.

TABLES (migration order must respect foreign keys; roles must exist before users)

1. roles: id, name (unique)
2. users (staff only): id, role_id (FK roles), full_name, email (unique), password, status (active/inactive, default active), remember_token, timestamps
3. clients: id, full_name, phone, email (unique), password, address (nullable), status (active/inactive, default active), created_by (FK users), remember_token, timestamps
4. assets: id, name, code (unique), asset_type (currency/gold/silver), purity (nullable small integer: 24, 21, 18 for gold; 999, 925 for silver), unit (currency/gram)
5. exchange_rates: id, asset_id (FK assets), price, fetched_at
6. client_balances: id, client_id (FK clients), asset_id (FK assets), amount, updated_at; unique (client_id, asset_id)
7. trade_requests: id, client_id (FK clients), trade_type (buy/sell), asset_id (FK assets), counter_asset_id (FK assets), quantity, reference_price, bazaar_price (nullable), price_entered_by (nullable FK users), price_sent_at (nullable), client_decision (pending/accepted/rejected, default pending), decision_at (nullable), status (new, price_sent, accepted, rejected, cancelled, completed; default new), timestamps
8. chat_messages: id, trade_request_id (FK), sender_type (client/staff), sender_id, message_text, is_price_message (boolean, default false), sent_at
9. transactions: id, trade_request_id (nullable FK, unique), client_id (nullable FK), trade_type (buy/sell), asset_id (FK), counter_asset_id (FK), quantity, agreed_price, total_amount, executed_by (FK users), created_at
10. audit_logs: id, actor_type (client/staff), actor_id, action, entity_type (trade_request/transaction/client_balance), entity_id, details (nullable text), created_at

COLUMN RULES

- quantity, amount, prices, and total_amount use decimal(20,4). Never float.
- All foreign keys use restrictOnDelete (no cascade delete), because records must not disappear.
- Add indexes: trade_requests (client_id, status), chat_messages (trade_request_id), audit_logs (actor_type, actor_id) and (entity_type, entity_id).
- audit_logs and transactions have only created_at (no updated_at).

MODELS

- Create one model for each table, with $fillable, casts (decimals as strings or decimal casts, dates as datetime), and $hidden for password and remember_token.
- Use PHP backed enums in app/Enums for the fixed values (trade type, trade request status, client decision, user and client status, asset type, sender/actor type, audit action names if you define them).
- User model: belongsTo Role. Client model must extend Illuminate\Foundation\Auth\User (Authenticatable) because clients log in later with a separate guard; Client belongsTo User (creator), hasMany balances, trade requests, transactions.
- TradeRequest and Transaction: asset() and counterAsset() both belong to Asset; TradeRequest belongsTo Client, belongsTo User as priceEnteredBy, hasMany ChatMessage, hasOne Transaction. Transaction belongsTo TradeRequest (nullable), Client (nullable), User as executedBy.
- ChatMessage and AuditLog use a morphTo relation (sender for chat, actor for audit, entity for audit) with the enforced morph map: staff => User, client => Client, trade_request => TradeRequest, transaction => Transaction, client_balance => ClientBalance. Register the morph map in AppServiceProvider.
- Immutability: AuditLog, Transaction, and ChatMessage must throw an exception on update and on delete (use model events). TradeRequest status can change, but a completed transaction cannot.

SEEDERS (development only)

- RoleSeeder: Employee, Office Owner
- AssetSeeder: US Dollar (USD), Iraqi Dinar (IQD), Gold 24K, Gold 21K, Gold 18K, Silver 999, Silver 925 (gold and silver unit is gram, currency unit is currency)
- One test Office Owner, one test Employee, and one test client with the password "password" (development only)
- Update UserFactory and DatabaseSeeder so they use full_name and role_id and do not fail.

CHECK YOUR WORK

- php artisan migrate:fresh --seed must run with no errors.
- List all files you created or changed, and the commands you ran.
- Tell me anything you changed from the instructions, and why.
  PHASE 2: Authentication. Follow .github/copilot-instructions.md. Do not add features that are not listed here.

GOAL
Two separate logins with Laravel Breeze (Blade): staff login (users table, guard "web") and client login (clients table, guard "client"). No business pages yet.

TASKS

1. Guards: add a "client" guard (session driver) and a "clients" provider (Eloquent, App\Models\Client) in config/auth.php. Keep the default "web" guard for staff (User).
2. Staff login: keep Breeze's /login for staff. Add a separate client login at /client/login with its own controller, form request, and view (copy the Breeze style). Both have logout (POST).
3. Remove self-registration: delete the Breeze register routes, controller, and view for staff. Do not create client registration. Accounts are created by staff in a later phase.
4. Remove email verification and password reset (forgot password) routes, views, and links for now. Password recovery is not part of the first phases.
5. Inactive accounts: a staff user or client with status "inactive" cannot log in (show a clear error message), and if an account becomes inactive while logged in, the next request logs it out. Implement this with the login attempt condition plus a middleware (for example EnsureAccountIsActive) applied to both guards.
6. Role middleware: create middleware aliased "role" that checks the staff user's role name, for example role:Office Owner or role:Employee,Office Owner. Register the alias in bootstrap/app.php. Clients never pass this middleware.
7. Separation: a logged-in client cannot open staff pages, and a logged-in staff user cannot open client pages. Use auth:web for staff routes and auth:client for client routes. Configure the redirects for guests and for already logged-in users in bootstrap/app.php so that each type goes to its own login or its own dashboard.
8. Pages:
    - Welcome page (/) with two buttons: Staff login and Client login.
    - Staff dashboard (/dashboard): placeholder showing the staff full name and role name.
    - Client dashboard (/client/dashboard): placeholder showing the client full name.
    - Each has its own simple navigation layout with the logout button. Copy and adapt the Breeze layout for clients.
9. Breeze uses the column "name". Replace every use with full_name (navigation, profile, dashboard, factories, tests).
10. Staff profile page: keep Breeze's profile page only for editing full_name, email, and password. Remove the "delete account" section and its route (accounts must not be deleted). Do not create a client profile page yet.
11. No audit logging for login and logout (decided).
12. Tests: update or remove Breeze's generated tests that no longer apply (registration, email verification, password reset, delete account). Write feature tests for: staff login success; client login success; inactive staff cannot log in; inactive client cannot log in; a client cannot open /dashboard; a staff user cannot open /client/dashboard; a guest is redirected to the right login page; the role middleware blocks an Employee from a route that needs Office Owner (use a temporary route inside the test). php artisan test must pass.

RULES

- Passwords are hashed. The column is "password".
- Use the seeded test accounts from DatabaseSeeder (password "password", development only).
- Do not change the database tables or models, except what is needed for authentication.
- Do not use any new package.

CHECK YOUR WORK

- php artisan test must pass.
- List all files you created, changed, or deleted, and anything you changed from the instructions, and why.
  CURRENT STATE
- Phase 0: project setup, Laravel with Breeze (Blade).
- Phase 1: migrations, models, enums, seeders for the 10 tables. AuditLog, Transaction, and ChatMessage cannot be updated or deleted.
- Phase 2: authentication. Guard "web" is for staff (users table), login at /login. Guard "client" is for clients (clients table), login at /client/login. No registration, no email verification, no password recovery, no delete account. Inactive accounts cannot log in. Middleware "role" checks the staff role name. Staff dashboard at /dashboard, client dashboard at /client/dashboard.
- Phase 3: staff management (owner only, /staff), client management (employee and owner, /clients), manual balance entry (balance_added), AuditLogger service. Accounts are never deleted.
- Phase 4: reference prices. Command prices:fetch (every 6 hours) saves IQD prices to exchange_rates from RealMarketAPI (gold, silver) and ExchangeRate-API (USD to IQD). Prices are display only. Keys are in .env.
- Phase 4: reference prices. Command prices:fetch (every 6 hours) saves IQD prices to exchange_rates from RealMarketAPI (gold, silver) and ExchangeRate-API (USD to IQD). Prices are display only. Keys are in .env.
- Phase 5: trade requests. Clients create, view, and cancel their own requests (/client/trade-requests). Staff list, view, and cancel requests (/trade-requests). reference_price is in the unit of the counter asset. Counter asset must be a currency.
- Phase 6: bazaar price and chat. Staff send the bazaar price once per request (status price_sent) with a system-generated price message in the chat. The client accepts or rejects the exact total (status accepted or rejected). Chat belongs to one trade request, cannot be edited or deleted, and is read-only when the request is rejected, cancelled, or completed. Chat updates by polling every 5 seconds.
