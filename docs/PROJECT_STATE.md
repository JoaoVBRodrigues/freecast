# Estado do Freecast

Referência de retomada em 30/11/2026. O produto mantém a base Laravel 12 / Vue 3 / PostgreSQL / Reverb e o histórico da entrega 4D. O ciclo parte do commit `b8fb97a`. A árvore contém mudanças locais preservadas e mudanças deste ciclo.

## Mudanças desta rodada

- **ROOM-01/09.** O menu **Convidar jogadores** em uma mesa abre a gestão de links. O mestre usa **Criar convite** e envia um link por pessoa. O link autoriza um jogador, tem uso único e expira em 24 horas. Ao abrir a URL, a pessoa entra ou se cadastra e usa **Aceitar convite**. O mestre pode revogar links ainda ativos. A base de desenvolvimento precisa receber a migration aditiva `2026_11_30_000000_create_room_invites_table` para habilitar a tela.
- **DICE-04.** No chat e em macros de rolagem, `khN` mantém os N maiores e `klN` os N menores. Exemplos `/r 2d20kh1+4`, `/r 2d20kl1+4` e `/r 4d6kh3`. O cartão mostra todos os dados e os valores mantidos. O servidor gera o resultado e persiste os componentes.
- **CHAT-01 e MAP-05.** Os cartões no chat respeitam o tipo e a identidade do registro. O histórico sem anexos pula a consulta de recursos e a cena carrega em lote os dados necessários para autorizar a projeção. [Benchmark](testing/PERFORMANCE_REPORT.md).
- **MAP-05.** Atualizações do mapa deixam a seleção do token aberta enquanto ele continuar presente na projeção autorizada. Tokens que saem da projeção deixam de estar selecionados.

## Testes e operação

Consulte [README](../README.md) para os comandos de desenvolvimento e [TEST_REPORT](testing/TEST_REPORT.md) para reproduzir a validação. O banco de testes usa PostgreSQL `freecast_test` e storage exclusivo. Testes de navegador usam 8014/8084, com contas fictícias. Desenvolvimento normal usa 8000/8082.

As variáveis necessárias estão em [`.env.example`](../.env.example). Configure `APP_URL`, `APP_KEY`, `DB_*`, `REVERB_*` e `VITE_REVERB_*`, mais fila, sessão e storage da instância. Em instalação nova, gere a chave uma vez. Em instalação existente preserve a chave. Faça backup verificável antes de migrar essa instância.

Depois de conferir o backup, use o shell de desenvolvimento descrito no README para verificar e atualizar a instância configurada:

```powershell
php artisan migrate:status
php artisan migrate
```

O comando de migration dispensa seed. Para instalar dependências em um checkout novo, use `composer install` e `npm ci`. O teste isolado usa `Run-Part4ATests.ps1 -Action Prepare` para migrar e semear exclusivamente `freecast_test`.

## Pendências

A próxima fatia é **documentos e privacidade efetiva em biblioteca aninhada**. A árvore atual é de imagens. Depois vêm ficha D&D 2024 versionada, rolagem pela ficha, aplicação de dano, canais de chat em grupo e automações de macro. Iluminação, visão individual, portas funcionais, pacote de campanha e expansão de acessibilidade permanecem no backlog. O cenário único de 36 passos ainda exige os fluxos acima.

[Matriz de requisitos](FEATURE_MATRIX.md) · [Roadmap](ROADMAP.md) · [Arquitetura](architecture/ARCHITECTURE.md) · [Relatório final](audit/FINAL_AUDIT.md).
