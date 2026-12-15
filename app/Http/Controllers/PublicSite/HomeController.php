<?php
namespace App\Http\Controllers\PublicSite;
use App\Services\PortfolioQueryService;
final class HomeController
{
    public function __invoke(PortfolioQueryService $query)
    {
        return response()->view('portfolio.home',$query->home())->header('Cache-Control','no-store, private');
    }
}
