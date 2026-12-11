<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Registro de auditoria. Só pode ser criado, nunca alterado ou apagado:
 * um registro que dá para editar não prova nada.
 */
class RegistroAuditoria extends Model
{
    public const UPDATED_AT = null;
    public const CREATED_AT = 'criado_em';

    protected $table = 'registros_auditoria';

    protected $fillable = ['acao', 'ator', 'alvo_tipo', 'alvo_id', 'motivo', 'ip'];

    protected function casts(): array
    {
        return ['criado_em' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Registros de auditoria não podem ser alterados.'));
        static::deleting(fn () => throw new LogicException('Registros de auditoria não podem ser apagados.'));
    }

    public static function registrar(string $acao, string $ator, Model $alvo, ?string $motivo = null): self
    {
        return static::create([
            'acao' => $acao,
            'ator' => $ator,
            'alvo_tipo' => class_basename($alvo),
            'alvo_id' => (string) $alvo->getKey(),
            'motivo' => $motivo,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
