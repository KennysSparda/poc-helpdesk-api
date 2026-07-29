<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\RascunhoIaService;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function __construct(private RascunhoIaService $rascunhoIaService)
    {
    }

    public function index(): JsonResponse
    {
        $tickets = Ticket::orderBy('created_at', 'desc')->get();

        return response()->json($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Atribui o status inicial usando o Enum como fonte de verdade
        $validated['status'] = TicketStatus::ABERTO->value;

        $ticket = Ticket::create($validated);

        $this->rascunhoIaService->solicitarRascunho($ticket);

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
}
