# The Dollar Rate Problem: Decision Needed

**Project:** Hybrid Currency Exchange and Precious Metals Management System in Kurdistan  
**Date:** 22 December 2026  
**Purpose:** to ask the supervisor which source the system should use for the dollar price in Iraqi dinars (IQD)

## 1. The problem

The website shows reference prices for the dollar, gold, and silver. The dollar rate comes from a free online service (ExchangeRate-API). This rate is close to the official rate, but people in the Kurdistan Region trade at the bazaar rate, which is higher.

| Price of 1 US dollar on 21 December 2026 | IQD |
|---|---:|
| Official rate | 1,520 |
| Shown by our system | 1,513 |
| Erbil bazaar, selling price | 1,684 to 1,688 |

Our dollar rate is about 10% lower than the bazaar rate.

## 2. Why gold and silver are also wrong

The system receives the world prices of gold and silver in dollars. It changes them to dinars with the dollar rate:

**Price in IQD = world price in dollars × dollar rate**

If the dollar rate is too low, every gold and silver price is too low too.

| Asset | Shown now (IQD) | With a dollar rate of 1,684 (IQD) |
|---|---:|---:|
| 1 US dollar | 1,513 | 1,684 |
| Gold 24K, 1 gram | 177,255 | about 197,250 |
| Gold 21K, 1 gram | 155,098 | about 172,590 |
| Gold 18K, 1 gram | 132,941 | about 147,940 |
| Silver 999, 1 gram | 2,078 | about 2,313 |
| Silver 925, 1 gram | 1,924 | about 2,142 |

Only **one number** is wrong: the dollar rate. Correcting it corrects all six prices.

**Completed trades are not affected.** The office confirms the real bazaar price for each trade, and the client accepts it before the trade is completed. The problem is that clients see reference prices that are far from the real market.

## 3. The options

We searched for an online service (API) that gives the bazaar rate and did not find a documented one. These are the possible solutions:

**Option 1: The office enters the dollar rate.** Staff type the bazaar dollar rate each morning and when it changes. The system then calculates gold and silver automatically.

**Option 2: Add a fixed percentage to the online rate.** For example, the system adds 11% to the current rate.

**Option 3: Read the rate from a news or price website.** A program copies the rate from a website that publishes bazaar prices.

**Option 4: Keep the current rate and add a clear note.** The page says that the dollar rate is not the bazaar rate.

| | Advantages | Disadvantages |
|---|---|---|
| **1. Office enters it** | Uses the real local price. Free. The audit log can show who changed it. | Staff must remember to update it. |
| **2. Fixed percentage** | Automatic and simple. | Becomes wrong when the difference changes. |
| **3. Read a website** | Automatic and closer to the bazaar. | Can stop working when the website changes. Needs the website's permission. Websites show different rates. |
| **4. Keep and add a note** | Almost no work. | The prices stay wrong. |

## 4. Our recommendation

We recommend **Option 1**. The office already knows the bazaar rate, because it checks the real price for every trade. The page would also show when the rate was last entered, so an old rate is easy to notice.

Option 1 changes two project rules, so we ask for approval first:

1. Reference prices would no longer come only from online services. The dollar rate would come from the office.
2. The audit log would also record each change of the dollar rate.

It does not need a new database table or column.

## 5. Decision of the supervisor

- Which option should we use: 1, 2, 3, or 4?
- If Option 1: who may enter the rate, all staff or only the Office Owner?

**Decision:** ______________________________________________

**Notes:** ________________________________________________

## Sources

- Bazaar and official rates: [Iraqi News, 21 December 2026](https://www.iraqinews.com/iraq/us-dollar-trades-mixed-baghdad-basra-erbil-monday-december-21-2026/)
- Bazaar rates: [Shafaq News](https://shafaq.com/en/Economy/US-dollar-closes-lower-in-Baghdad-and-Erbil)
- Current online rate: [ExchangeRate-API](https://www.exchangerate-api.com/docs/free)
- "Shown by our system" is the last price saved in the project database on 21 December 2026.
