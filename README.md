# Servidor Local de Portaria

Servidor local responsável pelo controle de acesso veicular em uma unidade/portaria, com operação resiliente mesmo sem conexão com o servidor central.

Mantém um espelho **somente leitura** do catálogo recebido do servidor central (portarias, grupos de acesso, veículos, funcionários, tags, vínculos, horários e eventos), sincronizado por **pull** via API e atualizado por **upsert** utilizando o identificador de origem (`external_id`). Também registra todas as decisões de acesso localmente e envia os logs em lote (outbox) para o servidor central, além de se comunicar com um microcontrolador Raspberry Pi Pico para leitura de telemetria, abertura manual e automação do relé.

## Tecnologias

- **PHP 8.2+** / **Laravel 10**
- **Livewire 3** + **Bootstrap 5**
- **MySQL 8.0** (produção/Docker) e **SQLite em memória** (testes)
- **Docker** e **Docker Compose**
- **PHPUnit** e **Laravel Pint**

## Funcionalidades e Rotas

### Rotas Web
| Rota | Descrição | Permissão |
|---|---|---|
| `GET /` | Redireciona para `/portaria` | Autenticado |
| `GET /login` / `POST /login` | Autenticação local de operadores e administradores | Visitante |
| `POST /logout` | Encerramento de sessão | Autenticado |
| `GET /portaria` | Painel principal da portaria: agendamentos do dia, tabela de sensores/estado em tempo real, abertura manual e últimos acessos | Autenticado |
| `GET /dashboard` | Histórico completo de acessos com busca e filtro por data | Autenticado |
| `GET /funcionarios` | Consulta somente leitura de funcionários liberados e suas tags/portarias | Autenticado |
| `GET /veiculos` | Consulta somente leitura de veículos liberados e suas tags/portarias | Autenticado |
| `GET /usuarios` | Cadastro e gestão de operadores locais | Administrador (`manage-users`) |
| `GET /configuracoes` | Configuração de comunicação (Raspberry e Servidor Central), controle do relé e sincronização manual | Administrador (`manage-settings`) |
| `GET /agendamentos` | Cadastro de janelas programadas de abertura/fechamento do portão | Administrador (`manage-settings`) |

### Rotas de API
| Rota | Descrição |
|---|---|
| `POST /api/raspberry/access` | Recebe `tag_code`, valida permissão localmente (portaria, validade, grupo, horário), registra o log e retorna decisão (`decision`, `open`, `reason`) |
| `GET /api/user` | Usuário autenticado via Sanctum |

## Subindo o ambiente com Docker

```bash
docker compose up -d --build
```

Na primeira subida, o entrypoint cria o `.env` a partir do `.env.example`, instala dependências do Composer (se necessário), gera a `APP_KEY`, aguarda o MySQL e executa as migrations automaticamente.

- Aplicação: **http://localhost:8001**
- MySQL (host): **127.0.0.1:3307**

Para popular dados de exemplo (catálogo fake + usuários padrão):

```bash
docker compose exec app php artisan db:seed
```

Credenciais padrão criadas pelos seeders:
- **Admin:** `admin@portaria.local` / `admin`
- **Operador:** `operador@portaria.local` / `portaria`

## Comandos Artisan

- `php artisan portaria:sync` — sincronização incremental do catálogo (use `--full` para carga completa e `--yes` para confirmar remoção de registros ausentes)
- `php artisan portaria:send-logs` — envia logs de acesso pendentes (outbox) ao servidor central em lotes
- `php artisan portaria:run-gate-schedules` — executa eventos de automação do relé e janelas agendadas de abertura/fechamento

## Variáveis de Ambiente (`.env`)

| Variável | Função |
|---|---|
| `CENTRAL_BASE_URL` | URL base da API do servidor central |
| `CENTRAL_CATALOG_PATH` | Caminho do endpoint de catálogo (padrão `/api/gate/catalog`) |
| `CENTRAL_CATALOG_AUTH_VALUE` | Token de autorização do endpoint de catálogo |
| `CENTRAL_CATALOG_DRIVER` | `fake` (padrão, sem API externa) ou `http` |
| `CENTRAL_SYNC_INTERVAL_MINUTES` | Intervalo de sincronização automática (padrão `5`) |
| `CENTRAL_PORTARIA_ID` | Identificador da portaria atendida por esta instância |
| `CENTRAL_OUTBOX_DRIVER` | `fake` (padrão) ou `http` |
| `CENTRAL_ACCESS_LOG_PATH` | Caminho do endpoint de envio de logs (padrão `/api/gate/access-logs`) |
| `CENTRAL_ACCESS_LOG_AUTH_VALUE` | Token de autorização do endpoint de logs |
| `CENTRAL_OUTBOX_BATCH_SIZE` | Tamanho máximo do lote de envio (até `500`) |
| `CENTRAL_OUTBOX_DAILY_TIME` | Horário diário de envio em lote (padrão `22:10`) |
| `RASPBERRY_DRIVER` | `fake` (padrão) ou `http` |
| `RASPBERRY_HOST` | Endereço `ip:porta` do controlador na rede local |
| `RASPBERRY_OPEN_PATH` | Caminho de acionamento do portão (padrão `/open`) |
| `RASPBERRY_SECRET` | Segredo opcional enviado no header `Authorization` |
| `RASPBERRY_TIMEOUT_SECONDS` | Timeout de comunicação com o controlador (padrão `5`) |

## Testes e Lint

```bash
php artisan test
composer lint:test
```
