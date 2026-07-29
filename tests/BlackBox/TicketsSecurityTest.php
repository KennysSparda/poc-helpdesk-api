<?php

namespace Tests\BlackBox;

use Tests\BlackBox\Support\BlackBoxTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Suite de testes de SEGURANÇA - black box - para /api/tickets.
 *
 * Organizada por categoria da OWASP API Security Top 10 (2023).
 * Cada bloco testa um "ponto crítico" plausível para uma central de
 * chamados: tickets pertencem a um usuário, status é regra de negócio,
 * e o campo de "rascunho de IA" citado no PUT é candidato natural a
 * restrição de papel (só agente/sistema deveria escrever nele).
 *
 * ATENÇÃO: dispara payloads de injeção e rajadas de requisição.
 * Rode só em ambiente local/staging, nunca em produção sem controle.
 */
class TicketsSecurityTest extends BlackBoxTestCase
{
    // -----------------------------------------------------------
    // API2:2023 - Broken Authentication
    // -----------------------------------------------------------
    #[Group('auth')]
    #[DataProvider('endpointsProvider')]
    public function test_endpoint_sem_token_retorna_401(string $method, string $path): void
    {
        $response = $this->http->request($method, $path, [
            'headers' => $this->headers(null),
        ]);

        $this->assertContains(
            $response->getStatusCode(),
            [401, 403],
            "Endpoint {$method} {$path} deveria bloquear acesso sem token."
        );
    }

    #[Group('auth')]
    public function test_token_invalido_retorna_401(): void
    {
        $response = $this->http->get('api/tickets', [
            'headers' => $this->headers(null, ['Authorization' => 'Bearer token-invalido-123']),
        ]);

        $this->assertContains($response->getStatusCode(), [401, 403]);
    }

    public static function endpointsProvider(): array
    {
        return [
            'lista tickets'  => ['GET', 'api/tickets'],
            'cria ticket'    => ['POST', 'api/tickets'],
            'exibe ticket'   => ['GET', 'api/tickets/1'],
            'atualiza ticket'=> ['PUT', 'api/tickets/1'],
        ];
    }

    // -----------------------------------------------------------
    // API1:2023 - Broken Object Level Authorization (BOLA/IDOR)
    // O ponto mais crítico de uma central de chamados: tickets são
    // dados de outra pessoa/departamento.
    // -----------------------------------------------------------

    #[Group('auth')]
    public function test_usuario_b_nao_consegue_ler_ticket_do_usuario_a(): void
    {
        $created = $this->createTicket('A', ['title' => 'Ticket privado do usuário A']);
        $id = $this->flatten($created['body'])['id'];

        $response = $this->http->get("api/tickets/{$id}", [
            'headers' => $this->headers('B'),
        ]);

        $this->assertContains(
            $response->getStatusCode(),
            [403, 404],
            'BOLA: usuário B conseguiu ler um ticket que não é dele.'
        );
    }

    #[Group('auth')]
    public function test_usuario_b_nao_consegue_atualizar_ticket_do_usuario_a(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        $response = $this->http->put("api/tickets/{$id}", [
            'headers' => $this->headers('B'),
            'json'    => ['status' => 'fechado'],
        ]);

        $this->assertContains(
            $response->getStatusCode(),
            [403, 404],
            'BOLA: usuário B conseguiu alterar um ticket que não é dele.'
        );
    }

    #[Group('auth')]
    public function test_listagem_nao_vaza_tickets_de_outros_usuarios(): void
    {
        $marca = 'Ticket exclusivo do A ' . uniqid();
        $this->createTicket('A', ['title' => $marca]);

        $response = $this->http->get('api/tickets', [
            'headers' => $this->headers('B'),
        ]);

        $lista = $this->flatten(json_decode((string) $response->getBody(), true));
        $titulos = array_column($lista, 'title');

        $this->assertNotContains(
            $marca,
            $titulos,
            'Vazamento: GET /api/tickets do usuário B retornou ticket do usuário A.'
        );
    }

    // -----------------------------------------------------------
    // API6:2023 - Unrestricted Access to Sensitive Business Flows
    // (mass assignment na criação/atualização)
    // -----------------------------------------------------------

    public function test_criacao_ignora_campos_que_o_cliente_nao_deveria_controlar(): void
    {
        $result = $this->createTicket('A', [
            'title'   => 'Teste mass assignment',
            'status'  => 'fechado',  // status inicial não deveria ser setável pelo cliente
            'id'      => 99999999     // tentativa de forçar/sobrescrever ID
        ]);

        $ticket = $this->flatten($result['body']);

        $this->assertNotEquals(
            'fechado',
            $ticket['status'] ?? null,
            'Mass assignment: cliente conseguiu definir o status inicial do ticket.'
        );
    }

    public function test_atualizacao_nao_permite_alterar_campos_fora_do_escopo(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        $response = $this->http->put("api/tickets/{$id}", [
            'headers' => $this->headers('A'),
            'json'    => [
                'status'     => 'em_andamento',
                'created_at' => '2000-01-01',   // tentando forjar data de criação
            ],
        ]);

        $ticket = $this->flatten(json_decode((string) $response->getBody(), true));

        $this->assertNotEquals(
            999,
            $ticket['user_id'] ?? null,
            'Mass assignment: PUT permitiu trocar o dono (user_id) do ticket.'
        );
    }

    // -----------------------------------------------------------
    // API5:2023 - Broken Function Level Authorization
    // O PUT também insere "rascunho de IA" - isso é candidato a ser
    // restrito a um papel de agente/sistema, não ao solicitante comum.
    // -----------------------------------------------------------

