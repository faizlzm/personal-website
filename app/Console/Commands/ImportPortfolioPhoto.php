<?php

declare(strict_types=1);
namespace App\Console\Commands;

use App\Models\{ActivityLog, MediaAsset, Profile, User};
use App\Services\{AdminGuard, MediaService, PortfolioCacheService, PortfolioWriteLock, PrivateMediaFiles};
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

final class ImportPortfolioPhoto extends Command
{
    protected $signature='portfolio:import-profile-photo {path : Local image file} {--admin= : Active administrator email} {--replace : Allow replacing existing profile photo}';
    protected $description='Import an owner-approved public profile photo into the development media library';

    public function handle(MediaService $media, PortfolioWriteLock $lock, PortfolioCacheService $cache, PrivateMediaFiles $files): int
    {
        if (!app()->environment('local')) { $this->error('This helper is only for APP_ENV=local.'); return self::FAILURE; }
        $email=$this->option('admin') ?: $this->ask('Active administrator email');
        $actor=User::where('email',$email)->first();
        if (!AdminGuard::allows($actor)) { $this->error('Active administrator not found.'); return self::FAILURE; }
        $profile=Profile::findOrFail(1);
        if ($profile->profile_photo_id && !$this->option('replace')) { $this->error('Profile photo already exists. Use --replace only if intended.'); return self::FAILURE; }
        $path=realpath($this->argument('path'));
        if (!$path || !is_file($path) || !is_readable($path) || !in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),['jpg','jpeg','png','webp'],true)) { $this->error('Provide a readable JPG, PNG or WebP file.'); return self::FAILURE; }
        if (!$this->confirm('Attach this image to the PUBLIC profile in the configured development database?')) return self::FAILURE;
        $asset=$media->upload($actor,new UploadedFile($path,basename($path),null,UPLOAD_ERR_OK,true),$profile->full_name);
        $lock->run(function() use($actor,$asset,$cache,$files){
            AdminGuard::authorize($actor);
            $profile=Profile::lockForUpdate()->findOrFail(1);
            if ($profile->profile_photo_id && !$this->option('replace')) throw new \RuntimeException('Photo already attached; the newly uploaded asset remains unlinked.');
            $current=MediaAsset::findOrFail($asset->id);
            if (!$files->available($current,PrivateMediaFiles::IMAGE_MIMES)) throw new \RuntimeException('Uploaded image is not available.');
            $profile->fill(['profile_photo_id'=>$current->id,'photo_position_x'=>50,'photo_position_y'=>57])->save();
            ActivityLog::create(['user_id'=>$actor->id,'action'=>'set_profile_photo','subject_type'=>$profile->getMorphClass(),'subject_id'=>$profile->id]);
            $cache->invalidate();
        });
        $this->info('Public profile photo attached. Previous media, if any, was not deleted.');
        return self::SUCCESS;
    }
}
