<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig\Extension;

use Leapt\CoreBundle\Paginator\PaginatorInterface;
use Leapt\CoreBundle\Twig\ThemeRenderer;
use Leapt\CoreBundle\Twig\TokenParser\PaginatorThemeTokenParser;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class PaginatorExtension extends AbstractExtension
{
    private ThemeRenderer $themeRenderer;

    public function __construct(string $template, private RequestStack $requestStack)
    {
        $this->themeRenderer = new ThemeRenderer([$template]);
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('paginator_widget', [$this, 'renderPaginatorWidget'], ['is_safe' => ['html'], 'needs_environment' => true]),
        ];
    }

    public function getTokenParsers(): array
    {
        return [new PaginatorThemeTokenParser()];
    }

    public function renderPaginatorWidget(Environment $env, PaginatorInterface $paginator): string
    {
        $blockName = 'paginator_widget';

        $currentRequest = $this->requestStack->getCurrentRequest();
        $route = $currentRequest->attributes->get('_route');
        $routeParams = $currentRequest->attributes->get('_route_params', []);
        $newRouteParams = array_merge($routeParams, $currentRequest->query->all());

        $context = [
            'paginator'    => $paginator,
            'route'        => $route,
            'route_params' => $newRouteParams,
        ];

        return $this->themeRenderer->renderBlock($env, $paginator, [$blockName], $context);
    }

    public function setTemplate(string $template): self
    {
        $this->themeRenderer->setDefaultThemes([$template]);

        return $this;
    }

    public function setTheme(PaginatorInterface $paginator, mixed $ressources, bool $useDefaultTheme = true): void
    {
        $this->themeRenderer->setTheme($paginator, $ressources, $useDefaultTheme);
    }
}
