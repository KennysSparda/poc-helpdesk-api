<?php

namespace Tests\BlackBox;

use Tests\BlackBox\Support\BlackBoxTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Enums\TicketStatus;

class TicketsSecurityTest extends BlackBoxTestCase
{
    public static function endpointsProvider(): array
    {
        return [
            'lista tickets'  => ['GET', 'api/tickets'],
            'cria ticket'    => ['POST', 'api/tickets'],
            'exibe ticket'   => ['GET', 'api/tickets/1'],
            'atualiza ticket'=> ['PUT', 'api/tickets/1'],
        ];
    }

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

    public function test_criacao_em_rajada_aciona_rate_limit_em_algum_momento(): void
    {
        $statusCodes = [];

        for ($i = 0; $i < 35; $i++) {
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
}
