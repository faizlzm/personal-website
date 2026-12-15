<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Models\{MediaAsset, User};
use App\Services\{AdminGuard, MediaVisibilityService, PrivateMediaFiles, ResumeService};
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaController
{
    public function __construct(private MediaVisibilityService $visibility, private PrivateMediaFiles $files, private ResumeService $resumes) {}

    public function show(string $uuid): StreamedResponse
    {
        $asset=MediaAsset::where('uuid',$uuid)->firstOrFail();
        abort_unless($this->visibility->isPublic($asset),404);
        return $this->serve($asset,false);
    }
    public function thumbnail(string $uuid): StreamedResponse
    {
        $asset=MediaAsset::where('uuid',$uuid)->firstOrFail();
        abort_unless($this->visibility->isPublic($asset),404);
        return $this->serve($asset,true);
    }
    public function preview(Request $request,string $uuid): StreamedResponse
    {
        $actor=$request->user();
        abort_unless($actor instanceof User && AdminGuard::allows($actor),403);
        return $this->serve(MediaAsset::where('uuid',$uuid)->firstOrFail(),false);
    }
    public function cv(): StreamedResponse
    {
        $asset=$this->resumes->activeFile(); abort_if($asset===null,404);
        return $this->serve($asset,false,'CV.pdf');
    }
    private function serve(MediaAsset $asset,bool $thumb,?string $name=null): StreamedResponse
    {
        abort_unless($this->files->validPath($asset,$thumb),404);
        $disk=$this->files->disk(); $path=$thumb?$asset->thumbnail_path:$asset->path;
        abort_unless($disk->exists($path),404);
        $mime=$thumb?'image/webp':$asset->mime_type;
        $headers=['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store, max-age=0','Content-Security-Policy'=>"default-src 'none'; sandbox",'X-Robots-Tag'=>'noindex'];
        $name ??= basename($path);
        return $mime==='application/pdf' ? $disk->download($path,$name,$headers) : $disk->response($path,$name,$headers,'inline');
    }
}
