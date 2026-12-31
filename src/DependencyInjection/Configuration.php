<?php

namespace Wexample\SymfonyRemoteTradeXyz\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteTradeXyz\Service\TradeXyzClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_trade_xyz');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('url')->defaultValue(TradeXyzClient::DEFAULT_URL)->info('Where its site is.')->end()
                ->scalarNode('user_agent')->defaultValue('generic-research-client')->info('Who asks, as the source reads it.')->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 30, retries: 3, retryDelay: 5));

        return $treeBuilder;
    }
}
