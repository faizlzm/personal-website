<?php

declare(strict_types=1);
namespace App\Filament\Support;

use App\Enums\PublicationStatus;
use App\Models\{Profile, ProfileStat, SocialLink, Project, User};
use App\Services\{AdminGuard, StudioContentDefinition, StudioContentService};
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{TextColumn, IconColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Validation\ValidationException;

abstract class StudioContentResource extends Resource
{
    public static function definition(): array { return StudioContentDefinition::for(static::getModel()); }
    public static function form(Schema $schema): Schema { return StudioContentForm::build($schema, static::getModel()); }
    public static function actor(): User
    {
        $actor = Filament::auth()->user();
        abort_unless($actor instanceof User && AdminGuard::allows($actor), 403);
        return $actor;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if (static::getModel() === Profile::class) $query->whereKey(1);
        if (in_array(static::getModel(),[ProfileStat::class,SocialLink::class],true)) $query->where('profile_id',1);
        return $query;
    }

    public static function table(Table $table): Table
    {
        $d = static::definition();
        $class = static::getModel();
        $columns = [TextColumn::make($d['title'])->searchable()->sortable()->limit(75)];
        if ($class === Project::class) {
            $columns[] = TextColumn::make('category.name')->label('Category')->placeholder('Unassigned');
            $columns[] = IconColumn::make('is_featured')->boolean()->label('Featured');
        }
        if ($d['publish']) $columns[] = TextColumn::make('status')->badge()->formatStateUsing(fn($state)=>ucfirst($state instanceof PublicationStatus?$state->value:(string)$state))->color(fn($state)=>($state instanceof PublicationStatus?$state->value:$state)==='published'?'success':'gray');
        if (in_array($class,[ProfileStat::class,SocialLink::class],true)) {
            $columns[] = TextColumn::make($class===ProfileStat::class?'value':'url')->limit(60);
            $columns[] = IconColumn::make('is_visible')->boolean();
        }
        if ($class !== Profile::class) $columns[] = TextColumn::make('sort_order')->sortable();
        $columns[] = TextColumn::make('updated_at')->dateTime('d M Y, H:i')->sortable();
        $actions = [Action::make('edit')->label('Edit')->icon('heroicon-o-pencil-square')->url(fn(Model $record)=>static::getUrl('edit',['record'=>$record]))];
        if ($d['publish']) {
            $actions[] = Action::make('publish')->icon('heroicon-o-paper-airplane')->requiresConfirmation()
                ->visible(fn(Model $record)=>$record->status===PublicationStatus::Draft)
                ->action(fn(Model $record, Action $action)=>static::runAction($record,'publish',$action));
            $actions[] = Action::make('unpublish')->icon('heroicon-o-eye-slash')->requiresConfirmation()
                ->visible(fn(Model $record)=>$record->status===PublicationStatus::Published)
                ->action(fn(Model $record, Action $action)=>static::runAction($record,'unpublish',$action));
        }
        if ($class===Project::class) $actions[] = Action::make('openPublic')->label('View public')->icon('heroicon-o-arrow-top-right-on-square')
            ->visible(fn(Project $record)=>Project::published()->whereHas('category',fn($q)=>$q->published())->whereKey($record->getKey())->exists())
            ->url(fn(Project $record)=>route('portfolio.projects.show',$record->slug))->openUrlInNewTab();
        if ($d['delete']) $actions[] = Action::make('removeContent')->label($d['publish']?'Move to trash':'Delete')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
            ->modalDescription($d['publish']?'This hides the record and keeps it soft-deleted. Restore is not available in this version.':'This permanently deletes this record.')
            ->action(fn(Model $record, Action $action)=>static::runAction($record,'delete',$action));
        return $table->columns($columns)->filters($d['publish']?[SelectFilter::make('status')->options(['draft'=>'Draft','published'=>'Published status'])]:[])
            ->recordActions($actions)->defaultSort($class===Profile::class?'id':'sort_order')->paginated([10,25,50]);
    }

    private static function runAction(Model $record, string $operation, Action $action): void
    {
        $actor = static::actor();
        $class = static::getModel();
        abort_unless($record instanceof $class, 403);
        try {
            $service = app(StudioContentService::class);
            match($operation) {
                'publish'=>$service->publish($actor,$record),
                'unpublish'=>$service->unpublish($actor,$record),
                'delete'=>$service->delete($actor,$record),
            };
        } catch (ValidationException $e) {
            Notification::make()->title('Action could not be completed')->body($e->validator->errors()->first())->danger()->send();
            $action->halt();
            return;
        }
        Notification::make()->title(match($operation){'publish'=>'Content published','unpublish'=>'Moved to draft','delete'=>'Content removed'})->success()->send();
    }
}
