<?php

namespace Wexample\SymfonyRemoteTradeXyz\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteTradeXyz\Class\CorporateAction;
use Wexample\SymfonyRemoteTradeXyz\DependencyInjection\WexampleSymfonyRemoteTradeXyzExtension;
use Wexample\SymfonyRemoteTradeXyz\Service\TradeXyzClient;

class TradeXyzClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    private const string HEAD = "| Date               | Market | Event                 |\n| ------------------ | ------ | --------------------- |\n";

    /** @var list<string> */
    private array $asked = [];

    /**
     * The page as the site writes it, the latest first.
     */
    private static function page(string $table): string
    {
        return "# Corporate Actions \\[What is done of a split.]\n\nSome words.\n\n## Event notices\n\nSome more.\n\n".$table."\n\nWords | after.\n";
    }

    private function client(string $page): TradeXyzClient
    {
        return self::build(new MockHttpClient(function (string $method, string $url) use ($page): MockResponse {
            $this->asked[] = $url;

            return new MockResponse($page);
        }));
    }

    private static function build(HttpClientInterface $httpClient): TradeXyzClient
    {
        return new TradeXyzClient($httpClient, 'test/1.0', options: new ClientOptions(retries: 1, retryDelay: 0));
    }

    /**
     * @param list<CorporateAction> $actions
     *
     * @return list<string>
     */
    private static function told(array $actions): array
    {
        return array_map(static fn (CorporateAction $action): string => sprintf('%s %s %s', $action->day->format('Y-m-d H:i e'), $action->market, var_export($action->shares, true)), $actions);
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed(self::build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce(self::build(...));
        $this->assertSame('1 notices, the last for 2026-11-19.', $this->client(self::page(self::HEAD.'| November 19, 2026 | SNDK | [8-for-1 stock split](/notice) |'))->checkStatus()->message);
        $this->assertSame('No notice.', $this->client(self::page(self::HEAD))->checkStatus()->message);
    }

    public function testEachNoticeSaysItsDayItsMarketAndItsTerms(): void
    {
        $actions = $this->client(self::page(self::HEAD
            ."| December 7, 2026   | SNXX   | [1-for-8 reverse split](/consolidated-resources/corporate-actions/2026-12-07-snxx-reverse-split) |\n"
            ."| November 19, 2026  | SNDK   | [8-for-1 stock split](/consolidated-resources/corporate-actions/2026-11-19-sandisk-stock-split)  |\n"
            .'| September 28, 2026 | KIOXIA | [3-for-1 stock split](/consolidated-resources/corporate-actions/2026-09-28-kioxia-stock-split)   |'
        ))->getCorporateActions();

        $this->assertSame(['2026-09-28 00:00 UTC KIOXIA 3.0', '2026-11-19 00:00 UTC SNDK 8.0', '2026-12-07 00:00 UTC SNXX 0.125'], self::told($actions));
        $this->assertSame('8-for-1 stock split', $actions[1]->event);
        $this->assertSame('https://docs.trade.xyz/consolidated-resources/corporate-actions/2026-11-19-sandisk-stock-split', $actions[1]->notice);
        $this->assertSame(['https://docs.trade.xyz/consolidated-resources/corporate-actions.md'], $this->asked);
    }

    /**
     * @return iterable<string, array{string, float|null}>
     */
    public static function provideEvents(): iterable
    {
        yield 'three for two' => ['3-for-2 stock split', 1.5];
        yield 'words around, no link' => ['20 for 1 forward stock split (Class A)', 20.0];
        yield 'a merger' => ['[Merger with Acme: 2-for-1 exchange](/notice)', null];
        yield 'a special dividend' => ['Special dividend', null];
        yield 'for nothing' => ['0-for-1 stock split', null];
    }

    #[DataProvider('provideEvents')]
    public function testAnEventThatIsNoSplitSaysNoTerms(
        string $event,
        ?float $shares
    ): void {
        $this->assertSame($shares, $this->client(self::page(self::HEAD.'| November 19, 2026 | SNDK | '.$event.' |'))->getCorporateActions()[0]->shares);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideChangedPages(): iterable
    {
        yield 'no table' => ["# Corporate Actions\n\nMoved elsewhere.", 'No table of notices was found: the page changed.'];
        yield 'another table' => [self::page("| Market | Hours |\n| --- | --- |\n| SNDK | all day |"), 'No table of notices was found: the page changed.'];
        yield 'a day that does not read' => [self::page(self::HEAD.'| To be announced | SNDK | 8-for-1 stock split |'), 'A notice reads "To be announced | SNDK | 8-for-1 stock split": the page changed.'];
        yield 'a market left out' => [self::page(self::HEAD.'| November 19, 2026 | | 8-for-1 stock split |'), 'A notice reads "November 19, 2026 |  | 8-for-1 stock split": the page changed.'];
        yield 'a column more' => [self::page(self::HEAD.'| November 19, 2026 | SNDK | 8-for-1 stock split | done |'), 'A notice reads "November 19, 2026 | SNDK | 8-for-1 stock split | done": the page changed.'];
    }

    #[DataProvider('provideChangedPages')]
    public function testAPageThatDoesNotReadIsAFailure(
        string $page,
        string $message
    ): void {
        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage($message);
        $this->client($page)->getCorporateActions();
    }

    public function testTheExtensionBuildsItFromTheBundlesConfiguration(): void
    {
        $client = $this->buildRemoteService(new WexampleSymfonyRemoteTradeXyzExtension(), TradeXyzClient::class, ['user_agent' => 'app/2.0', 'options' => ['retries' => 4]]);

        $this->assertEquals(new ClientOptions(timeout: 30, retries: 4, retryDelay: 5), new ReflectionProperty($client, 'options')->getValue($client));
        $this->assertSame(['User-Agent' => 'app/2.0'], new ReflectionProperty($client, 'headers')->getValue($client));
    }
}
