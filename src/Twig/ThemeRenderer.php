<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig;

use Twig\BlockChain;
use Twig\Environment;

/**
 * Renders the blocks of themable objects (datalists & paginators), following the same rules as Symfony form themes:
 * the last theme takes precedence, and the default themes are used for the blocks the other themes don't define.
 *
 * @internal
 */
final class ThemeRenderer
{
    /**
     * @var \WeakMap<object, array{array, bool}>
     */
    private \WeakMap $themes;

    /**
     * @var \WeakMap<object, BlockChain>
     */
    private \WeakMap $chains;

    private ?Environment $env = null;

    /**
     * @param string[] $defaultThemes
     */
    public function __construct(private array $defaultThemes)
    {
        $this->themes = new \WeakMap();
        $this->chains = new \WeakMap();
    }

    /**
     * @param string[] $defaultThemes
     */
    public function setDefaultThemes(array $defaultThemes): void
    {
        $this->defaultThemes = $defaultThemes;
        $this->chains = new \WeakMap();
    }

    public function setTheme(object $subject, mixed $themes, bool $useDefaultTheme): void
    {
        $this->themes[$subject] = [\is_array($themes) ? $themes : [$themes], $useDefaultTheme];
        unset($this->chains[$subject]);
    }

    /**
     * @param string[] $blockNames Candidate block names, from the most specific to the most generic one
     */
    public function renderBlock(Environment $env, object $subject, array $blockNames, array $context): string
    {
        $chain = $this->getChain($env, $subject);
        foreach ($blockNames as $blockName) {
            if ($chain->hasBlock($blockName, $context)) {
                return $chain->renderBlock($blockName, $context);
            }
        }

        throw new \Exception(\sprintf('No block found (tried to find %s)', implode(',', $blockNames)));
    }

    private function getChain(Environment $env, object $subject): BlockChain
    {
        // A chain can only be used with the environment it was built for
        if ($env !== $this->env) {
            $this->env = $env;
            $this->chains = new \WeakMap();
        }

        if (isset($this->chains[$subject])) {
            return $this->chains[$subject];
        }

        [$themes, $useDefaultTheme] = $this->themes[$subject] ?? [[], true];
        if ($useDefaultTheme) {
            $themes = [...$this->defaultThemes, ...$themes];
        }

        return $this->chains[$subject] = new BlockChain($env, array_reverse($themes));
    }
}
