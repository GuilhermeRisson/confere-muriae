<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Canal extends Model
{
    /** @use HasFactory<\Database\Factories\CanalFactory> */
    use HasFactory;

    protected $table = 'canais';

    protected $fillable = [
        'vendedor_id', 'tipo', 'impressao', 'handle', 'exibicao', 'verificado_em',
    ];

    protected $hidden = ['impressao'];

    protected function casts(): array
    {
        return [
            'verificado_em' => 'datetime',
        ];
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Vendedor::class);
    }

    public function estaVerificado(): bool
    {
        return $this->verificado_em !== null;
    }

    /** Verificado há poucos dias: a consulta avisa "canal novo". */
    public function eNovo(): bool
    {
        return $this->verificado_em !== null
            && $this->verificado_em->gt(now()->subDays(config('confere.dias_canal_novo')));
    }
}
