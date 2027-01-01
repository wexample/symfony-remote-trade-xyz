## The corporate actions

```php
foreach ($tradeXyz->getCorporateActions() as $action) {
    $action->day;       // 2026-11-19, midnight UTC: the last day its market trades on the share as it was
    $action->market;    // "SNDK": the market Hyperliquid names "xyz:SNDK"
    $action->event;     // "8-for-1 stock split", as the notice words it
    $action->shares;    // 8.0: how many shares one becomes — 0.125 when eight become one; null, no split
    $action->notice;    // where the notice is read
}
```

By day, oldest first, those to come and the past ones alike: one request.

Every event listed changes a market: trade.xyz writes a notice for those alone — a dividend has none. One whose `shares` is null — a merger, a wording not known yet — is told all the same: whoever trades the market has its notice read by somebody.

## What happens to a market that splits

What follows was seen on the three splits of 2026, and is what each notice says:

- on the day, at the closing of the stock exchange the share is quoted on — 16:00 in New York, 15:30 in Tokyo —, orders may only reduce;
- some five minutes later the market is halted, every position closed at the last price, at no fee, every order taken off, stops included;
- before the exchange's next opening, a few hours later, it is back at the new price, under the same name.

Hyperliquid announces none of it: an account sees a fill whose `dir` is `Settlement`. Its candles are flat, without volume, while the market is halted, then go on at the new price; the older ones keep the old one.

The moments are not given here: the notices write them each in its own way. An application works them out from the exchange's hours, and finds the new price in the candles.

## When the site changes

No table of notices, a day that does not read: a `RemoteException` says what was found. A list is never returned with a hole in it.
