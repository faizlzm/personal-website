<?php

declare(strict_types=1);
namespace App\Services;

/** Canonical URLs use the configured public origin, never a supplied Host header. */
final class PortfolioSeoService
{
    public function url(string $name, array $parameters = []): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        if (!filter_var($base, FILTER_VALIDATE_URL) || !is_array($parts)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !empty($parts['path'])) {
            throw new \LogicException('APP_URL must be the public HTTP(S) origin without a path.');
        }
        return $base.'/'.ltrim(route($name, $parameters, false), '/');
    }

    public function catalogue(?string $category, int $page): string
    {
        $parameters = [];
        if ($category !== null && $category !== '') $parameters['category'] = $category;
        if ($page > 1) $parameters['page'] = $page;
        return $this->url('portfolio.projects.index', $parameters);
    }
}
