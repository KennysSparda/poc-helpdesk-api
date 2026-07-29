<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\RascunhoIaService;
use App\Enums\TicketStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function __construct(private RascunhoIaService $rascunhoIaService)
    {
    }

    public function index()
    {
        // Retorna apenas os tickets do usuário logado
        $tickets = Ticket::orderBy('created_at', 'desc')->get();

        return response()->json($tickets);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo'            => 'required|string|max:255',
            'descricao_cliente' => 'required|string',
        ]);

        // Utilizando o Enum como fonte de verdade para o status inicial
        $validated['status'] = TicketStatus::ABERTO->value;

        $ticket = Ticket::create($validated);

        $this->rascunhoIaService->solicitarRascunho($ticket);

        return response()->json($ticket, 201);
    }

    public function show(Ticket $ticket)
    {
        return response()->json($ticket);
    }

    public function update(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'titulo'            => 'sometimes|string|max:255',
            'descricao_cliente' => 'sometimes|string',
            'rascunho_ia'       => 'nullable|string',
            'resposta_final'    => 'nullable|string',
            'status'            => ['sometimes', Rule::enum(TicketStatus::class)],
        ]);

        $ticket->update($validated);

        return response()->json($ticket);
    }
}
