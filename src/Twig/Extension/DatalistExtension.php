<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig\Extension;

use Leapt\CoreBundle\Datalist\Action\DatalistActionInterface;
use Leapt\CoreBundle\Datalist\Action\Type\ActionTypeInterface;
use Leapt\CoreBundle\Datalist\DatalistInterface;
use Leapt\CoreBundle\Datalist\Field\DatalistFieldInterface;
use Leapt\CoreBundle\Datalist\Filter\DatalistFilterInterface;
use Leapt\CoreBundle\Datalist\Type\DatalistTypeInterface;
use Leapt\CoreBundle\Datalist\ViewContext;
use Leapt\CoreBundle\Twig\ThemeRenderer;
use Leapt\CoreBundle\Twig\TokenParser\DatalistThemeTokenParser;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class DatalistExtension extends AbstractExtension
{
    private const string DEFAULT_THEME = '@LeaptCore/Datalist/datalist_grid_layout.html.twig';

    private ThemeRenderer $themeRenderer;

    /**
     * @param string[] $defaultThemes Themes applied to all the datalists, the last one takes precedence
     */
    public function __construct(private RequestStack $requestStack, array $defaultThemes = [self::DEFAULT_THEME])
    {
        $this->themeRenderer = new ThemeRenderer($defaultThemes);
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('datalist_widget', [$this, 'renderDatalistWidget'], ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('datalist_field', [$this, 'renderDatalistField'], ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('datalist_search', [$this, 'renderDatalistSearch'], ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('datalist_filters', [$this, 'renderDatalistFilters'], ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('datalist_filter', [$this, 'renderDatalistFilter'], ['is_safe' => ['html'], 'needs_environment' => true]),
            new TwigFunction('datalist_action', [$this, 'renderDatalistAction'], ['is_safe' => ['html'], 'needs_environment' => true]),
        ];
    }

    public function getTokenParsers(): array
    {
        return [new DatalistThemeTokenParser()];
    }

    public function renderDatalistWidget(Environment $env, DatalistInterface $datalist): string
    {
        $blockNames = [
            '_' . $datalist->getType()->getBlockName() . '_datalist',
            $datalist->getType()->getBlockName(),
            'datalist',
        ];

        $viewContext = new ViewContext();
        \assert($datalist->getType() instanceof DatalistTypeInterface);
        $datalist->getType()->buildViewContext($viewContext, $datalist, $datalist->getOptions());

        return $this->themeRenderer->renderBlock($env, $datalist, $blockNames, $viewContext->all());
    }

    public function renderDatalistField(Environment $env, DatalistFieldInterface $field, mixed $row): string
    {
        $blockNames = [
            '_' . $field->getDatalist()->getType()->getBlockName() . '_' . $field->getName() . '_field',
            $field->getType()->getBlockName() . '_field',
        ];

        $viewContext = new ViewContext();
        $field->getType()->buildViewContext($viewContext, $field, $row, $field->getOptions());

        return $this->themeRenderer->renderBlock($env, $field->getDatalist(), $blockNames, $viewContext->all());
    }

    public function renderDatalistSearch(Environment $env, DatalistInterface $datalist): string
    {
        $blockNames = [
            '_' . $datalist->getType()->getBlockName() . '_search',
            'datalist_search',
        ];

        return $this->themeRenderer->renderBlock($env, $datalist, $blockNames, [
            'form'               => $datalist->getSearchForm()->createView(),
            'placeholder'        => $datalist->getOption('search_placeholder'),
            'submit'             => $datalist->getOption('search_submit'),
            'translation_domain' => $datalist->getOption('translation_domain'),
        ]);
    }

    public function renderDatalistFilters(Environment $env, DatalistInterface $datalist): string
    {
        $blockNames = [
            '_' . $datalist->getType()->getBlockName() . '_filters',
            '_' . $datalist->getName() . '_filters',
            'datalist_filters',
        ];

        return $this->themeRenderer->renderBlock($env, $datalist, $blockNames, [
            'filters'   => $datalist->getFilters(),
            'datalist'  => $datalist,
            'submit'    => $datalist->getOption('filter_submit'),
            'reset'     => $datalist->getOption('filter_reset'),
            'url'       => $this->requestStack->getCurrentRequest()->getPathInfo(),
        ]);
    }

    public function renderDatalistFilter(Environment $env, DatalistFilterInterface $filter): string
    {
        $blockNames = [
            '_' . $filter->getDatalist()->getName() . '_' . $filter->getName() . '_filter',
            $filter->getType()->getBlockName() . '_filter',
        ];
        $childForm = $filter->getDatalist()->getFilterForm()->get($filter->getName());

        return $this->themeRenderer->renderBlock($env, $filter->getDatalist(), $blockNames, [
            'form'     => $childForm->createView(),
            'filter'   => $filter,
            'datalist' => $filter->getDatalist(),
        ]);
    }

    public function renderDatalistAction(Environment $env, DatalistActionInterface $action, mixed $item): string
    {
        $blockNames = [
            '_' . $action->getDatalist()->getName() . '_' . $action->getName() . '_action',
            $action->getType()->getBlockName() . '_action',
        ];

        $viewContext = new ViewContext();
        \assert($action->getType() instanceof ActionTypeInterface);
        $action->getType()->buildViewContext($viewContext, $action, $item, $action->getOptions());

        return $this->themeRenderer->renderBlock(
            $env,
            $action->getDatalist(),
            $blockNames,
            $viewContext->all(),
        );
    }

    public function setTheme(DatalistInterface $datalist, mixed $ressources, bool $useDefaultTheme = true): void
    {
        $this->themeRenderer->setTheme($datalist, $ressources, $useDefaultTheme);
    }
}
