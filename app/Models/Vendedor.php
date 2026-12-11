<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendedor extends Model
{
    /** @use HasFactory<\Database\Factories\VendedorFactory> */
    use HasFactory;

    protected $table = 'vendedores';

    protected $fillable = [
        'nome', 'slug', 'tipo_pessoa', 'documento_impressao',
        'cidade', 'status', 'nivel', 'verificado_em',
        'enviado_em', 'analisado_em', 'motivo_recusa',
    ];

    // Nunca sai em JSON nem em array: é dado interno.
    protected $hidden = ['documento_impressao'];

    protected function casts(): array
    {
        return [
            'verificado_em' => 'datetime',
            'enviado_em' => 'datetime',
            'analisado_em' => 'datetime',
            'nivel' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function canais(): HasMany
    {
        return $this->hasMany(Canal::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoVerificacao::class);
    }

    /** Canais que já provaram ser do vendedor. Só esses contam na consulta. */
    public function canaisVerificados(): HasMany
    {
        return $this->canais()->whereNotNull('verificado_em');
    }

    public function estaVerificado(): bool
    {
        return $this->status === 'verificado';
    }

    public function estaSuspenso(): bool
    {
        return $this->status === 'suspenso';
    }

    public function estaRecusado(): bool
    {
        return $this->status === 'recusado';
    }

    /** Preenchendo o cadastro: ainda pode mandar documentos. */
    public function estaPreenchendo(): bool
    {
        return $this->status === 'pendente' && $this->enviado_em === null;
    }

    public function estaEmAnalise(): bool
    {
        return $this->status === 'pendente' && $this->enviado_em !== null;
    }

    /** Documentos que precisam estar enviados antes de mandar para análise. */
    public function documentosObrigatorios(): array
    {
        $tipos = ['documento_frente', 'selfie_com_documento'];

        if ($this->tipo_pessoa === 'pj') {
            $tipos[] = 'contrato_social';
        }

        return $tipos;
    }

    /** @return list<string> */
    public function documentosQueFaltam(): array
    {
        $enviados = $this->documentos()->whereNull('apagado_em')->pluck('tipo')->all();

        return array_values(array_diff($this->documentosObrigatorios(), $enviados));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
