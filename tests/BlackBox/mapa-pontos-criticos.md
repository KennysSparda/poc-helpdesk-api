# Mapa de Pontos Críticos — Central de Chamados (API)

Documento vivo: conforme novos endpoints forem documentados, essa tabela
cresce junto. Baseado na OWASP API Security Top 10 (2023), adaptado ao
domínio de central de chamados internos.

## Etapa 1 — `/api/tickets`

| # | Endpoint | Ponto crítico | Categoria OWASP | Coberto por teste? |
|---|---|---|---|---|
| 1 | `GET /api/tickets` | Listagem vazando tickets de outros usuários/departamentos | API1 — BOLA | ✅ `test_listagem_nao_vaza_tickets_de_outros_usuarios` |
| 2 | `GET /api/tickets` | Acesso sem autenticação | API2 — Broken Auth | ✅ `test_endpoint_sem_token_retorna_401` |
| 3 | `POST /api/tickets` | Mass assignment (cliente define `status`, `id`, `user_id` na criação) | API6 — Business Flow | ✅ `test_criacao_ignora_campos_que_o_cliente_nao_deveria_controlar` |
| 4 | `POST /api/tickets` | Validação de entrada ausente/fraca | API8 — Misconfiguration | ✅ `test_cria_ticket_sem_campos_obrigatorios_retorna_422` |
| 5 | `POST /api/tickets` | Injeção (SQLi, XSS armazenado, template injection) nos campos de texto | API8 — Injeção | ✅ `test_campos_de_texto_resistem_a_payloads_maliciosos` |
| 6 | `POST /api/tickets` | Payload gigante / DoS por tamanho | API4 — Resource Consumption | ✅ `test_payload_extremamente_grande_e_rejeitado_ou_limitado` |
| 7 | `POST /api/tickets` | Ausência de rate limiting (flood de criação) | API4 — Resource Consumption | ✅ `test_criacao_em_rajada_aciona_rate_limit` |
| 8 | `GET /api/tickets/{id}` | IDOR — usuário B lê ticket do usuário A trocando o ID | API1 — BOLA | ✅ `test_usuario_b_nao_consegue_ler_ticket_do_usuario_a` |
| 9 | `GET /api/tickets/{id}` | ID de tipo inválido causando erro 500 (vazamento de stack trace) | API8 — Misconfiguration | ✅ `test_id_com_tipo_invalido_nao_causa_erro_500` |
| 10 | `GET /api/tickets/{id}` | Exposição de campos internos sensíveis na resposta | API3 — Property-Level Authz | ✅ `test_resposta_nao_expoe_campos_internos_sensiveis` |
| 11 | `PUT /api/tickets/{id}` | IDOR — usuário B altera ticket do usuário A | API1 — BOLA | ✅ `test_usuario_b_nao_consegue_atualizar_ticket_do_usuario_a` |
| 12 | `PUT /api/tickets/{id}` | Mass assignment (trocar `user_id`, forjar `created_at`) | API6 — Business Flow | ✅ `test_atualizacao_nao_permite_alterar_campos_fora_do_escopo` |
| 13 | `PUT /api/tickets/{id}` | Usuário comum escrevendo no `ai_draft` (deveria ser restrito a agente/sistema?) | API5 — Function-Level Authz | ✅ `test_usuario_comum_nao_deveria_inserir_rascunho_de_ia` |
| 14 | Todas as rotas | Métodos HTTP não documentados (`DELETE`, `PATCH`) respondendo de forma insegura | API9 — Improper Inventory | ✅ `test_metodos_http_nao_documentados_sao_tratados_corretamente` |

## Pontos que ainda precisam de doc pra serem mapeados

Assim que você me passar a próxima etapa da doc, eu já preciso cobrir:

- **Autenticação/login**: força bruta, política de senha, expiração e
  revogação de token, o que acontece no logout.
- **Papéis/permissões**: se existe distinção solicitante vs. agente vs.
  admin, e quais rotas cada um deveria (ou não deveria) acessar.
- **Comentários no ticket** (se existir): mesma preocupação de BOLA —
  comentário de um ticket vazando pra quem não deveria ver.
- **Upload de anexos** (se existir): path traversal, extensão/mimetype
  malicioso, tamanho máximo, se o arquivo é servido com o
  `Content-Type` correto (evitar XSS via upload de HTML/SVG).
- **Busca/filtros** (se existir `?search=` ou similar): superfície nova
  de injeção (SQLi em `LIKE`, ReDoS se usar regex).
- **Webhooks ou integrações externas** (se existir): validação de
  assinatura, replay attack.

## Como usar este documento

- Cada linha nova de endpoint documentado vira, no mínimo, uma linha
  nesta tabela + um teste correspondente em `TicketsSecurityTest.php`
  (ou um novo arquivo `*SecurityTest.php` se o domínio for muito
  diferente, ex: `AuthSecurityTest.php`).
- Trate "❌ sem teste ainda" como dívida técnica de segurança, não como
  detalhe menor — numa central de chamados interna, o dado mais sensível
  costuma ser justamente o conteúdo dos tickets (podem incluir dados de
  RH, financeiro, credenciais reportadas em chamados de TI, etc.).
