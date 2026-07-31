<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\TicketStatus;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'descricao_cliente',
        'status',
        'rascunho_ia',
        'resposta_final',
        'respondido_em',
        'user_id',
    ];

    /**
     * Os atributos que devem ser convertidos (Casts).
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => TicketStatus::class,
        'respondido_em' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
