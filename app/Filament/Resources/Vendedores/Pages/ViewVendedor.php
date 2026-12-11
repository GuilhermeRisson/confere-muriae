<?php

namespace App\Filament\Resources\Vendedores\Pages;

use App\Filament\Resources\Vendedores\VendedorResource;
use App\Models\Vendedor;
use App\Services\AnaliseVendedor;
use App\Services\ConsultaCnpj;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\HtmlString;
use LogicException;
use RuntimeException;

/** @property Vendedor $record */
class ViewVendedor extends ViewRecord
{
    protected static string $resource = VendedorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->consultarCnpj(),
            $this->aprovar(),
            $this->recusar(),
            $this->suspender(),
            $this->reativar(),
        ];
    }

    private function aprovar(): Action
    {
        return Action::make('aprovar')
            ->label('Aprovar')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn () => $this->record->estaEmAnalise())
            ->modalDescription('Ao aprovar, os documentos deste cadastro são apagados na hora.')
            ->schema([
                Select::make('nivel')->label('Nível de verificação')->required()->default(2)->options([
                    1 => 'Nível 1: identidade conferida',
                    2 => 'Nível 1 + canais confirmados',
                    3 => 'Nível 2 + endereço ou alvará conferido',
                ]),
                CheckboxList::make('canais')->label('Canais que você confirmou')->required()
                    ->options(fn () => $this->record->canais
                        ->mapWithKeys(fn ($c) => [$c->id => ucfirst($c->tipo).': '.$c->exibicao])
                        ->all()),
            ])
            ->action(function (array $data) {
                $this->decidir(fn (AnaliseVendedor $analise) => $analise->aprovar(
                    $this->record, auth()->user(), (int) $data['nivel'], array_map('intval', $data['canais']),
                ), 'Vendedor aprovado. Documentos apagados.');
            });
    }

    private function recusar(): Action
    {
        return Action::make('recusar')
            ->label('Recusar')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn () => $this->record->estaEmAnalise())
            ->modalDescription('O vendedor vê o motivo e pode corrigir. Os documentos são apagados na hora.')
            ->schema([
                Textarea::make('motivo')->label('Motivo (o vendedor vai ler)')->required()->minLength(5)->maxLength(500),
            ])
            ->action(function (array $data) {
                $this->decidir(fn (AnaliseVendedor $analise) => $analise->recusar(
                    $this->record, auth()->user(), $data['motivo'],
                ), 'Cadastro recusado. Documentos apagados.');
            });
    }

    private function suspender(): Action
    {
        return Action::make('suspender')
            ->label('Suspender')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn () => $this->record->estaVerificado())
            ->modalDescription('A consulta pública passa a avisar que este vendedor está suspenso.')
            ->schema([Textarea::make('motivo')->label('Motivo (fica na auditoria)')->required()->minLength(5)])
            ->action(function (array $data) {
                $this->decidir(fn (AnaliseVendedor $analise) => $analise->suspender(
                    $this->record, auth()->user(), $data['motivo'],
                ), 'Vendedor suspenso.');
            });
    }

    private function reativar(): Action
    {
        return Action::make('reativar')
            ->label('Reativar')
            ->color('gray')
            ->visible(fn () => $this->record->estaSuspenso())
            ->schema([Textarea::make('motivo')->label('Motivo (fica na auditoria)')->required()->minLength(5)])
            ->action(function (array $data) {
                $this->decidir(fn (AnaliseVendedor $analise) => $analise->reativar(
                    $this->record, auth()->user(), $data['motivo'],
                ), 'Vendedor reativado.');
            });
    }

    private function consultarCnpj(): Action
    {
        return Action::make('consultarCnpj')
            ->label('Consultar CNPJ')
            ->icon('heroicon-o-magnifying-glass')
            ->color('gray')
            ->visible(fn () => $this->record->tipo_pessoa === 'pj')
            ->modalDescription('Digite o CNPJ que aparece no contrato social. Conferimos se é o mesmo do cadastro e buscamos os dados na Receita.')
            ->schema([TextInput::make('cnpj')->label('CNPJ')->required()->maxLength(20)])
            ->action(function (array $data, ConsultaCnpj $consulta) {
                try {
                    $d = $consulta->consultar($this->record, $data['cnpj']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                $linhas = [
                    'Razão social: '.e($d['razao_social']),
                    'Nome fantasia: '.e($d['nome_fantasia'] ?: '—'),
                    'Situação: '.e($d['situacao']),
                    'Abertura: '.e($d['abertura'] ?: '—'),
                    'Cidade: '.e(trim(($d['municipio'] ?? '').' / '.($d['uf'] ?? ''), ' /')),
                    'Sócios: '.e(implode(', ', $d['socios']) ?: '—'),
                ];

                Notification::make()
                    ->title('CNPJ confere com o cadastro')
                    ->body(new HtmlString(implode('<br>', $linhas)))
                    ->color($d['situacao'] === 'ATIVA' ? 'success' : 'warning')
                    ->persistent()
                    ->send();
            });
    }

    private function decidir(callable $decisao, string $mensagem): void
    {
        try {
            app()->call($decisao);
        } catch (LogicException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        $this->record->refresh();
        Notification::make()->success()->title($mensagem)->send();
    }
}
