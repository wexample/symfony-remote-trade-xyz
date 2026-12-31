<?php

namespace Wexample\SymfonyRemoteTradeXyz\Helper;

use DateTimeImmutable;
use DateTimeZone;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemoteTradeXyz\Class\CorporateAction;
use Wexample\SymfonyRemoteTradeXyz\Service\TradeXyzClient;

/**
 * Reads the notices as trade.xyz lists them, a table written in markdown:
 *
 *     | Date              | Market | Event                          |
 *     | ----------------- | ------ | ------------------------------ |
 *     | November 19, 2026 | SNDK   | [8-for-1 stock split](/notice) |
 */
final class NoticeHelper
{
    private const array COLUMNS = ['date', 'market', 'event'];

    /** `8-for-1 stock split`, `1-for-8 reverse split`: so many shares for so many. */
    private const string SPLIT = '/^(?<given>\d+(?:\.\d+)?)[\s-]+for[\s-]+(?<held>\d+(?:\.\d+)?)\b.*\bsplit\b/i';

    private const string LINK = '/^\[(?<text>.+)\]\((?<link>[^()\s]+)\)$/';

    /**
     * @param string $url the site's, before the address of a notice
     *
     * @return list<CorporateAction> by day, oldest first
     *
     * @throws RemoteException when the table is not there, or a notice does not read: the page changed
     */
    public static function read(
        string $page,
        string $url
    ): array {
        $rows = null;

        foreach (explode("\n", $page) as $line) {
            $line = trim($line);

            if (! str_starts_with($line, '|')) {
                if (null !== $rows) {
                    break;
                }

                continue;
            }

            $cells = array_map(trim(...), explode('|', trim($line, '|')));

            if (null === $rows) {
                $rows = self::COLUMNS === array_map(strtolower(...), $cells) ? [] : null;
            } elseif (1 !== preg_match('/^[-:|\s]+$/', $line)) {
                $rows[] = self::readRow($cells, $url);
            }
        }

        if (null === $rows) {
            throw new RemoteException(TradeXyzClient::KEY, 'No table of notices was found: the page changed.');
        }

        usort($rows, static fn (CorporateAction $a, CorporateAction $b): int => $a->day <=> $b->day);

        return $rows;
    }

    /**
     * @param list<string> $cells
     */
    private static function readRow(
        array $cells,
        string $url
    ): CorporateAction {
        $day = 3 === count($cells) ? DateTimeImmutable::createFromFormat('!F j, Y', $cells[0], new DateTimeZone('UTC')) : false;

        if (false === $day || '' === $cells[1] || '' === $cells[2]) {
            throw new RemoteException(TradeXyzClient::KEY, sprintf('A notice reads "%s": the page changed.', implode(' | ', $cells)));
        }

        $linked = 1 === preg_match(self::LINK, $cells[2], $link);
        $event = $linked ? $link['text'] : $cells[2];

        return new CorporateAction(
            $day,
            $cells[1],
            $event,
            self::sharesOf($event),
            $linked ? (str_starts_with($link['link'], '/') ? $url : '').$link['link'] : null,
        );
    }

    /**
     * How many shares one becomes, by what the event is called; null when it is called otherwise.
     */
    private static function sharesOf(string $event): ?float
    {
        if (1 !== preg_match(self::SPLIT, $event, $match)) {
            return null;
        }

        return (float) $match['given'] > 0 && (float) $match['held'] > 0 ? (float) $match['given'] / (float) $match['held'] : null;
    }
}
