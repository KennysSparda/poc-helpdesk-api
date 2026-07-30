<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\RascunhoIaController;
use App\Http\Controllers\Api\RespostaFinalController;

// Proteção básica contra rajadas (ex: 60 requisições por minuto por IP)
Route::middleware(['throttle:30,1'])->group(function () {

    // CRUD do recurso "tickets" (sem a ação de exclusão)
    Route::apiResource('tickets', TicketController::class)
        ->except(['destroy'])
        ->whereNumber('ticket');

    // rascunho-ia -> draft
    Route::apiSingleton('tickets.draft', RascunhoIaController::class)
        ->creatable()
        ->only(['store', 'update'])
        ->whereNumber('ticket');

    // resposta-final -> reply
    Route::apiSingleton('tickets.reply', RespostaFinalController::class)
        ->creatable()
        ->only(['store'])
        ->whereNumber('ticket');
});
