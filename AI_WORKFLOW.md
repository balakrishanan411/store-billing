# How this project was built with AI

I used Claude for this task. Claude wrote the code, tests and documents from the brief and my prompts. I chose the database, ran the application on my Windows laptop, reported the errors, and recorded the narration.

## 1. Understanding the task

The key line in the brief is that several billing counters use the same product stock. So the main risk is selling the same last item twice. The design was built around that point.

## 2. Main decisions

| Decision | Reason |
|---|---|
| Lock product rows during an order (`SELECT ... FOR UPDATE`) | A second counter waits, then sees the updated stock |
| One database transaction per order | If one product is short, nothing is saved |
| Copy name, price and tax into `order_items` | Old bills do not change when a price changes |
| Calculate money in whole paise | Avoids decimal rounding errors |
| Dispatch the email job after the commit | A failed order never sends an email |
| PostgreSQL instead of MySQL | My choice, because I already work with it |

The first version used MySQL. For PostgreSQL, a CHECK constraint was added so that the database itself refuses negative stock.

## 3. How it was checked

| Check | Result |
|---|---|
| PHPUnit tests | 17 pass, also on my laptop |
| Race test: 10 parallel processes buy 5 units | 5 sold, 5 refused, 0 left |
| Race test with the lock removed | Fails, so the test really checks the lock |
| Billing screen in a browser | New bill, stock error, PDF and order history work |

## 4. Problems on my laptop

| Problem | Fix |
|---|---|
| PHP `zip` extension was off | Enabled it in `php.ini` |
| PostgreSQL login failed | Created a separate database user only for this project |

## 5. Demo video

Claude recorded the screen of the running application on a Linux copy of this project. It also cleaned my voice recording by reducing noise, cutting repeated words and matching it to the screen. The narration is my own voice.
