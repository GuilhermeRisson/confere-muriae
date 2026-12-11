<?php

namespace App\Services;

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Models\Vendedor;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Decisões do analista sobre um cadastro. O painel só chama esta classe,
 * então as regras valem igual para tela, teste e comando.
 *
 * Aprovar ou recusar encerra a análise e APAGA os documentos na hora
 * (crypto-shredding). Ficar com foto de documento depois de decidir
 * só aumenta o estrago de um vazamento.
 */
final class AnaliseVendedor
{
    public function __construct(private readonly ArmazemDocumentos $armazem) {}

    /** @param list<int> $canaisConfirmados ids dos canais que o analista comprovou */
    public function aprovar(Vendedor $vendedor, User $analista, int $nivel, array $canaisConfirmados): void
    {
        $this->exigirAnalista($analista);

        if (! $vendedor->estaEmAnalise()) {
            throw new LogicException('Só dá para aprovar um cadastro que está em análise.');
        }

        if ($nivel < 1 || $nivel > 3) {
            throw new LogicException('Nível precisa ser 1, 2 ou 3.');
        }

        $canais = $vendedor->canais()->whereIn('id', $canaisConfirmados)->get();

        if ($canais->isEmpty()) {
            throw new LogicException('Confirme pelo menos um canal antes de aprovar.');
        }

        DB::transaction(function () use ($vendedor, $analista, $nivel, $canais) {
            $agora = now();

            $vendedor->forceFill([
                'status' => 'verificado',
                'nivel' => $nivel,
                'verificado_em' => $agora,
                'analisado_em' => $agora,
                'motivo_recusa' => null,
            ])->save();

            foreach ($canais as $canal) {
                $canal->forceFill(['verificado_em' => $agora])->save();
                RegistroAuditoria::registrar('canal.confirmado', $analista->comoAtor(), $canal);
            }

            RegistroAuditoria::registrar('vendedor.aprovado', $analista->comoAtor(), $vendedor, "nível {$nivel}");
        });

        $this->armazem->apagarTodosDoVendedor($vendedor, 'sistema', 'análise concluída: aprovado');
    }

    public function recusar(Vendedor $vendedor, User $analista, string $motivo): void
    {
        $this->exigirAnalista($analista);
        $this->exigirMotivo($motivo);

        if (! $vendedor->estaEmAnalise()) {
            throw new LogicException('Só dá para recusar um cadastro que está em análise.');
        }

        DB::transaction(function () use ($vendedor, $analista, $motivo) {
            $vendedor->forceFill([
                'status' => 'recusado',
                'analisado_em' => now(),
                'motivo_recusa' => trim($motivo),
            ])->save();

            RegistroAuditoria::registrar('vendedor.recusado', $analista->comoAtor(), $vendedor, $motivo);
        });

        $this->armazem->apagarTodosDoVendedor($vendedor, 'sistema', 'análise concluída: recusado');
    }

    /** Ex.: denúncia confirmada. A consulta passa a responder "suspenso". */
    public function suspender(Vendedor $vendedor, User $analista, string $motivo): void
    {
        $this->exigirAnalista($analista);
        $this->exigirMotivo($motivo);

        if (! $vendedor->estaVerificado()) {
            throw new LogicException('Só dá para suspender um vendedor verificado.');
        }

        DB::transaction(function () use ($vendedor, $analista, $motivo) {
            $vendedor->forceFill(['status' => 'suspenso'])->save();
            RegistroAuditoria::registrar('vendedor.suspenso', $analista->comoAtor(), $vendedor, $motivo);
        });
    }

    public function reativar(Vendedor $vendedor, User $analista, string $motivo): void
    {
        $this->exigirAnalista($analista);
        $this->exigirMotivo($motivo);

        if (! $vendedor->estaSuspenso()) {
            throw new LogicException('Só dá para reativar um vendedor suspenso.');
        }

        DB::transaction(function () use ($vendedor, $analista, $motivo) {
            $vendedor->forceFill(['status' => 'verificado'])->save();
            RegistroAuditoria::registrar('vendedor.reativado', $analista->comoAtor(), $vendedor, $motivo);
        });
    }

    private function exigirAnalista(User $usuario): void
    {
        if (! $usuario->eAnalista()) {
            throw new LogicException('Só analistas podem decidir cadastros.');
        }
    }

    private function exigirMotivo(string $motivo): void
    {
        if (mb_strlen(trim($motivo)) < 5) {
            throw new LogicException('Escreva o motivo.');
        }
    }
}
