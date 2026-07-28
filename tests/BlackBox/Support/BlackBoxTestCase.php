<?php

namespace Tests\BlackBox\Support;

use GuzzleHttp\Client;
use PHPUnit\Framework\TestCase;

/**
 * Base para testes "black box" da API de Central de Chamados.
 *
 * Propositalmente NÃO estende Illuminate\Foundation\Testing\TestCase:
 * a ideia é bater na API real (local, staging ou ambiente controlado)
 * via HTTP puro, sem nenhum atalho do framework (sem RefreshDatabase,
 * sem actingAs(), sem acesso a models). Isso simula exatamente o que
 * um atacante externo, sem acesso ao código, enxergaria.
 *
 * Configure via variáveis de ambiente (export no shell, .env.testing,
 * ou phpunit.xml <php><env name="..."/></php>):
 *
 *   API_BASE_URL      -> ex: http://localhost:8000
 *   API_TOKEN_USER_A  -> Bearer token de um usuário "dono" dos tickets de teste
 *   API_TOKEN_USER_B  -> Bearer token de OUTRO usuário (testes de IDOR/BOLA)
 *   API_TOKEN_AGENT   -> Bearer token de um agente/atendente (se existir esse papel)
 *   API_TOKEN_ADMIN   -> Bearer token de admin (opcional)
 *
 * ATENÇÃO: a suíte de segurança dispara payloads de injeção, IDs
 * inválidos e rajadas de requisição (teste de rate limit). Nunca
 * rode isso contra produção sem controle — use local ou staging.
 */
abstract class BlackBoxTestCase extends TestCase
{
    protected Client $http;
    protected string $baseUrl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baseUrl = getenv('API_BASE_URL') ?: 'http://localhost:8000';

        $this->http = new Client([
            'base_uri'    => rtrim($this->baseUrl, '/') . '/',
            'http_errors' => false, // queremos inspecionar status codes, não capturar exceptions
            'timeout'     => 10,
        ]);
    }

    protected function tokenFor(string $who): ?string
    {
        return match ($who) {
            'A'     => getenv('API_TOKEN_USER_A') ?: null,
            'B'     => getenv('API_TOKEN_USER_B') ?: null,
            'agent' => getenv('API_TOKEN_AGENT') ?: null,
            'admin' => getenv('API_TOKEN_ADMIN') ?: null,
            default => null,
        };
    }

    /**
     * @param string|null $who 'A', 'B', 'agent', 'admin' ou null pra requisição sem token
     */
    protected function headers(?string $who = 'A', array $extra = []): array
    {
        $headers = [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ];

        $token = $who ? $this->tokenFor($who) : null;

        if ($token) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        return array_merge($headers, $extra);
    }

    /**
     * Cria um ticket de verdade via API para servir de fixture.
     * Ajuste os nomes dos campos aqui se o schema real da rota
     * POST /api/tickets divergir do assumido (title, description).
     */
    protected function createTicket(string $who = 'A', array $overrides = []): array
    {
        $payload = array_merge([
            'titulo'       => 'Ticket de teste automatizado ' . uniqid(),
            'descricao_cliente' => 'Gerado pela suíte de testes black-box.',
        ], $overrides);

        $response = $this->http->post('api/tickets', [
            'headers' => $this->headers($who),
            'json'    => $payload,
        ]);

        $body = json_decode((string) $response->getBody(), true) ?? [];

        return [
            'status' => $response->getStatusCode(),
            'body'   => $body,
        ];
    }

    /**
     * Normaliza respostas que vêm dentro de "data" (padrão de Laravel
     * API Resources: {"data": {...}}) ou soltas na raiz do JSON.
     */
    protected function flatten(array $body): array
    {
        return $body['data'] ?? $body;
    }
}
