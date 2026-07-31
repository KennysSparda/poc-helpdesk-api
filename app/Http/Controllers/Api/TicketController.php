<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function __construct(
        private TicketService $ticketService
    ) {}

    // --------------------------------------------------------
    // MÉTODOS CRUD PADRÃO
    // --------------------------------------------------------

    public function index(): JsonResponse
    {
        $tickets = Ticket::all(); // Futuramente trocar pelo Repository
        return response()->json($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = Ticket::create($request->validated());

        $this->ticketService->requestAiDraft($ticket);

        return response()->json($ticket, 201);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        return response()->json($ticket);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $ticket->update($request->validated());
        return response()->json($ticket);
    }

    public function destroy(Ticket $ticket): JsonResponse
    {
        $ticket->delete();
        return response()->json(null, 204);
    }

    // --------------------------------------------------------
    // MÉTODOS CUSTOMIZADOS
    // --------------------------------------------------------

    public function updateDraft(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $ticketAtualizado = $this->ticketService->updateDraft($ticket, $request->validated());

        return response()->json([
            'message' => 'Rascunho atualizado com sucesso',
            'data'    => $ticketAtualizado
        ]);
    }

    public function close(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $ticketFinalizado = $this->ticketService->closeTicket($ticket, $request->validated());

        return response()->json([
            'message' => 'Ticket finalizado com sucesso',
            'data'    => $ticketFinalizado
        ]);
    }
}
