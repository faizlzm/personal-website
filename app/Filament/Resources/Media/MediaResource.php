<?php

declare(strict_types=1);
namespace App\Filament\Resources\Media;

use App\Filament\Support\StudioMediaActions as Studio;
use App\Models\MediaAsset;
use App\Services\{MediaService, MediaVisibilityService, PrivateMediaFiles, StudioMediaService};
use Filament\Actions\Action;
use Filament\Forms\Components\{FileUpload, TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class MediaResource extends Resource
{
    protected static ?string $model=MediaAsset::class;
    protected static ?string $slug='media';
    protected static ?string $navigationLabel='Media library';
    protected static string|\UnitEnum|null $navigationGroup='Media & documents';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-photo';
    protected static ?int $navigationSort=40;
    protected static ?string $recordTitleAttribute='original_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('file')->label('Media file')->disk('local')->preventFilePathTampering()->storeFiles(false)->previewable(false)
                ->acceptedFileTypes(PrivateMediaFiles::ALLOWED_MIMES)->maxSize(10240)->required()->columnSpanFull()
                ->helperText(
                        'JPEG, PNG, WebP up to 5 MB; PDF up to 10 MB. '
                        . 'Images must not exceed 25 megapixels or 8000 px on the longest side. '
                        . 'Images are optimized automatically, subject to available processing memory. '
                        . 'Files are private until referenced by public content.'
                    ),
            TextInput::make('alt_text')->label('Alternative text')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('original_name')->label('File name')->searchable()->sortable()->limit(60),
            TextColumn::make('mime_type')->label('Type')->badge(),
            TextColumn::make('size_bytes')->label('Size')->formatStateUsing(fn($state)=>number_format($state/1024,1).' KB')->sortable(),
            TextColumn::make('alt_text')->label('Alt text')->limit(40)->placeholder('—'),
            TextColumn::make('access')->label('Visibility')->state(fn(MediaAsset $record)=>app(MediaVisibilityService::class)->isPublic($record)?'Public reference':'Private')->badge(),
            TextColumn::make('created_at')->dateTime('d M Y, H:i')->sortable(),
        ])->filters([SelectFilter::make('mime_type')->label('File type')->options(['image/webp'=>'WebP image','image/jpeg'=>'JPEG image','image/png'=>'PNG image','application/pdf'=>'PDF document'])])
          ->recordActions([
            Action::make('preview')->label('Open file')->icon('heroicon-o-eye')->url(fn(MediaAsset $record)=>route('portfolio.media.preview',$record->uuid))->openUrlInNewTab(),
            Action::make('editAlt')->label('Edit alt text')->icon('heroicon-o-pencil-square')->fillForm(fn(MediaAsset $record)=>['alt_text'=>$record->alt_text])->schema([TextInput::make('alt_text')->maxLength(255)])
                ->action(fn(MediaAsset $record,array $data,Action $action)=>Studio::run($action,fn()=>app(StudioMediaService::class)->updateAlt(Studio::actor(),$record,$data['alt_text']??null),'Media updated')),
            Action::make('removeMedia')->label('Delete')->color('danger')->icon('heroicon-o-trash')->requiresConfirmation()->modalDescription('Permanently remove this file only if no record references it, including drafts and trash.')
                ->action(fn(MediaAsset $record,Action $action)=>Studio::run($action,fn()=>app(MediaService::class)->delete(Studio::actor(),$record),'Media deleted')),
          ])->defaultSort('id','desc')->paginated([10,25,50]);
    }

    public static function getPages(): array { return ['index'=>Pages\ListMedia::route('/'),'create'=>Pages\UploadMedia::route('/create')]; }
}
