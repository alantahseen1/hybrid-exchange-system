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

Now reply with a short list of the rules as you understood them, and anything that still conflicts. 16. Manual balance entry: an employee or the office owner can add an amount of an asset to a client's balance (for example when a client brings 5,000 USD to store with the office). No new table is needed. The client_balances row is updated, and the action is saved in the audit log with the amount and the staff member who did it. Clients cannot change their own balance. Completed trades are the only other way a balance changes.
Good.

17. Walk-in trades: the transaction has asset_id and counter_asset_id (for example USD and IQD). Payment is made in person, and no balance changes, because there is no client account.
18. Cancellation: a client can cancel only their own request, and only before answering the price. After the client accepts, only staff can cancel, before completion. The accepted price and decision stay unchanged in the request, and only the status changes. Statuses: new, price_sent, accepted, rejected (client rejected the price), cancelled (client or staff cancelled), completed.
19. Manual balance entry: only a positive amount, only for an active client, by an Employee or Office Owner. Reducing a balance is not allowed (future work). A short note is optional and goes in audit_logs.details. The audit action name is balance_added.
