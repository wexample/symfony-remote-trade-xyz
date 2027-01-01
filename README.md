# symfony-remote-trade-xyz

Version: 2.0.1

What trade.xyz publishes of its markets at Hyperliquid, as a symfony-remote: the splits of the shares and the other events it closes a market for, told beforehand

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteTradeXyz\WexampleSymfonyRemoteTradeXyzBundle::class => ['all' => true],
```

No key, and nothing to configure:

```yaml
# config/packages/wexample_symfony_remote_trade_xyz.yaml — every value optional
wexample_symfony_remote_trade_xyz:
  user_agent: 'my-app/1.0'
  options: { timeout: 30, retries: 3, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

`symfony-remote-trade-xyz` reads what trade.xyz, which runs the `xyz:` markets of Hyperliquid — shares, indices, metals —, publishes of them on its site and Hyperliquid's API does not tell: the splits of a share, for which a market is closed then opened again at another price.

`TradeXyzClient` is a `symfony-remote`: `remote:status` says how many notices there are, and the day of the last.
