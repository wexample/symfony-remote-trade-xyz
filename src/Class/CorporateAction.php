<?php

namespace Wexample\SymfonyRemoteTradeXyz\Class;

use DateTimeImmutable;

/**
 * What a company does of its share that trade.xyz has to change its market
 * for: it closes every position there, then opens it again on the new terms.
 */
final readonly class CorporateAction
{
    /**
     * @param DateTimeImmutable $day    the last day its market is traded on the share as it was, at midnight UTC
     * @param string            $market as trade.xyz names it: `SNDK`
     * @param string            $event  as it words it: `8-for-1 stock split`
     * @param float|null        $shares how many shares one becomes: 8, or 0.125 when eight become one; null when the event is no split
     * @param string|null       $notice where its notice is read
     */
    public function __construct(
        public DateTimeImmutable $day,
        public string $market,
        public string $event,
        public ?float $shares,
        public ?string $notice = null,
    ) {
    }
}
