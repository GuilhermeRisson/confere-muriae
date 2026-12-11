<?php

namespace App\Filament\Widgets;

use App\Models\DocumentoVerificacao;
use App\Models\Vendedor;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ResumoCadastros extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Aguardando análise', Vendedor::where('status', 'pendente')->whereNotNull('enviado_em')->count()),
            Stat::make('Verificados', Vendedor::where('status', 'verificado')->count()),
            Stat::make('Suspensos', Vendedor::where('status', 'suspenso')->count()),
            Stat::make('Documentos guardados', DocumentoVerificacao::whereNull('apagado_em')->count())
                ->description('Cifrados, com prazo para sumir'),
        ];
    }
}
