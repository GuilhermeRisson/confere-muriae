<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendedor extends Model
{
    /** @use HasFactory<\Database\Factories\VendedorFactory> */
    use HasFactory;

    protected $table = 'vendedores';

    protected $fillable = [
        'nome', 'slug', 'tipo_pessoa', 'documento_impressao',
        'cidade', 'status', 'nivel', 'verificado_em',
    ];

    // Nunca sai em JSON nem em array: é dado interno.
    protected $hidden = ['documento_impressao'];

    protected function casts(): array
    {
        return [
            'verificado_em' => 'datetime',
            'nivel' => 'integer',
        ];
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
