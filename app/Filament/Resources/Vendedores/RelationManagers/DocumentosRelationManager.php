<?php

namespace App\Filament\Resources\Vendedores\RelationManagers;

use App\Http\Controllers\Conta\CadastroController;
use App\Http\Controllers\Painel\DocumentoController;
use App\Models\DocumentoVerificacao;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

/**
 * Lista os documentos sem abrir nenhum. Abrir exige escolher um motivo,
 * gera um link de 5 minutos e o acesso entra na auditoria.
 */
class DocumentosRelationManager extends RelationManager
{
    protected static string $relationship = 'documentos';

    protected static ?string $title = 'Documentos';

    public const MOTIVOS = [
        'análise do cadastro' => 'Análise do cadastro',
        'revisão de denúncia' => 'Revisão de denúncia',
        'pedido do titular (LGPD)' => 'Pedido do titular (LGPD)',
    ];

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('tipo')->formatStateUsing(fn (string $state) => CadastroController::NOMES_DOCUMENTOS[$state] ?? $state),
                TextColumn::make('mime')->label('Formato'),
                TextColumn::make('tamanho_bytes')->label('Tamanho')->formatStateUsing(fn ($state) => Number::fileSize((int) $state)),
                TextColumn::make('created_at')->label('Recebido')->dateTime('d/m/Y H:i'),
                TextColumn::make('apagar_em')->label('Apaga sozinho em')->date('d/m/Y'),
                TextColumn::make('apagado_em')->label('Apagado')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('abrir')
                    ->label('Abrir')
                    ->icon('heroicon-o-eye')
                    ->visible(fn (DocumentoVerificacao $record) => ! $record->estaApagado())
                    ->modalHeading('Abrir documento')
                    ->modalDescription('Este acesso fica registrado na auditoria com seu usuário e o motivo.')
                    ->modalSubmitActionLabel('Abrir em nova aba')
                    ->schema([
                        Select::make('motivo')->required()->options(self::MOTIVOS)->default('análise do cadastro'),
                    ])
                    ->action(function (DocumentoVerificacao $record, array $data) {
                        $url = DocumentoController::urlPara($record, auth()->id(), $data['motivo']);
                        $this->js('window.open('.json_encode($url).', "_blank", "noopener")');
                    }),
            ]);
    }
}
