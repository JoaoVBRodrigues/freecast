# Freecast

VTT independente para RPG em português. Leia [estado do projeto](docs/PROJECT_STATE.md), [matriz](docs/FEATURE_MATRIX.md) e [arquitetura](docs/architecture/ARCHITECTURE.md) antes de abrir nova fatia. A especificação funcional é `Projeto_VTT_Firecast.md`. Use seus IDs no plano e nos registros.

## Desenvolvimento

- Laravel/PHP 8.2, Vue/Inertia/TypeScript, Konva, PostgreSQL e Reverb. Preserve contratos usados por saves existentes. Para mudanças de dados use migrations aditivas e testes para dados antigos.
- Verifique autorização na política/endpoint e na projeção entregue ao navegador. Eventos duráveis usam o serviço de sincronização com revisões, recibos e audiência. Mídia privada usa as rotas autorizadas.
- Siga o [README](README.md) para desenvolvimento. Use o executor em `scripts/Run-Part4ATests.ps1` para `freecast_test` e não execute PHPUnit enquanto os serviços de browser usam essa base. O banco `freecast`, a APP_KEY e arquivos privados são dados de desenvolvimento. Preserve-os e jamais aponte a suíte para eles.
- Use Playwright para fluxos reais com contextos independentes. Grave novas capturas em diretórios de resultado ou evidência do ciclo. Algumas suítes antigas regravaram capturas históricas rastreadas.
- Antes de marcar um requisito como verificado, valide a entrada normal do usuário, autorização, persistência/recarga, build, testes relevantes e evidência de navegador quando aplicável. Registre limitações e prossiga pela [ordem de implementação](docs/ROADMAP.md).
- A [análise das regressões do Ciclo 4](docs/audit/CYCLE_04_REGRESSION_ANALYSIS.md) descreve os contratos da revisão de ficha, do movimento de pasta e do replay.
