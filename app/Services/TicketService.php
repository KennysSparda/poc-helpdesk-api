<?php

namespace App\Services;

use App\Models\Ticket;
use App\Enums\TicketStatus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TicketService
{
    /**
     * Dispara a (re)geração do rascunho de resposta via n8n.
     * Processamento em background ("fire-and-forget").
     */
    public function requestAiDraft(Ticket $ticket): void
    {
        $baseUrl = config('services.n8n.uri');
        $port = config('services.n8n.port');

        $url = "{$baseUrl}:{$port}/webhook/gerar-rascunho";

        try {
            Http::timeout(3)->post($url, [
                'id' => $ticket->id,
                'titulo' => $ticket->titulo,
                'descricao_cliente' => $ticket->descricao_cliente,
            ]);
        } catch (\Exception $e) {
            Log::warning('Não foi possível notificar o n8n: ' . $e->getMessage());
        }
    }

    /**
     * Atualiza o rascunho gerado pela IA.
     */
    public function updateDraft(Ticket $ticket, array $data): Ticket
    {
        $ticket->update([
            'rascunho_ia' => $data['rascunho_ia']
        ]);

        return $ticket;
    }

    /**
     * Salva a resposta final e altera o status para FECHADO.
     */
    public function closeTicket(Ticket $ticket, array $data): Ticket
    {
        $ticket->update([
            'resposta_final' => $data['resposta_final'],
            'status'         => TicketStatus::FECHADO->value
        ]);

        return $ticket;
    }
}
