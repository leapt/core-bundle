<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Tests\Twig\Extension;

use Leapt\CoreBundle\Datalist\DatalistFactory;
use Leapt\CoreBundle\Datalist\DatalistInterface;
use Leapt\CoreBundle\Datalist\Type\DatalistType;
use Leapt\CoreBundle\Paginator\ArrayPaginator;
use Leapt\CoreBundle\Twig\Extension\DatalistExtension;
use Leapt\CoreBundle\Twig\Extension\PaginatorExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;
use Twig\Error\RuntimeError;
use Twig\Loader\ArrayLoader;

final class ThemeTest extends TestCase
{
    private const array BLOCKS = ['datalist' => 'datalist', 'paginator' => 'paginator_widget'];

    private PaginatorExtension $paginatorExtension;

    #[DataProvider('provideThemes')]
    public function testTheme(string $tag, string $themes, string $expected): void
    {
        self::assertSame($expected, $this->render($tag, $themes));
    }

    public static function provideThemes(): iterable
    {
        foreach (array_keys(self::BLOCKS) as $tag) {
            yield $tag . ' - single theme' => [$tag, "'first'", 'first'];
            yield $tag . ' - last theme takes precedence' => [$tag, "'first' 'second'", 'second'];
            yield $tag . ' - with array' => [$tag, "with ['first', 'second']", 'second'];
            yield $tag . ' - with string' => [$tag, "with 'first'", 'first'];
            yield $tag . ' - block missing from a theme' => [$tag, "'first' 'empty'", 'first'];
            yield $tag . ' - fallback to the default theme' => [$tag, "'empty'", 'default'];
            yield $tag . ' - inherited block' => [$tag, "'first' 'child'", 'second'];
            yield $tag . ' - block calling a block of another theme' => [$tag, "'helper' 'caller'", 'helped'];
            yield $tag . ' - only' => [$tag, "with 'first' only", 'first'];
        }

        yield 'most specific block takes precedence' => ['datalist', "'specific' 'first'", 'specific'];
    }

    #[DataProvider('provideTags')]
    public function testOnlyDisablesTheDefaultTheme(string $tag): void
    {
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessageMatches('/No block found \(tried to find /');

        $this->render($tag, "with 'empty' only");
    }

    public static function provideTags(): iterable
    {
        yield 'datalist' => ['datalist'];
        yield 'paginator' => ['paginator'];
    }

    public function testThemeAndDefaultTemplateCanBeChangedAfterRendering(): void
    {
        $env = $this->createEnvironment();
        $paginator = new ArrayPaginator([1]);
        self::assertSame('default', $this->paginatorExtension->renderPaginatorWidget($env, $paginator));

        $this->paginatorExtension->setTemplate('first');
        self::assertSame('first', $this->paginatorExtension->renderPaginatorWidget($env, $paginator));

        $this->paginatorExtension->setTheme($paginator, 'second');
        self::assertSame('second', $this->paginatorExtension->renderPaginatorWidget($env, $paginator));
    }

    #[DataProvider('provideDatalistDefaultThemes')]
    public function testDatalistDefaultThemes(array $defaultThemes, string $themes, string $expected): void
    {
        self::assertSame($expected, $this->render('datalist', $themes, $defaultThemes));
    }

    public static function provideDatalistDefaultThemes(): iterable
    {
        yield 'last default theme takes precedence' => [['default', 'first', 'second'], "'empty'", 'second'];
        yield 'block missing from a default theme' => [['default', 'first', 'empty'], "'empty'", 'first'];
        yield 'local theme takes precedence' => [['default', 'first'], "'second'", 'second'];
        yield 'only ignores the default themes' => [['default', 'specific'], "with 'first' only", 'first'];
    }

    private function render(string $tag, string $themes, ?array $datalistDefaultThemes = null): string
    {
        $env = $this->createEnvironment($datalistDefaultThemes);
        $subject = 'paginator' === $tag ? new ArrayPaginator([1]) : $this->createDatalist();

        return $env
            ->createTemplate(\sprintf('{%% %1$s_theme subject %2$s %%}{{ %1$s_widget(subject) }}', $tag, $themes))
            ->render(['subject' => $subject]);
    }

    private function createDatalist(): DatalistInterface
    {
        $formBuilder = $this->createStub(FormBuilderInterface::class);
        $formBuilder->method('getForm')->willReturn($this->createStub(FormInterface::class));
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('createNamedBuilder')->willReturn($formBuilder);

        return (new DatalistFactory($formFactory, $this->createStub(RouterInterface::class)))
            ->createBuilder(DatalistType::class)
            ->getDatalist();
    }

    private function createEnvironment(?array $datalistDefaultThemes = null): Environment
    {
        $block = static fn(string $content): string => implode('', array_map(
            static fn(string $name): string => \sprintf('{%% block %s %%}%s{%% endblock %%}', $name, $content),
            self::BLOCKS,
        ));

        $requestStack = new RequestStack();
        $requestStack->push(new Request());
        $this->paginatorExtension = new PaginatorExtension('default', $requestStack);

        $env = new Environment(new ArrayLoader([
            '@LeaptCore/Datalist/datalist_grid_layout.html.twig' => $block('default'),
            'default'                                            => $block('default'),
            'first'                                              => $block('first'),
            'second'                                             => $block('second'),
            'child'                                              => "{% extends 'second' %}",
            'empty'                                              => '{% block other %}{% endblock %}',
            'helper'                                             => '{% block helper %}helped{% endblock %}',
            'caller'                                             => $block("{{ block('helper') }}"),
            'specific'                                           => '{% block _datalist_datalist %}specific{% endblock %}',
        ]));
        $env->addExtension($this->paginatorExtension);
        $env->addExtension(null === $datalistDefaultThemes
            ? new DatalistExtension($requestStack)
            : new DatalistExtension($requestStack, $datalistDefaultThemes));

        return $env;
    }
}
