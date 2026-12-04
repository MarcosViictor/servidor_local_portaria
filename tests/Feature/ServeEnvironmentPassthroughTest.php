<?php

namespace Tests\Feature;

use Illuminate\Foundation\Console\ServeCommand;
use Tests\TestCase;

/**
 * Guarda de regressão do servidor central-4511.
 *
 * `artisan serve` aplica uma allowlist ao ambiente do processo filho `php -S` — que é quem
 * atende as requisições — e apaga tudo que está fora dela. Com `APP_DEBUG` fora da lista, o
 * filho não enxerga o `APP_DEBUG=false` do docker-compose, cai no `.env` do disco (que na
 * instalação de campo ainda tem `APP_DEBUG=true`) e passa a renderizar o Ignition com o
 * ambiente inteiro — tokens do servidor central, senha do banco, segredo do Raspberry — na tela do balcão.
 *
 * O `AppServiceProvider` acrescenta as duas variáveis à allowlist. Se alguém remover aquele
 * trecho, ou um upgrade do framework mudar a lista, este teste quebra antes de virar vazamento.
 */
class ServeEnvironmentPassthroughTest extends TestCase
{
    public function test_app_debug_chega_ao_processo_que_atende_as_requisicoes(): void
    {
        $this->assertContains('APP_DEBUG', ServeCommand::$passthroughVariables);
    }

    public function test_caminho_do_cache_de_configuracao_chega_ao_processo_filho(): void
    {
        // Sem isto o filho procura o cache no caminho padrão, não acha (ele vive fora do bind
        // mount, ver Dockerfile) e reconstrói a configuração a partir do `.env`.
        $this->assertContains('APP_CONFIG_CACHE', ServeCommand::$passthroughVariables);
    }
}
