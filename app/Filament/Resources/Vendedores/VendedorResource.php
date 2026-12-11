<?php

namespace App\Filament\Resources\Vendedores;

use App\Filament\Resources\Vendedores\Pages\ListVendedores;
use App\Filament\Resources\Vendedores\Pages\ViewVendedor;
use App\Filament\Resources\Vendedores\RelationManagers\DocumentosRelationManager;
use App\Models\Vendedor;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Fila de análise. Não tem criar/editar/apagar: vendedor nasce pelo site
 * e muda de estado só pelas ações da tela de análise (AnaliseVendedor).
 */
class VendedorResource extends Resource
{
    protected static ?string $model = Vendedor::class;

    protected static ?string $modelLabel = 'vendedor';

    protected static ?string $pluralModelLabel = 'vendedores';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?string $slug = 'vendedores';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public const STATUS = [
        'pendente' => 'Pendente',
        'verificado' => 'Verificado',
        'recusado' => 'Recusado',
        'suspenso' => 'Suspenso',
    ];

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

    public static function getNavigationBadge(): ?string
    {
        $total = Vendedor::where('status', 'pendente')->whereNotNull('enviado_em')->count();

        return $total > 0 ? (string) $total : null;
    }

    public static function situacao(Vendedor $v): string
    {
        return match (true) {
            $v->estaEmAnalise() => 'Em análise',
            $v->estaPreenchendo() => 'Preenchendo',
            default => self::STATUS[$v->status] ?? $v->status,
        };
    }

    public static function corSituacao(Vendedor $v): string
    {
        return match (true) {
            $v->estaEmAnalise() => 'warning',
            $v->estaVerificado() => 'success',
            $v->estaSuspenso(), $v->estaRecusado() => 'danger',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('enviado_em', 'asc')
            ->columns([
                TextColumn::make('nome')->searchable()->weight('bold'),
                TextColumn::make('tipo_pessoa')->label('Tipo')
                    ->formatStateUsing(fn (string $state) => $state === 'pj' ? 'Empresa' : 'Pessoa física'),
                TextColumn::make('status')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state, Vendedor $record) => self::situacao($record))
                    ->color(fn ($state, Vendedor $record) => self::corSituacao($record)),
                TextColumn::make('nivel')->label('Nível'),
                TextColumn::make('enviado_em')->label('Enviado')->since()->sortable()->placeholder('—'),
                TextColumn::make('created_at')->label('Criado')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('fila')->label('Mostrar')
                    ->options([
                        'analise' => 'Aguardando análise',
                        'preenchendo' => 'Ainda preenchendo',
                    ] + self::STATUS)
                    ->default('analise')
                    ->query(function (Builder $query, array $data) {
                        return match ($data['value'] ?? null) {
                            'analise' => $query->where('status', 'pendente')->whereNotNull('enviado_em'),
                            'preenchendo' => $query->where('status', 'pendente')->whereNull('enviado_em'),
                            null, '' => $query,
                            default => $query->where('status', $data['value']),
                        };
                    }),
            ])
            ->recordActions([ViewAction::make()->label('Analisar')]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cadastro')->columns(3)->schema([
                TextEntry::make('nome'),
                TextEntry::make('tipo_pessoa')->label('Tipo')
                    ->formatStateUsing(fn (string $state) => $state === 'pj' ? 'Empresa (CNPJ)' : 'Pessoa física (CPF)'),
                TextEntry::make('status')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state, Vendedor $record) => self::situacao($record))
                    ->color(fn ($state, Vendedor $record) => self::corSituacao($record)),
                TextEntry::make('cidade'),
                TextEntry::make('nivel')->label('Nível'),
                TextEntry::make('usuario.email')->label('E-mail da conta')->placeholder('—'),
                TextEntry::make('enviado_em')->label('Enviado para análise')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('analisado_em')->label('Analisado em')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('motivo_recusa')->label('Motivo da recusa')->placeholder('—'),
            ]),
            Section::make('Canais informados')
                ->description('O cadastro guarda só a versão mascarada. Confirme cada canal com o vendedor (ligação, mensagem, post combinado) antes de aprovar.')
                ->schema([
                    RepeatableEntry::make('canais')->hiddenLabel()->columns(3)->schema([
                        TextEntry::make('tipo')->formatStateUsing(fn (string $state) => ucfirst($state)),
                        TextEntry::make('exibicao')->label('Contato'),
                        TextEntry::make('verificado_em')->label('Confirmado')
                            ->dateTime('d/m/Y')->placeholder('Ainda não'),
                    ]),
                ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [DocumentosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVendedores::route('/'),
            'view' => ViewVendedor::route('/{record}'),
        ];
    }
}
