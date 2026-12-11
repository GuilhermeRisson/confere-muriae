<?php

namespace App\Filament\Resources\Auditoria;

use App\Filament\Resources\Auditoria\Pages\ListRegistrosAuditoria;
use App\Models\RegistroAuditoria;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Só leitura: o registro de auditoria não se edita nem se apaga. */
class RegistroAuditoriaResource extends Resource
{
    protected static ?string $model = RegistroAuditoria::class;

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'auditoria';

    protected static ?string $navigationLabel = 'Auditoria';

    protected static ?string $slug = 'auditoria';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('criado_em', 'desc')
            ->columns([
                TextColumn::make('criado_em')->label('Quando')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('acao')->label('Ação')->badge()->searchable(),
                TextColumn::make('ator')->label('Quem')->searchable(),
                TextColumn::make('alvo_tipo')->label('Alvo'),
                TextColumn::make('alvo_id')->label('ID')->limit(12)->searchable(),
                TextColumn::make('motivo')->wrap()->placeholder('—'),
                TextColumn::make('ip')->label('IP')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('acao')->label('Ação')
                    ->options(fn () => RegistroAuditoria::query()->distinct()->orderBy('acao')->pluck('acao', 'acao')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRegistrosAuditoria::route('/')];
    }
}
