<?php

declare(strict_types=1);
namespace App\Filament\Resources\Resume;
use App\Filament\Support\StudioMediaActions as Studio;
use App\Models\{Resume, SiteSetting};
use App\Services\{ResumeService, StudioMediaService};
use Filament\Actions\Action;
use Filament\Forms\Components\{DatePicker, Select, TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{IconColumn, TextColumn};
use Filament\Tables\Table;
final class ResumeResource extends Resource
{
    protected static ?string $model=Resume::class;
    protected static ?string $slug='resumes';
    protected static ?string $navigationLabel='Resume / CV';
    protected static string|\UnitEnum|null $navigationGroup='Media & documents';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-document-text';
    protected static ?int $navigationSort=41;
    protected static ?string $recordTitleAttribute='version';
    public static function active(Resume $record): bool { return (int)SiteSetting::findOrFail(1)->active_resume_id === (int)$record->getKey(); }
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('version')->required()->maxLength(80)->placeholder('e.g. 2026-12'),
            DatePicker::make('issued_on')->label('Issue date')->format('Y-m-d'),
            Select::make('file_id')->label('CV PDF')->options(fn()=>Studio::options(['application/pdf']))->searchable()->required()->columnSpanFull()->helperText('Upload a PDF in Media library first. A new version is not activated automatically.'),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('version')->searchable()->sortable(),TextColumn::make('file.original_name')->label('PDF file'),
            TextColumn::make('issued_on')->date('d M Y')->placeholder('—'),IconColumn::make('active')->state(fn(Resume $record)=>self::active($record))->boolean(),
            TextColumn::make('created_at')->dateTime('d M Y, H:i'),
        ])->recordActions([
            Action::make('preview')->label('Download PDF')->url(fn(Resume $record)=>route('portfolio.media.preview',$record->file->uuid))->openUrlInNewTab(),
            Action::make('activate')->color('success')->visible(fn(Resume $record)=>!self::active($record))->requiresConfirmation()->modalDescription('This makes the selected CV public and replaces the previously active version.')
                ->action(fn(Resume $record,Action $action)=>Studio::run($action,fn()=>app(ResumeService::class)->activate(Studio::actor(),$record),'CV activated')),
            Action::make('deactivate')->visible(fn(Resume $record)=>self::active($record))->requiresConfirmation()->action(fn(Resume $record,Action $action)=>Studio::run($action,fn()=>app(StudioMediaService::class)->deactivateResume(Studio::actor(),$record),'CV deactivated')),
            Action::make('removeVersion')->label('Delete version')->color('danger')->visible(fn(Resume $record)=>!self::active($record))->requiresConfirmation()->modalDescription('Remove the inactive version, not the PDF itself.')
                ->action(fn(Resume $record,Action $action)=>Studio::run($action,fn()=>app(StudioMediaService::class)->deleteResume(Studio::actor(),$record),'CV version removed')),
        ])->defaultSort('id','desc')->paginated([10,25,50]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListResumes::route('/'),'create'=>Pages\CreateResume::route('/create')]; }
}
