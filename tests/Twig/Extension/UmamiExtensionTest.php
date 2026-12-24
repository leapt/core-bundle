<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Tests\Twig\Extension;

use Leapt\CoreBundle\Twig\Extension\UmamiExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

final class UmamiExtensionTest extends TestCase
{
    private const string URL = 'https://umami.example.com';
    private const string WEBSITE_ID = '00000000-0000-0000-0000-000000000000';

    #[DataProvider('provideDisabledConfigurations')]
    public function testNothingIsRenderedWhenDisabled(UmamiExtension $extension): void
    {
        self::assertSame('', $this->render($extension));
    }

    public static function provideDisabledConfigurations(): iterable
    {
        yield 'nothing configured' => [new UmamiExtension()];
        yield 'empty strings' => [new UmamiExtension('', '')];
        yield 'null url' => [new UmamiExtension(null, self::WEBSITE_ID)];
        yield 'empty url' => [new UmamiExtension('', self::WEBSITE_ID)];
        yield 'null website id' => [new UmamiExtension(self::URL, null)];
        yield 'empty website id' => [new UmamiExtension(self::URL, '')];
    }

    public function testMinimalConfiguration(): void
    {
        self::assertSame(
            '<script defer src="https://umami.example.com/script.js" data-website-id="00000000-0000-0000-0000-000000000000" data-do-not-track="true"></script>',
            rtrim($this->render(new UmamiExtension(self::URL . '/', self::WEBSITE_ID, ''))),
        );
    }

    public function testDoNotTrackCanBeDisabled(): void
    {
        self::assertSame(
            '<script defer src="https://umami.example.com/script.js" data-website-id="00000000-0000-0000-0000-000000000000"></script>',
            rtrim($this->render(new UmamiExtension(self::URL, self::WEBSITE_ID, doNotTrack: false))),
        );
    }

    public function testAllOptions(): void
    {
        $extension = new UmamiExtension(
            url: self::URL,
            websiteId: self::WEBSITE_ID,
            domains: 'example.com,www.example.com',
            performance: true,
            excludeSearch: true,
            excludeHash: true,
            doNotTrack: true,
        );

        self::assertSame(
            '<script defer src="https://umami.example.com/script.js" data-website-id="00000000-0000-0000-0000-000000000000" data-domains="example.com,www.example.com" data-performance="true" data-exclude-search="true" data-exclude-hash="true" data-do-not-track="true"></script>',
            rtrim($this->render($extension)),
        );
    }

    public function testValuesAreEscaped(): void
    {
        $html = $this->render(new UmamiExtension(self::URL, '"><script>alert(1)</script>'));

        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('data-website-id="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
    }

    private function render(UmamiExtension $extension): string
    {
        $filesystemLoader = new FilesystemLoader();
        $filesystemLoader->addPath(__DIR__ . '/../../../templates', 'LeaptCore');
        $env = new Environment(new ChainLoader([
            new ArrayLoader(['index.html.twig' => '{{ umami_tracking_code() }}']),
            $filesystemLoader,
        ]), ['strict_variables' => true]);
        $env->addExtension($extension);

        return $env->render('index.html.twig');
    }
}
