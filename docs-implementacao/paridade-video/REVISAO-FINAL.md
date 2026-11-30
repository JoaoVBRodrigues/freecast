# Revisão independente — 20/10/2026

> Atualização operacional posterior: a migration da ficha foi autorizada e aplicada em `freecast` após backup verificado, lote 6, conforme [registro de preparação manual](VALIDACAO.md#atualização-operacional-posterior--revisão-manual-local). A pendência de schema mencionada nesta revisão histórica foi resolvida; não houve nova certificação funcional ou de paridade.

**Rodada funcional validada; fidelidade ao vídeo ainda parcial. Não há aprovação de correspondência 1:1 ou de produção.** O objetivo integral do pedido permanece aberto nas diferenças abaixo. Não identifiquei nova regressão funcional comprovada no recorte examinado; isso não significa ausência de defeitos fora dele.

## Evidência conferida

Perfil Reality Checker instalado lido e aplicado ao projeto Laravel/Vue em Windows. Inspecionei o pedido, inventário, matriz, contratos/checkpoints, documentação anterior, diff e fontes de catálogo, participantes, ficha e testes. Confirmei `resources/views/app.blade.php`; a busca de termos promocionais não trouxe ocorrência nesses templates/CSS. O roteiro genérico `qa-playwright-capture.sh` não existe: usei os artefatos Playwright reais desta rodada, sem iniciar servidor padrão, túnel ou escrever capturas pessoais em `public`.

- **Catálogo:** `app/Support/RoomCatalog.php` e controllers usam o usuário autenticado para propriedade/associação, busca e totais antes da paginação. `RoomCatalogTest` verifica dois proprietários, `owner_id` forjado, privadas, referências pessoais sem acesso, busca e páginas. `parity-video.spec.ts` repete os fluxos relevantes no navegador e exige ausência da classe histórica `.health-bars` na mesa só com mestre.
- **Membros/presença:** `Rooms/Show.vue` renderiza membros recebidos do servidor, inicia presença vazia, atualiza por `here/joining/leaving` e limpa conectados quando perde a conexão. Não há barra de recurso no cartão de membro. O cenário de presença exige 3 → 2 → 3 conectados, mantendo três associações; Theo/Lia existentes são dados persistidos identificados em [DADOS-REAIS.md](DADOS-REAIS.md), sem exclusão automática.
- **Ficha:** `CharacterSheet`, `CharacterController` e `RoomCharacterData` limitam o documento e separam projeção editável de resumo. `CharacterSheetTest` verifica conteúdo persistido, tipos/limites, campos desconhecidos, reatribuição, revisões/replay e ausência de documento em eventos/recibos/resumo. Os testes browser percorrem abas, recarregam, exercitam edição atribuída, revogação e CSRF negativo/positivo. Campos de defesa são cobertos no contrato backend; o smoke UI não verifica individualmente cada valor de defesa após reload.
- **Resultados:** conferi `.last-run.json` nativos dos diretórios catálogo final, catálogo/barras final, árvore, integrado final e realtime, todos aprovados. Também conferi os estados **falhos preservados** das tentativas iniciais e a existência de traces/capturas; não foram apresentados como aprovados. O stdout nativo `catalog-bars-final.log` registra `1 passed (35.7s)`. As demais contagens **69 testes PHP/870 assertions e 13 cenários browser distintos** estão apoiadas nas saídas de execução registradas em [RESULTADOS-EXECUTADOS.md](RESULTADOS-EXECUTADOS.md), confrontadas com os cenários-fonte e artefatos disponíveis. Não existe um reporter JSON agregado de todas as invocações. Esta revisão não reexecutou as suítes nem converte essas transcrições em uma nova execução independente.

Abri as cinco composições privadas referência/Freecast (catálogo, sala, ficha, mapa e propriedades), cada lado com área útil 1920×990, e comparações próprias em 867×465 de catálogo/biblioteca, mapa e login. Conteúdo original pessoal permaneceu no storage ignorado. Capturas próprias não comprovam, sozinhas, ACL ou persistência; essas conclusões dependem dos asserts. O mapa vazio da comparação final não é prova de correspondência da régua desenhada no vídeo: a régua é coberta pelos cenários de ferramentas/regressão.

## Diferenças que impedem fechar o objetivo integral

| Referência | Diferença comprovada / estado |
|---|---|
| 01:19, catálogo | Três colunas e listas autorizadas funcionam, mas cabeçalhos, dimensões, paginação, categorias/menus e ações originais diferem. Antes/depois do catálogo usam Online e Minhas, respectivamente; não são o mesmo estado para um diff de pixels. |
| 01:28, mesa | Chat ampliado conforme o pedido; não reproduz as proporções nativas. Biblioteca/compositor/menus e apresentação do tracker ainda divergem. |
| 02:08–02:45, ficha | Sete abas funcionais com documento próprio; abre em modal, enquanto o original usa aba da aplicação. Molduras CSS, altura/distribuição de campos e ações diferem. Sem motor original de regras, descansos automáticos ou XML/NDB compatível. |
| 03:28–03:42, mapa | Ferramentas verticais preservam operações existentes, mas ícones, opções e ordem diferem. Propriedades têm duas abas e ~620×350, contra três abas e ~510×660 no quadro; salvamento por controle, sem OK/Cancelar transacional equivalente. |
| 00:00–00:45, login/configurações | Arte alternativa identificada; configurações nativas, plugins, Gold, conta e conferência permanecem sem equivalência completa. Não há iluminação dinâmica, colisão ou portas funcionais. |

Esses itens são lacunas do objetivo de fidelidade, não resultados inventados de falha de autorização. Não há rubrica que sustente nota, percentual de completude ou prazo de produção. Chromium em dois viewports e três contexts no mesmo PC não comprova mobile, outros navegadores ou três dispositivos físicos. Não foi realizado benchmark de desempenho; o timeout maior documentado de navegação não permite atribuir causa ou certificar um limite de carregamento.

## Condições de uso e pendências

**Impedimento operacional conhecido para usar a nova ficha no desenvolvimento:** falta aplicar, após revisão/backup e autorização do responsável, `2026_10_19_000002_add_character_sheet_data`. A migration foi testada somente em `freecast_test`; sem ela, criar/salvar o novo documento nesse banco não está disponível. O README agora destaca essa condição antes dos comandos de abertura. Não executei migration, seed ou qualquer escrita de teste em `freecast` nesta revisão.

O agente principal reconfirmou em 20/10/2026, por consulta PostgreSQL em transação `READ ONLY`, banco efetivo `freecast` e ausência dessa migration em `migrations` (`EXISTS = false`), encerrando com `ROLLBACK`. Essa confirmação é somente leitura e não aplicação do schema.

Build local restaurado e encerramento dos processos próprios são resultados registrados em [VALIDACAO.md](VALIDACAO.md), sem nova inicialização por este revisor. `.env`, APP_KEY, arquivos privados, contas e associações não foram editados por mim. Recuperação das três contas/mesa continua **não confirmada**, e a limpeza seletiva continua dependendo de autorização específica. O roteiro manual, os comandos isolados e as demais limitações estão em VALIDACAO; as capturas não autorizam redistribuir arte ou conteúdo pessoal do original.

**Encaminhamento:** esta rodada pode ser entregue como correção funcional e aproximação visual documentada. Para atingir o objetivo 1:1 ainda é necessário trabalhar as lacunas da matriz e repetir os fluxos/comparações correspondentes após cada mudança. A revisão final não transforma essas lacunas em trabalho concluído.
