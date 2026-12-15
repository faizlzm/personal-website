<?php

declare(strict_types=1);
namespace App\Filament\Resources\Section;
use App\Models\Section;
use App\Services\StudioSettingsService;
use Filament\Actions\Action;
use Filament\Forms\Components\{Textarea, TextInput, Toggle};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{IconColumn, TextColumn};
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
final class SectionResource extends Resource
{
    protected static ?string $model=Section::class;
    protected static ?string $slug='sections';
    protected static ?string $navigationLabel='Sections';
    protected static string|\UnitEnum|null $navigationGroup='Configuration';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-rectangle-group';
    protected static ?int $navigationSort=51;
    protected static ?string $recordTitleAttribute='key';
    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->whereIn('key',array_keys(StudioSettingsService::DEFAULT_NAV)); }
    public static function form(Schema $schema): Schema
    {
        $home=fn(?Section $record):bool=>$record?->key==='home';
        return $schema->components([
            TextInput::make('heading')->label('Heading override')->maxLength(180)->columnSpanFull()->hidden($home)->helperText('Leave blank to use the original section heading (or Profile text).'),
            Textarea::make('subtitle')->label('Subtitle override')->maxLength(2000)->rows(3)->columnSpanFull()->hidden($home),
            Toggle::make('is_visible')->label('Show section')->hidden($home)->helperText('Hiding a section also hides its navigation and section-only media. Project catalogue remains public.'),
            Toggle::make('nav_visible')->label('Show navigation icon')->hidden($home)->helperText('Only effective when the section is visible.'),
            TextInput::make('nav_label')->label('Navigation label')->maxLength(60)->helperText('Optional accessible label and desktop tooltip. Leave blank to use the default.'),
            TextInput::make('sort_order')->label('Order')->integer()->required()->minValue(1)->maxValue(1000)->hidden($home)->helperText('Smaller values appear first. Equal values follow the original record ID order.'),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('key')->label('Section')->formatStateUsing(fn(string $state)=>StudioSettingsService::DEFAULT_NAV[$state][0]??$state),
            TextColumn::make('heading')->limit(50)->placeholder('Default heading'),
            IconColumn::make('is_visible')->label('Visible')->state(fn(Section $record)=>$record->key==='home'||$record->is_visible)->boolean(),
            IconColumn::make('nav_visible')->label('In navigation')->state(fn(Section $record)=>$record->key==='home'||($record->is_visible&&$record->nav_visible))->boolean(),
            TextColumn::make('nav_label')->label('Nav label')->placeholder('Default'),TextColumn::make('sort_order')->label('Order')->sortable(),
        ])->defaultSort('sort_order')->recordActions([Action::make('edit')->icon('heroicon-o-pencil-square')->url(fn(Section $record)=>self::getUrl('edit',['record'=>$record]))]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListSections::route('/'),'edit'=>Pages\EditSection::route('/{record}/edit')]; }
}
