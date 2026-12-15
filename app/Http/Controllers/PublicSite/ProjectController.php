<?php
namespace App\Http\Controllers\PublicSite;
use App\Services\{PortfolioQueryService, PortfolioSeoService};
use Illuminate\Http\Request;
final class ProjectController
{
    public function index(Request $request, PortfolioQueryService $query, PortfolioSeoService $seo)
    {
        $category=$request->query('category');
        abort_if($category!==null && (!is_string($category)||strlen($category)>180),404);
        $categories=$query->categories();
        $projects=$query->projects();
        if ($category!==null && $category!=='') {
            $selected=$categories->firstWhere('slug',$category); abort_unless($selected,404);
            $projects->where('category_id',$selected->id);
        }
        $page = $request->query('page');
        abort_if($page !== null && (!is_string($page) || filter_var($page, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]) === false),404);
        $results = $projects->paginate(12, ['*'], 'page', $page === null ? 1 : (int) $page)
            ->appends($category !== null && $category !== '' ? ['category'=>$category] : []);
        abort_if($results->currentPage() > $results->lastPage(),404);
        return response()->view('portfolio.projects.index',$query->context()+['projects'=>$results,'categories'=>$categories,'category'=>$category,'catalogueCanonical'=>$seo->catalogue($category,$results->currentPage())])->header('Cache-Control','no-store, private');
    }
    public function show(string $slug, PortfolioQueryService $query)
    {
        $project=$query->projects()->where('slug',$slug)->firstOrFail();
        return response()->view('portfolio.projects.show',$query->context()+compact('project'))->header('Cache-Control','no-store, private');
    }
}
