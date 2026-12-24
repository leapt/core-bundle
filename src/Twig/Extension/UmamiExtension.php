<?php

declare(strict_types=1);

namespace Leapt\CoreBundle\Twig\Extension;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class UmamiExtension extends AbstractExtension
{
    public function __construct(
        private readonly ?string $url = null,
        private readonly ?string $websiteId = null,
        private readonly ?string $domains = null,
        private readonly bool $performance = false,
        private readonly bool $excludeSearch = false,
        private readonly bool $excludeHash = false,
        private readonly bool $doNotTrack = true,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('umami_tracking_code', [$this, 'getTrackingCode'], ['is_safe' => ['html'], 'needs_environment' => true]),
        ];
    }

    public function getTrackingCode(Environment $env): string
    {
        // Environment variables can be defined but empty: both null and '' disable the tracker
        if (\in_array($this->url, [null, ''], true) || \in_array($this->websiteId, [null, ''], true)) {
            return '';
        }

        return $env->render('@LeaptCore/Umami/tracking_code.html.twig', [
            'url'            => rtrim($this->url, '/'),
            'website_id'     => $this->websiteId,
            'domains'        => $this->domains,
            'performance'    => $this->performance,
            'exclude_search' => $this->excludeSearch,
            'exclude_hash'   => $this->excludeHash,
            'do_not_track'   => $this->doNotTrack,
        ]);
    }
}
