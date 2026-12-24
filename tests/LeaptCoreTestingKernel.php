<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Tests;

use Leapt\CoreBundle\LeaptCoreBundle;
use Leapt\CoreBundle\Tests\Feed\NewsFeed;
use Leapt\CoreBundle\Tests\Sitemap\FirstSitemap;
use Leapt\CoreBundle\Tests\Sitemap\SecondSitemap;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class LeaptCoreTestingKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new LeaptCoreBundle();
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'S3CRET',
            'test' => true,
            'messenger' => ['enabled' => true],
        ]);
        if ('umami' === $container->env()) {
            $container->extension('leapt_core', [
                'umami' => [
                    'url' => '%env(UMAMI_URL)%',
                    'website_id' => '%env(UMAMI_WEBSITE_ID)%',
                    'domains' => '%env(UMAMI_DOMAINS)%',
                    'performance' => '%env(bool:UMAMI_PERFORMANCE)%',
                    'exclude_hash' => '%env(bool:UMAMI_EXCLUDE_HASH)%',
                ],
            ]);
        }
        $container->services()->set('logger', NullLogger::class);
        $container->services()->set(NewsFeed::class)
            ->tag('leapt_core.feed', ['alias' => 'news']);
        $container->services()->set(FirstSitemap::class)
            ->tag('leapt_core.sitemap', ['alias' => 'first']);
        $container->services()->set(SecondSitemap::class)
            ->tag('leapt_core.sitemap', ['alias' => 'second']);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(__DIR__ . '/../config/routing_feed.php')
            ->prefix('/feed');
        $routes->import(__DIR__ . '/../config/routing_sitemap.php');
    }

    private function getConfigDir(): string
    {
        return __DIR__ . '/../var/config';
    }
}
