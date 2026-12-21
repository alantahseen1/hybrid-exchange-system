# Moving Work from the Server to the Browser

**Project:** Hybrid Currency Exchange and Precious Metals Management System in Kurdistan
**Date:** 22 December 2026

## 1. Summary

The system must stay fast when an office has many clients and years of records. We reduced the work of the server in three ways:

1. **The browser does more of the helping work**, such as live totals and form checks.
2. **The server is asked less often**, mainly by the chat.
3. **The database finds records faster**, using indexes and better queries.

Main results:

| What | Before | After |
|---|---:|---:|
| Requests from one quiet open chat in 10 minutes (calculated) | 120 | 22 |
| Requests from the chat of a closed trade request in 31 seconds (counted) | 6 | 0 |
| Opening the transactions list with 150,000 records | 349 ms | 47 ms |
| Counting the open requests for the staff dashboard | 255 ms | 3 ms |

One rule did not change: **the browser helps, but the server decides.** The server still checks every rule and calculates every amount that is saved.

## 2. What the browser does now

| Work | How it works | Benefit |
|---|---|---|
| Live totals | The total appears while staff type the price. | Staff see the total without sending a request. |
| Form checks | The browser stops a wrong quantity, a total that is zero or too large, and paying for an asset with the same asset. | Fewer failed forms reach the server. |
| Double-click protection | A form or chat message that is being sent cannot be sent a second time. | No repeated requests. |
| Protection of number fields | Arrow keys and the mouse wheel cannot change an amount. | Fewer accidental mistakes with money. |
| Confirmation windows | The question "Are you sure?" is shown by the browser. | No extra page load. |
| Chat timing | The browser decides when to ask for new messages (section 3). | Far fewer requests. |

Normal JavaScript numbers can make small rounding mistakes, so the live total uses whole-number (BigInt) math with the same rounding as the server. In a comparison of 20,005 calculations, the browser and the server gave the same result every time.

## 3. The chat asks less often

The chat has to ask the server for new messages. Before, it asked every 5 seconds, even when nothing was happening.

Now:

- It asks every 5 seconds while people are writing.
- When it is quiet, it slows down step by step to once every 30 seconds.
- It speeds up again when a message arrives or the user types.
- It stops when the browser tab is hidden, and checks at once when the user returns.
- It stops completely when the request is rejected, cancelled, or completed.

Requests counted in Chrome during 31 quiet seconds:

| Chat | Before | After |
|---|---:|---:|
| Open request | 6 | 3 |
| Closed request | 6 | 0 |
| Hidden tab | 0 | 0 |

**The cost of this choice:** after a long quiet time, a new message or price can take up to 30 seconds to appear.

## 4. Less work for each request

- **Reference prices are kept in a cache.** They change at most every 15 minutes, so the server does not read them again for every visitor. The cache is cleared when new prices arrive and lasts 10 minutes at most.
- **Pages need fewer database queries.** An empty chat check went from 5 to 4, the client dashboard from 6 to 5, and on repeat visits the welcome page from 4 to 3 and the staff dashboard from 5 to 4.

## 5. Faster database

An index works like the index of a book: the database goes straight to the right records instead of reading all of them. We added four:

| Table | Index on | Helps with |
|---|---|---|
| transactions | created_at | Newest transactions and date filters |
| trade_requests | created_at | Newest requests |
| trade_requests | status, created_at | Filtering by status and the dashboard counts |
| exchange_rates | asset_id, fetched_at | The latest price of each asset |

No column was added and no data was changed.

We tested with 150,000 transactions, 150,000 trade requests, 1,000 clients, and 5,000 saved prices for each asset. Each number is the middle result of five runs:

| Query | Before | After |
|---|---:|---:|
| Transactions list | 349 ms | 47 ms |
| Transactions of one week | 442 ms | 6 ms |
| Trade requests list | 445 ms | 59 ms |
| Requests with the status "new" | 359 ms | 4 ms |
| Transactions of one client | 4 ms | 4 ms |
| Requests of one client | 5 ms | 5 ms |
| Open request counts (index and new query) | 255 ms | 3 ms |
| Reference price table (index and new query) | over 5,000 ms (stopped) | 25 ms |

- The lists of one client were already fast, so they did not need a new index.
- Two queries also had to be rewritten. The old reference price query compared every price with the other prices of the same asset, and stayed slow even with an index. The dashboard counted closed requests that it never showed.
- An index makes saving a record slightly slower and uses some disk space. This is a good exchange here, because records are read much more often than they are saved.

## 6. What must stay on the server

A user can change anything that runs in their own browser. For this reason, these jobs always stay on the server:

| Job | Reason |
|---|---|
| Calculating the saved total | A changed page could send a false total. |
| Checking the client's balance and updating it | Two staff members could act at the same moment, so the server locks the records. |
| Login and roles | Hiding a button in the browser does not protect a page. |
| Checking every form again | The browser checks can be switched off. |
| Saving a trade only once | Only the server can see all the requests that arrive. |
| Writing the audit log | It must show what really happened. |
| Contacting the price services | The secret API keys must never reach a browser. |

## 7. How it was tested

- All 95 automatic tests pass on both SQLite and MySQL.
- A full test in Google Chrome passed 83 of 83 checks. It covered trade requests, prices, chat, completed trades, and walk-in trades.
- The lists returned exactly the same records before and after the indexes.
- The old and new reference price queries gave the same table in 200 of 200 random comparisons.

**Limits of these results:**

- The times were measured on one development computer. A real server will give different times, but the improvement should be similar in direction.
- The queries were timed alone, not with many users at the same time.
- Safari, Firefox, and a real phone were not tested.

## 8. Possible future work

These are not needed at the present size:

- **WebSockets for the chat.** The server would send messages at once, without the browser asking. This needs an extra service that runs all the time.
- **Lists without a total page count.** Most of the remaining time in the two large lists is probably spent counting all the records.
- **Removing very old reference prices.** They are for display only, and the table grows with every update.
