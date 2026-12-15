<?php

declare(strict_types=1);
namespace App\Http\Controllers\PublicSite;

use App\Services\{PortfolioQueryService, PortfolioSeoService};
use Illuminate\Http\Response;

final class DiscoveryController
{
    public function robots(PortfolioSeoService $seo): Response
    {
        $body = app()->environment('production')
            ? "User-agent: *\nDisallow: /admin\nSitemap: ".$seo->url('portfolio.sitemap')."\n"
            : "User-agent: *\nDisallow: /\n";
        return response($body, 200, ['Content-Type'=>'text/plain; charset=UTF-8']);
    }

    public function sitemap(PortfolioQueryService $query, PortfolioSeoService $seo): Response
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $write = static function (string $url) use ($xml): void {
            $xml->startElement('url');
            $xml->writeElement('loc', $url);
            $xml->endElement();
        };
        $write($seo->url('portfolio.home'));
        $write($seo->url('portfolio.projects.index'));
        // Match public catalogue visibility, but avoid loading media or relations.
        // This portfolio is small; cap at the protocol URL limit (including the two fixed URLs).
        foreach ($query->publishedProjects()->orderBy('id')->limit(49998)->select('slug')->cursor() as $project) {
            $write($seo->url('portfolio.projects.show', ['slug'=>$project->slug]));
        }
        $xml->endElement();
        $xml->endDocument();
        return response($xml->outputMemory(), 200, ['Content-Type'=>'application/xml; charset=UTF-8']);
    }
}
