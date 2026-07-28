# Testes Black-Box — API de Tickets (Laravel)

Suíte de testes que valida a API como uma caixa-preta: só chama as rotas
HTTP/JSON documentadas, sem tocar em models, migrations ou internals do
Laravel.

## Estrutura

```
tests/BlackBox/
├── Support/
│   └── BlackBoxTestCase.php   # client HTTP (Guzzle) + helpers
├── TicketsFunctionalTest.php  # caminho feliz (E2E funcional)
└── TicketsSecurityTest.php    # mapeamento de pontos críticos (OWASP API Top 10)
```

Copie a pasta `tests/BlackBox` inteira para dentro do seu projeto Laravel
(dentro da pasta `tests/` que já existe lá). O autoload PSR-4 padrão do
Laravel (`"Tests\\": "tests/"`) já cobre o namespace `Tests\BlackBox\...`
sem precisar mexer no `composer.json`.

## Dependência

O client HTTP usado é o Guzzle. O Laravel já depende dele indiretamente
(via `illuminate/http`), mas garanta que está disponível como dependência
direta de dev:

```bash
composer require guzzlehttp/guzzle --dev
```

## Configuração

Esses testes rodam contra uma instância **real** da API (local ou
staging — nunca produção sem controle, veja aviso abaixo). Configure via
variáveis de ambiente, por exemplo num `.env.testing` ou exportando no
shell antes de rodar:

```bash
export API_BASE_URL="http://localhost:8000"
export API_TOKEN_USER_A="<token do usuário de teste A>"
export API_TOKEN_USER_B="<token de um segundo usuário, diferente do A>"
export API_TOKEN_AGENT="<token de um agente/atendente, se existir esse papel>"
```

Como conseguir esses tokens, na prática:

- Crie 2 usuários de teste (seeder ou `php artisan tinker`).
- Bata no endpoint de login/autenticação de cada um e guarde o token
  retornado (Sanctum, Passport, JWT — o que você estiver usando).

**Importante:** `API_TOKEN_USER_A` e `API_TOKEN_USER_B` precisam ser de
usuários **diferentes** — é isso que permite testar IDOR/BOLA (usuário B
tentando acessar ticket do usuário A).

## Rodando

```bash
# tudo
vendor/bin/phpunit tests/BlackBox --testdox

# só os funcionais
vendor/bin/phpunit tests/BlackBox/TicketsFunctionalTest.php --testdox

# só os de segurança
vendor/bin/phpunit tests/BlackBox/TicketsSecurityTest.php --testdox
```

Se preferir integrar ao `php artisan test`, adicione um testsuite no
`phpunit.xml`:

```xml
<testsuites>
    <testsuite name="BlackBox">
        <directory>tests/BlackBox</directory>
    </testsuite>
</testsuites>
```

E rode com `php artisan test --testsuite=BlackBox`.

## ⚠️ Avisos importantes

1. **Nunca rode contra produção sem controle.** A suíte de segurança
   envia payloads de injeção (SQLi/XSS de teste), IDs inválidos e uma
   rajada de 40 requisições seguidas (teste de rate limit). Use local
   ou um ambiente de staging isolado.
2. **Os testes assumem nomes de campo** (`titulo`, `descricao_cliente`,
   `status`,`rascunho_ia`,`resposta_final`,`respondido_em`, ) e **códigos HTTP convencionais**
   (401 sem token, 403/404 em BOLA, 422 em validação, 429 em rate
   limit, 405 em método não suportado). Se sua API usar nomes ou
   convenções diferentes, ajuste nos arquivos — os testes são um ponto
   de partida sólido, não uma verdade absoluta sobre como sua API
   _deveria_ se comportar. Onde a "resposta certa" depende de uma
   decisão de negócio sua (ex: usuário comum pode ou não escrever no
   `ai_draft`?), o teste está comentado explicando a suposição.
3. **Testes que "falham" no primeiro run não são necessariamente bug
   no teste** — na maioria das vezes são o próprio ponto crítico que a
   suíte foi feita pra encontrar (ex: se `test_usuario_b_nao_consegue_ler_ticket_do_usuario_a`
   falhar, é porque a API realmente tem uma falha de BOLA).

## Próximos passos sugeridos

- Conforme você for documentando mais endpoints (autenticação, comentários,
  anexos, atribuição de agente etc.), me manda a doc que eu expando a
  suíte e o mapa de pontos críticos (arquivo `mapa-pontos-criticos.md`).
- Vale adicionar esses testes de segurança num pipeline de CI rodando
  contra um ambiente de staging a cada deploy.
