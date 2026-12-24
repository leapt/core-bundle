<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Tests\DependencyInjection;

use Leapt\CoreBundle\LeaptCoreBundle;
use Leapt\CoreBundle\Twig\Extension\DatalistExtension;
use Leapt\CoreBundle\Twig\Extension\MessengerExtension;
use Leapt\CoreBundle\Twig\Extension\QrCodeExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Twig\Environment;

final class ConfigurationTest extends KernelTestCase
{
    public function testLoad(): void
    {
        // Make sure default config loads without issues
        self::bootKernel();
        self::assertSame(
            '@LeaptCore/Paginator/paginator_default_layout.html.twig',
            self::getContainer()->getParameter('leapt_core.paginator.template'),
        );
        self::assertSame(
            ['@LeaptCore/Datalist/datalist_grid_layout.html.twig'],
            self::getContainer()->getParameter('leapt_core.datalist.themes'),
        );
        self::assertInstanceOf(DatalistExtension::class, self::getContainer()->get(DatalistExtension::class));
        self::assertInstanceOf(QrCodeExtension::class, self::getContainer()->get(QrCodeExtension::class));
        self::assertInstanceOf(MessengerExtension::class, self::getContainer()->get(MessengerExtension::class));
    }

    public function testUmamiDefaults(): void
    {
        self::bootKernel();

        $expected = [
            'url'            => null,
            'website_id'     => null,
            'domains'        => null,
            'performance'    => false,
            'exclude_search' => false,
            'exclude_hash'   => false,
            'do_not_track'   => true,
        ];
        foreach ($expected as $option => $value) {
            self::assertSame($value, self::getContainer()->getParameter('leapt_core.umami.' . $option));
        }
    }

    public function testUmamiWithEnvironmentVariables(): void
    {
        $variables = [
            'UMAMI_URL'          => 'https://umami.example.com',
            'UMAMI_WEBSITE_ID'   => '00000000-0000-0000-0000-000000000000',
            'UMAMI_DOMAINS'      => 'example.com',
            'UMAMI_PERFORMANCE'  => '1',
            'UMAMI_EXCLUDE_HASH' => '0',
        ];
        $previousEnv = $_ENV;
        $_ENV = [...$_ENV, ...$variables];

        try {
            // The "umami" environment configures the bundle with environment variables, see LeaptCoreTestingKernel
            self::bootKernel(['environment' => 'umami']);
            $twig = self::getContainer()->get('twig');
            self::assertInstanceOf(Environment::class, $twig);

            self::assertSame(
                '<script defer src="https://umami.example.com/script.js" data-website-id="00000000-0000-0000-0000-000000000000" data-domains="example.com" data-performance="true" data-do-not-track="true"></script>',
                rtrim($twig->createTemplate('{{ umami_tracking_code() }}')->render()),
            );
        } finally {
            $_ENV = $previousEnv;
        }
    }

    #[DataProvider('provideDatalistThemes')]
    public function testDatalistThemes(array $configs, array $expected): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());

        $extension = (new LeaptCoreBundle())->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load($configs, $container);

        self::assertSame($expected, $container->getParameter('leapt_core.datalist.themes'));
    }

    public static function provideDatalistThemes(): iterable
    {
        $default = '@LeaptCore/Datalist/datalist_grid_layout.html.twig';

        yield 'no themes' => [[['datalist' => ['themes' => []]]], [$default]];
        yield 'default theme is prepended' => [[['datalist' => ['themes' => ['a', 'b']]]], [$default, 'a', 'b']];
        yield 'default theme position is kept' => [[['datalist' => ['themes' => ['a', $default]]]], ['a', $default]];
        yield 'several configs' => [
            [['datalist' => ['themes' => ['a']]], ['datalist' => ['themes' => ['b']]]],
            [$default, 'a', 'b'],
        ];
    }
}
