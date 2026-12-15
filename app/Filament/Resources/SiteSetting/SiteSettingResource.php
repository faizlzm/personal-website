<?php

declare(strict_types=1);
namespace App\Filament\Resources\SiteSetting;

use App\Filament\Support\StudioMediaActions;
use App\Models\SiteSetting;
use App\Services\{PrivateMediaFiles, StudioSettingsService};
use Filament\Actions\Action;
use Filament\Forms\Components\{ColorPicker, Select, TextInput, Textarea, Toggle};
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class SiteSettingResource extends Resource
{
    protected static ?string $model=SiteSetting::class;
    protected static ?string $slug='site-settings';
    protected static ?string $navigationLabel='Site settings';
    protected static string|\UnitEnum|null $navigationGroup='Configuration';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-cog-6-tooth';
    protected static ?int $navigationSort=50;
    protected static ?string $recordTitleAttribute='site_name';

    public static function getEloquentQuery(): Builder { return parent::getEloquentQuery()->whereKey(1); }

    private static function image(string $field, string $label): Select
    {
        return Select::make($field)->label($label)->searchable()
            ->options(fn()=>StudioMediaActions::options(PrivateMediaFiles::IMAGE_MIMES))
            ->helperText('Optional. Select an existing image from Media library. Saving makes the referenced image public.');
    }

    public static function form(Schema $schema): Schema
    {
        $colors=[];
        foreach (StudioSettingsService::COLORS as $field=>$default) {
            $colors[]=ColorPicker::make($field)->required()->helperText('Warm Editorial default: '.$default);
        }
        return $schema->components([Tabs::make('Configuration')->tabs([
            Tab::make('General')->schema([
                TextInput::make('site_name')->label('Website name')->required()->maxLength(150),
                TextInput::make('brand_text')->label('Text logo')->required()->maxLength(40)->helperText('Used when no image logo is selected.'),
                TextInput::make('footer_text')->label('Footer text')->maxLength(255)->columnSpanFull()->helperText('Leave blank for the automatic copyright line.'),
            ])->columns(2),
            Tab::make('Branding')->schema([
                self::image('logo_id','Website logo'), self::image('favicon_id','Favicon'),
            ])->columns(2),
            Tab::make('SEO')->schema([
                TextInput::make('seo_title')->label('Default SEO title')->maxLength(160)->columnSpanFull(),
                Textarea::make('seo_description')->label('Meta description')->maxLength(320)->rows(3)->columnSpanFull(),
                self::image('og_image_id','Social sharing image')->columnSpanFull(),
            ])->columns(2),
            Tab::make('Appearance')->schema([
                ...$colors,
                Toggle::make('hero_animation')->label('Home animation')->helperText('Only controls the Home hero animation. Reduced-motion preference remains respected.'),
                TextInput::make('marquee_seconds')->label('Affiliation loop duration (seconds)')->integer()->minValue(12)->maxValue(60)->required()->helperText('Higher values move more slowly. Default: 24 seconds.'),
            ])->columns(2),
        ])->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('site_name')->label('Website name'),TextColumn::make('brand_text')->label('Text logo'),TextColumn::make('updated_at')->dateTime('d M Y, H:i')])
            ->recordActions([Action::make('edit')->icon('heroicon-o-pencil-square')->url(fn(SiteSetting $record)=>self::getUrl('edit',['record'=>$record]))]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListSiteSettings::route('/'),'edit'=>Pages\EditSiteSetting::route('/{record}/edit')]; }
}
