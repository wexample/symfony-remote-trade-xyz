<?php

namespace Wexample\SymfonyRemoteTradeXyz\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteTradeXyz\Class\CorporateAction;
use Wexample\SymfonyRemoteTradeXyz\Helper\NoticeHelper;

/**
 * What trade.xyz, which runs the `xyz:` markets of Hyperliquid, publishes of
 * them on its site and Hyperliquid's API does not tell: the splits and the
 * other events of a share it closes a market for. No key.
 */
class TradeXyzClient extends AbstractHttpRemote
{
    public const string KEY = 'trade_xyz';

    public const string DEFAULT_URL = 'https://docs.trade.xyz';

    /** The page as the site gives it to a program. */
    private const string CORPORATE_ACTIONS = '/consolidated-resources/corporate-actions.md';

    public function __construct(
        HttpClientInterface $httpClient,
        string $userAgent,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 30, retries: 3, retryDelay: 5),
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent]);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'trade.xyz';
    }

    protected function probe(): RemoteStatus
    {
        $actions = $this->getCorporateActions();

        return RemoteStatus::up([] === $actions ? 'No notice.' : sprintf('%d notices, the last for %s.', count($actions), array_last($actions)->day->format('Y-m-d')));
    }

    /**
     * Every event it has a notice for, those to come and the past ones alike.
     *
     * @return list<CorporateAction> by day, oldest first
     *
     * @throws RemoteException
     */
    public function getCorporateActions(): array
    {
        return NoticeHelper::read($this->request('GET', $this->url.self::CORPORATE_ACTIONS), $this->url);
    }
}
