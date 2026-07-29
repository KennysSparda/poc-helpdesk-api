<?php

namespace App\Enums;

enum TicketStatus: string
{
    case ABERTO = 'aberto';
    case EM_ANDAMENTO = 'em_andamento';
    case FECHADO = 'fechado';
}

