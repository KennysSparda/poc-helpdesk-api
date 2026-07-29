<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TicketStatus;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory;

    /**
     * Os atributos que podem ser atribuídos em massa.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'titulo',
        'descricao_cliente',
        'status',
        'rascunho_ia',
        'resposta_final',
        'respondido_em'
    ];

    /**
     * Os atributos que devem ser convertidos (Casts).
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => TicketStatus::class,
    ];
}
