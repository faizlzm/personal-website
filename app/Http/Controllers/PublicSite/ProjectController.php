<?php
namespace App\Http\Controllers\PublicSite;
use App\Services\PortfolioQueryService;
use Illuminate\Http\Request;
final class ProjectController
{
    public function index(Request $request, PortfolioQueryService $query)
    {
        $category=$request->query('category');
        abort_if($category!==null && (!is_string($category)||strlen($category)>180),404);
        $categories=$query->categories();
        $projects=$query->projects();
        if ($category!==null && $category!=='') {
            $selected=$categories->firstWhere('slug',$category); abort_unless($selected,404);
            $projects->where('category_id',$selected->id);
        }
        return response()->view('portfolio.projects.index',$query->context()+['projects'=>$projects->paginate(12)->withQueryString(),'categories'=>$categories,'category'=>$category])->header('Cache-Control','no-store, private');
    }
    public function show(string $slug, PortfolioQueryService $query)
    {
        $project=$query->projects()->where('slug',$slug)->firstOrFail();
        return response()->view('portfolio.projects.show',$query->context()+compact('project'))->header('Cache-Control','no-store, private');
    }
}
