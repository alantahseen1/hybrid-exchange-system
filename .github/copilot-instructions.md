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
