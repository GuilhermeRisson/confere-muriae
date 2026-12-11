<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoVerificacao extends Model
{
    use HasUuids;

    public const TIPOS = [
        'documento_frente',
        'documento_verso',
        'selfie_com_documento',
        'comprovante_endereco',
        'alvara',
        'contrato_social',
    ];

    protected $table = 'documentos_verificacao';

    protected $fillable = [
        'id', 'vendedor_id', 'tipo', 'caminho', 'chave_cifrada', 'versao_chave',
        'mime', 'tamanho_bytes', 'apagar_em', 'apagado_em',
    ];

    // Nunca sai em JSON, log ou dump de array.
    protected $hidden = ['chave_cifrada', 'caminho'];

    protected function casts(): array
    {
        return [
            'apagar_em' => 'datetime',
            'apagado_em' => 'datetime',
            'versao_chave' => 'integer',
            'tamanho_bytes' => 'integer',
        ];
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Vendedor::class);
    }

    public function estaApagado(): bool
    {
        return $this->apagado_em !== null;
    }
}
