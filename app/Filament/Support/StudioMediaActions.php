<?php

declare(strict_types=1);
namespace App\Filament\Support;

use App\Enums\PublicationStatus;
use App\Models\{Achievement, MediaAsset, Project, User};
use App\Services\{AdminGuard, PrivateMediaFiles, StudioMediaService};
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\{Repeater, Select, TextInput};
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

final class StudioMediaActions
{
    public static function actor(): User
    {
        $actor=Filament::auth()->user();
        abort_unless($actor instanceof User && AdminGuard::allows($actor),403);
        return $actor;
    }

    public static function options(array $mimes): array
    {
        self::actor();
        $files=app(PrivateMediaFiles::class);
        return MediaAsset::query()->whereIn('mime_type',$mimes)->orderBy('original_name')->get()
            ->filter(fn(MediaAsset $asset)=>$files->available($asset,$mimes))
            ->mapWithKeys(fn(MediaAsset $asset)=>[$asset->id=>$asset->original_name.' (#'.$asset->id.')'])->all();
    }

    public static function run(Action $action, callable $operation, string $message): void
    {
        try { $operation(); }
        catch (ValidationException $e) {
            Notification::make()->title('Action could not be completed')->body($e->validator->errors()->first())->danger()->send();
            $action->halt();
            return;
        }
        Notification::make()->title($message)->success()->send();
    }

    public static function gallery(Project|Achievement $parent): Action
    {
        $project=$parent instanceof Project;
        return Action::make('manageGallery')->label($project?'Manage gallery':'Manage evidence')->icon('heroicon-o-photo')
            ->visible(fn()=> $parent->status === PublicationStatus::Draft)
            ->modalDescription('Draft only. Upload files in Media library first. Drag to reorder. Saving this dialog does not save unsaved changes in the main form.')
            ->fillForm(function () use ($parent,$project) {
                self::actor();
                $relation=$project?$parent->gallery():$parent->evidence();
                return ['items'=>$relation->orderBy('sort_order')->orderBy('id')->get(['media_id','label','caption'])->toArray()];
            })
            ->schema([Repeater::make('items')->label($project?'Screenshots':'Evidence files')->defaultItems(0)->maxItems(20)
                ->schema([
                    Select::make('media_id')->label('Media file')->searchable()->options(fn()=>self::options($project?PrivateMediaFiles::IMAGE_MIMES:PrivateMediaFiles::ALLOWED_MIMES))->required(),
                    TextInput::make('label')->maxLength(150),TextInput::make('caption')->maxLength(500),
                ])->columnSpanFull()])
            ->action(fn(array $data,Action $action)=>self::run($action,fn()=>app(StudioMediaService::class)->replaceGallery(self::actor(),$parent,$data['items']??[]),'Media references saved'));
    }
}
