<?php

namespace Tests\BlackBox;

use Tests\BlackBox\Support\BlackBoxTestCase;

/**
 * Testes funcionais E2E (caminho feliz) da API de tickets.
 * Cobre os 4 endpoints documentados na primeira etapa:
 *   GET /api/tickets, POST /api/tickets,
 *   GET /api/tickets/{id}, PUT /api/tickets/{id}
 */
class TicketsFunctionalTest extends BlackBoxTestCase
{
    public function test_lista_tickets_retorna_200_e_formato_esperado(): void
    {
        $response = $this->http->get('api/tickets', [
            'headers' => $this->headers('A'),
        ]);

        $this->assertSame(200, $response->getStatusCode());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($this->flatten($body));
    }

    public function test_cria_ticket_com_dados_validos_retorna_201(): void
    {
        $result = $this->createTicket('A', [
            'titulo'       => 'Impressora não liga',
            'descricao_cliente' => 'A impressora do setor financeiro não liga desde ontem.',
        ]);

        $this->assertContains($result['status'], [200, 201]);
        $this->assertArrayHasKey('id', $this->flatten($result['body']));
    }

    public function test_cria_ticket_sem_campos_obrigatorios_retorna_422(): void
    {
        $response = $this->http->post('api/tickets', [
            'headers' => $this->headers('A'),
            'json'    => [], // payload vazio de propósito
        ]);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function test_exibe_ticket_existente_retorna_200_com_dados_corretos(): void
    {
        $created = $this->createTicket('A', ['titulo' => 'Chamado X']);
        $id = $this->flatten($created['body'])['id'];

        $response = $this->http->get("api/tickets/{$id}", [
            'headers' => $this->headers('A'),
        ]);

        $this->assertSame(200, $response->getStatusCode());

        $ticket = $this->flatten(json_decode((string) $response->getBody(), true));
        $this->assertEquals('Chamado X', $ticket['titulo'] ?? null);
    }

    public function test_exibe_ticket_inexistente_retorna_404(): void
    {
        $response = $this->http->get('api/tickets/999999999', [
            'headers' => $this->headers('A'),
        ]);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_atualiza_status_do_ticket_retorna_200_e_persiste(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        $update = $this->http->put("api/tickets/{$id}", [
            'headers' => $this->headers('A'),
            'json'    => ['status' => 'em_andamento'],
        ]);

        $this->assertSame(200, $update->getStatusCode());

        $get = $this->http->get("api/tickets/{$id}", ['headers' => $this->headers('A')]);
        $ticket = $this->flatten(json_decode((string) $get->getBody(), true));

        $this->assertEquals('em_andamento', $ticket['status'] ?? null);
    }
}
