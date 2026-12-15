<?php

declare(strict_types=1);
namespace App\Filament\Support;

use App\Models\{MediaAsset, Technology};
use App\Services\{StudioContentDefinition, PrivateMediaFiles};
use Filament\Forms\Components\{DatePicker, Select, Textarea, TextInput, Toggle};
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

final class StudioContentForm
{
    public static function build(Schema $schema, string $model): Schema
    {
        $tabs = [];
        foreach (StudioContentDefinition::for($model)['tabs'] as $label=>$fields) {
            $tabs[] = Tab::make($label)->schema(array_map(self::component(...), $fields))->columns(2);
        }
        return $schema->components(count($tabs) === 1
            ? array_map(self::component(...), StudioContentDefinition::fields($model))
            : [Tabs::make('Content')->tabs($tabs)->columnSpanFull()]);
    }

    private static function component(array $field)
    {
        [$name,$type,$limit,$required] = $field;
        $component = match($type) {
            'text'=>TextInput::make($name)->maxLength($limit),
            'area'=>Textarea::make($name)->maxLength($limit)->rows(5)->columnSpanFull(),
            'url'=>TextInput::make($name)->url()->maxLength(2048)->columnSpanFull(),
            'email'=>TextInput::make($name)->email()->maxLength($limit),
            'int'=>TextInput::make($name)->integer()->minValue($name==='project_year'?1900:0)->maxValue($limit)->default($name==='sort_order'?0:(in_array($name,['photo_position_x','photo_position_y'],true)?50:null)),
            'decimal'=>TextInput::make($name)->numeric()->minValue(0)->maxValue($limit)->step(0.01),
            'bool'=>Toggle::make($name)->default($limit),
            'date'=>DatePicker::make($name)->format('Y-m-d'),
            'precision'=>Select::make($name)->options(['year'=>'Year','month'=>'Month','day'=>'Day']),
            'ref'=>Select::make($name)->label('Category')->searchable()->options(fn()=>('App\\Models\\'.$limit)::query()->orderBy('name')->pluck('name','id')->all()),
            'multi'=>Select::make($name)->label('Technologies')->multiple()->searchable()->options(fn()=>Technology::query()->orderBy('name')->pluck('name','id')->all())->default([])->columnSpanFull(),
            'media'=>Select::make($name)->searchable()->options(fn()=>self::mediaOptions($limit))->label(match($name){'profile_photo_id'=>'Profile photo','cover_id'=>'Cover image','logo_id'=>'Logo','icon_id'=>'Technology icon','thumbnail_id'=>'Thumbnail','document_id'=>'Certificate file',default=>$name})->helperText('Upload files in Media library first.')->columnSpanFull(),
        };
        if ($required || in_array($name,['sort_order','photo_position_x','photo_position_y'],true)) $component->required();
        if (in_array($name,['photo_position_x','photo_position_y'],true)) $component->helperText('Image alignment, 0–100%. 50 is centered.');
        if ($name === 'show_credential_id') $component->helperText('Off by default; enable only if this ID may be made public.');
        if ($name === 'is_featured') $component->helperText('Maximum six published featured projects.');
        return $component;
    }

    private static function mediaOptions(string $kind): array
    {
        $mimes = $kind==='image'?PrivateMediaFiles::IMAGE_MIMES:PrivateMediaFiles::ALLOWED_MIMES;
        $files = app(PrivateMediaFiles::class);
        return MediaAsset::query()->whereIn('mime_type',$mimes)->orderBy('original_name')->get()
            ->filter(fn($asset)=>$files->available($asset,$mimes))
            ->mapWithKeys(fn($asset)=>[$asset->id=>$asset->original_name.' (#'.$asset->id.')'])->all();
    }
}
