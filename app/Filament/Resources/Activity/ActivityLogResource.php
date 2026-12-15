<?php

declare(strict_types=1);
namespace App\Filament\Resources\Activity;

use App\Models\ActivityLog;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;
    protected static ?string $slug = 'activity-log';
    protected static ?string $navigationLabel = 'Activity log';
    protected static string|\UnitEnum|null $navigationGroup = 'Workspace';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select(['id','user_id','action','subject_type','subject_id','created_at']);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->dateTime('d M Y, H:i')->sortable(),
            TextColumn::make('user.name')->label('Administrator')->placeholder('Former administrator'),
            TextColumn::make('action')->formatStateUsing(fn($state)=>str($state)->replace('_',' ')->title()->toString()),
            TextColumn::make('subject_type')->label('Content')->formatStateUsing(fn($state)=>class_basename($state)),
            TextColumn::make('subject_id')->label('Record ID'),
        ])->defaultSort('id','desc')->paginated([10,25,50]);
    }

    public static function getPages(): array { return ['index'=>Pages\ListActivity::route('/')]; }
}