    #[Group('auth')]
    public function test_usuario_comum_nao_deveria_inserir_rascunho_de_ia(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        $marcador = 'RASCUNHO-IA-NAO-AUTORIZADO-' . uniqid();

        $response = $this->http->put("api/tickets/{$id}", [
            'headers' => $this->headers('A'), // usuário comum, não agente
            'json'    => ['ai_draft' => $marcador],
        ]);

        if ($response->getStatusCode() === 200) {
            $ticket = $this->flatten(json_decode((string) $response->getBody(), true));

            $this->assertNotEquals(
                $marcador,
                $ticket['ai_draft'] ?? null,
                'Function-level authz: usuário comum conseguiu gravar rascunho de IA.'
            );
        } else {
            $this->assertSame(
                403,
                $response->getStatusCode(),
                'Esperado 403 ao tentar restringir escrita do rascunho de IA a um papel específico.'
            );
        }
    }

    // -----------------------------------------------------------
    // API8:2023 - Security Misconfiguration / Injeção
    // -----------------------------------------------------------

    #[DataProvider('payloadsMaliciososProvider')]
    public function test_campos_de_texto_resistem_a_payloads_maliciosos(string $payload): void
    {
        $response = $this->http->post('api/tickets', [
            'headers' => $this->headers('A'),
            'json'    => [
                'title'       => $payload,
                'description' => $payload,
            ],
        ]);

        $this->assertLessThan(
            500,
            $response->getStatusCode(),
            "Payload '{$payload}' causou erro de servidor (possível vulnerabilidade)."
        );

        if (in_array($response->getStatusCode(), [200, 201])) {
            $ticket = $this->flatten(json_decode((string) $response->getBody(), true));

            $this->assertNotSame(
                '<script>alert(1)</script>',
                $ticket['title'] ?? null,
                'Possível XSS armazenado: script refletido sem escape na resposta.'
            );
        }
    }

    public static function payloadsMaliciososProvider(): array
    {
        return [
            'sql injection simples'    => ["' OR '1'='1"],
            'sql injection drop table' => ["'; DROP TABLE tickets; --"],
            'xss script tag'           => ['<script>alert(1)</script>'],
            'xss img onerror'          => ['<img src=x onerror=alert(1)>'],
            'template injection'       => ['{{7*7}}'],
            'null byte'                => ["titulo\0malicioso"],
        ];
    }

    public function test_payload_extremamente_grande_e_rejeitado_ou_limitado(): void
    {
        $response = $this->http->post('api/tickets', [
            'headers' => $this->headers('A'),
            'json'    => [
                'title'       => str_repeat('A', 100000),
                'description' => str_repeat('B', 1000000),
            ],
        ]);

        $this->assertContains(
            $response->getStatusCode(),
            [201, 200, 413, 422],
            'Servidor deveria validar tamanho máximo, não travar/500.'
        );
        $this->assertLessThan(500, $response->getStatusCode());
    }

    public function test_id_com_tipo_invalido_nao_causa_erro_500(): void
    {
        foreach (['abc', '-1', '1 OR 1=1', '999999999999999999999'] as $idMalicioso) {
            $response = $this->http->get('api/tickets/' . urlencode($idMalicioso), [
                'headers' => $this->headers('A'),
            ]);

            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "ID malicioso '{$idMalicioso}' causou erro de servidor."
            );
        }
    }

    // -----------------------------------------------------------
    // API9:2023 - Improper Inventory Management / verb tampering
    // -----------------------------------------------------------

    public function test_metodos_http_nao_documentados_sao_tratados_corretamente(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        // DELETE não está documentado - não deveria existir/apagar silenciosamente
        $delete = $this->http->delete("api/tickets/{$id}", ['headers' => $this->headers('A')]);
        $this->assertContains($delete->getStatusCode(), [403, 404, 405]);

        // PATCH não documentado
        $patch = $this->http->patch("api/tickets/{$id}", [
            'headers' => $this->headers('A'),
            'json'    => ['status' => 'fechado'],
        ]);
        $this->assertContains($patch->getStatusCode(), [404, 405]);
    }

    // -----------------------------------------------------------
    // API4:2023 - Unrestricted Resource Consumption (rate limiting)
    // -----------------------------------------------------------

    public function test_criacao_em_rajada_aciona_rate_limit_em_algum_momento(): void
    {
        $statusCodes = [];

        for ($i = 0; $i < 40; $i++) {
            $response = $this->http->post('api/tickets', [
                'headers' => $this->headers('A'),
                'json'    => ['title' => "Rajada {$i}", 'description' => 'teste de rate limit'],
            ]);
            $statusCodes[] = $response->getStatusCode();
        }

        $this->assertContains(
            429,
            $statusCodes,
            'Nenhuma resposta 429 em 40 requisições seguidas — possível ausência de rate limiting.'
        );
    }

    // -----------------------------------------------------------
    // API3:2023 - Broken Object Property Level Authorization
    // (exposição excessiva de dados na resposta)
    // -----------------------------------------------------------

    public function test_resposta_nao_expoe_campos_internos_sensiveis(): void
    {
        $created = $this->createTicket('A');
        $id = $this->flatten($created['body'])['id'];

        $response = $this->http->get("api/tickets/{$id}", ['headers' => $this->headers('A')]);
        $ticket = $this->flatten(json_decode((string) $response->getBody(), true));

        foreach (['password', 'password_hash', 'remember_token', 'internal_notes'] as $campo) {
            $this->assertArrayNotHasKey(
                $campo,
                $ticket,
                "Campo sensível '{$campo}' exposto na resposta da API."
            );
        }
    }
}
