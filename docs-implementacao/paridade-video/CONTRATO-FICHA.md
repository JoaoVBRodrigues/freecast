# Ficha demonstrada — contrato próprio persistido

Checkpoint backend de 19/10/2026. O componente Vue deve usar este contrato, sem executar conteúdo de campos ou copiar assets do plugin.

## Origem e limites

- **V, vídeo:** sete abas Atributos, Características, Equipamentos, Magias, Contadores, Anotações e Outros em 02:08–02:45; campos e limites de observação em [INVENTARIO.md](INVENTARIO.md). XML/descansos aparecem em 02:42, sem execução demonstrada.
- **R, REA:** o agente principal usou realmente o launcher instalado 6.5.0 por MCP stdio para inspecionar `DnD5_SDK3.rpk`, 190 entradas, Evidence `ev_1306f4e2e863bc1ff3e697abac69387ae5925477ea83aab932a2eea251a6dff5`, autoridade shipped-artifact. Isso confirma identidade/conteúdo do arquivo, não execução da GUI, regras ou persistência do Firecast.
- **Evidência estática complementar:** leitura Node dos bindings LFM/XML, sem executar Lua. `fichaDnD5.lfm` importa as seções; o modelo original depende de APIs do host/NDB. Esta leitura não é uma observação em runtime. A investigação anterior em `docs-firecast/fase2/03-contrato-ndb.md` continua válida.
- **Decisão própria:** JSONB tipado e limitado na aplicação Laravel, sem runtime Lua/NDB/GUI/Scene, sem XML compatível, scripts, fórmulas automáticas ou catálogo de magias proprietário. As configurações de crítico, rerrolagem, descanso e rolagem de contador são dados editáveis, sem execução automática nesta entrega. Molduras/ícones originais não têm licença de reutilização comprovada; a alternativa visual será própria.

## Armazenamento e comandos

Migration aditiva **`2026_10_19_000002_add_character_sheet_data`**, coluna `room_characters.sheet_data JSONB NOT NULL DEFAULT '{}'`. Foi exercitada somente por testes isolados em **freecast_test**. **Pendente no desenvolvimento:** não aplicar automaticamente, não executar seed; revisar backup e autorização antes de atualizar o schema do ambiente real. O código novo precisa dessa migration para criar/persistir fichas nesse banco.

Personagens existentes permanecem genéricos: `{}` não seleciona nem converte modelo. Selecionar explicitamente `template: "dnd5"` habilita o documento. Nenhum nome, PV, nota ou recurso preexistente é convertido.

Endpoints existentes:

- `GET /mesas/{room}/personagens`: snapshot com autorização atual, `Cache-Control: private, no-store`.
- `POST /mesas/{room}/personagens/comandos`: `action=create/update` recebe `sheet_data` opcional, mesma revisão/chave idempotente 4A. `update` exige `character_id`, `expected_revision`; toda chamada exige `idempotency_key` de 16–128 caracteres.
- Omitir `sheet_data` preserva o documento. Enviar documento com `template` **substitui o documento inteiro**, preenchendo os campos omitidos com defaults; não é merge com a ficha anterior. Enviar `{}` limpa explicitamente a seleção/documento. Array vazio vindo de clientes também é aceito como vazio e gravado como objeto JSON `{}`.
- `name`, `hp_current`, `hp_max`, `notes` e `resources` continuam **canônicos no nível superior**. Não duplicar esses valores dentro de `sheet_data`: Anotações edita `notes`; Contadores edita `resources`; nome/PV usam os campos 4A.
- Resultado contém apenas IDs/revisões/comando/replayed. `characters.changed` continua invalidação vazia, sem documento, nome ou IDs de personagem. Recibos não contêm o documento: só seu hash de requisição interno e resposta de metadados.
- Proprietário/mestre e jogador atualmente atribuído/autorizado recebem/editam o documento; terceiros recebem somente o resumo público permitido. Névoa/visibilidade 4B continuam aplicadas. Reatribuição remove acesso ao editor/dados atuais. Replay antigo pode retornar seu recibo de metadados, sem recuperar permissão, conteúdo ou executar nova escrita. Nova tentativa sem autorização é 403; revisão obsoleta/conteúdo diferente com mesma chave é 409.
- `RoomCharacter::$hidden` também omite `sheet_data` da serialização genérica; só a projeção explicitamente editável o acrescenta.

## Forma exata e defaults

Este é um documento habilitado mínimo já expandido. As seis chaves de habilidades e resistências são fixas; listas vazias não representam itens fictícios. Ordem de propriedades JSONB não é estável nem significativa.

```json
{
  "template": "dnd5",
  "identity": {
    "class_level": "", "background": "", "player_name": "", "race": "",
    "alignment": "", "hit_dice": "", "experience": 0, "proficiency": 0,
    "passive_perception": 0, "armor_class": 0, "speed": 0, "temp_hp": 0,
    "initiative": 0, "ability_bonus": 0, "save_bonus": 0,
    "death_successes": 0, "death_failures": 0, "inspiration": false
  },
  "abilities": {
    "strength": 10, "dexterity": 10, "constitution": 10,
    "intelligence": 10, "wisdom": 10, "charisma": 10
  },
  "saving_throws": {
    "strength": {"modifier": 0, "proficient": false},
    "dexterity": {"modifier": 0, "proficient": false},
    "constitution": {"modifier": 0, "proficient": false},
    "intelligence": {"modifier": 0, "proficient": false},
    "wisdom": {"modifier": 0, "proficient": false},
    "charisma": {"modifier": 0, "proficient": false}
  },
  "skills": [],
  "traits": {
    "age": "", "height": "", "weight": "", "eyes": "", "skin": "", "hair": "",
    "appearance": "", "personality": "", "ideals": "", "bonds": "", "flaws": "",
    "proficiencies": "", "class_features": "", "racial_traits": "", "feats": "",
    "allies": "", "history": ""
  },
  "attack_options": {
    "critical_range": 20, "critical_extra_dice": 0,
    "reroll_ones": false, "reroll_twos": false
  },
  "equipment": [],
  "defenses": [],
  "inventory": {
    "text": "", "copper": 0, "silver": 0, "electrum": 0,
    "gold": 0, "platinum": 0, "load": 0, "capacity": 0
  },
  "spellcasting": {
    "class": "", "ability": "", "dc": 0, "dc_bonus": 0,
    "attack_bonus": 0, "sp_ki": 0, "extra_attack": 0
  },
  "spell_slots": [],
  "spells": []
}
```

Modelos de **um item** de cada lista (não acrescentados automaticamente):

```json
{
  "skills": [{"name": "Perícia própria", "modifier": 0, "proficient": false}],
  "equipment": [{
    "name": "Item próprio", "weight": 0, "properties": "", "range": "",
    "attack": "", "damage": "", "type": "", "ammunition": 0, "quantity": 0
  }],
  "defenses": [{
    "name": "Defesa própria", "weight": 0, "type": "", "active": false,
    "armor_class": 0, "disadvantage": false, "properties": ""
  }],
  "spell_slots": [{"level": 1, "total": 0, "spent": 0}],
  "spells": [{
    "name": "Magia própria", "level": 0, "prepared": false, "casting_time": "",
    "range": "", "components": "", "duration": "", "attack": "", "save": "",
    "damage": "", "description": ""
  }]
}
```

## Validação e tipos

Implementação em `app/Support/CharacterSheet.php`; não há objetos adicionais aceitos implicitamente. Chaves desconhecidas em qualquer objeto/lista são rejeitadas com 422. Listas devem ser arrays contíguos, sem chaves arbitrárias. Tipos incompatíveis, números fracionários/não finitos e valores fora dos limites são recusados. Inteiros e booleanos aceitos pelas regras Laravel são normalizados para tipos JSON numéricos/booleanos antes de gravar. Textos vazios convertidos a `null` pelo middleware voltam a `""` no documento normalizado.

| Campo / grupo | Limite |
|---|---|
| Documento recebido e normalizado | Até 131.072 bytes JSON cada; sem exceção para textos grandes combinados |
| `template` | Exatamente `dnd5`; obrigatório no documento não vazio |
| Textos de `identity` | String até 200 caracteres |
| `identity.experience/proficiency/passive_perception/armor_class/speed/temp_hp` | Inteiros 0–1.000.000 |
| `identity.initiative/ability_bonus/save_bonus` | Inteiros −1.000.000–1.000.000 |
| `identity.death_successes/death_failures` | Inteiros 0–3 |
| `identity.inspiration` | Booleano, default false |
| `abilities.*` | Inteiros 1–30; seis chaves fixas, default 10 |
| `saving_throws.*.modifier`, `skills.*.modifier` | Inteiros assinados ±1.000.000; default 0 |
| `saving_throws.*.proficient`, `skills.*.proficient` | Booleano, default false |
| `traits.age/height/weight/eyes/skin/hair` | Texto até 200 caracteres, sem unidade/fórmula presumida |
| Demais textos `traits.*`, `inventory.text` | Até 12.000 caracteres cada, respeitando teto global |
| `attack_options.critical_range` | Inteiro 2–20, default 20 |
| `attack_options.critical_extra_dice` | Inteiro 0–100, default 0 |
| `attack_options.reroll_ones/reroll_twos` | Booleanos, default false; configuração própria sem execução |
| `skills/equipment/defenses/spell_slots/spells` | Máximos 40/100/40/9/200 itens |
| `*.name` das listas | Obrigatório, texto não vazio até 200 caracteres |
| `equipment/defenses.weight`, quantidade/munição/CA, números `inventory.*` | Inteiros 0–1.000.000; unidades e regras não calculadas |
| `equipment/defenses.properties` | Texto até 2.000 caracteres |
| Outros textos de equipamento/defesa | Até 200 caracteres |
| `defenses.active/disadvantage`, `spells.prepared` | Booleanos, default false |
| `spellcasting.class` | Texto até 200 caracteres |
| `spellcasting.ability` | Vazio ou uma das seis chaves inglesas de habilidade |
| `spellcasting.dc/sp_ki/extra_attack` | Inteiros 0–1.000.000 |
| `spellcasting.dc_bonus/attack_bonus` | Inteiros assinados ±1.000.000 |
| `spell_slots.*.level/total/spent` | Obrigatórios; nível 1–9 único, total/gasto 0–1.000.000 e gasto ≤ total |
| `spells.*.level` | Obrigatório, inteiro 0–9; 0 representa truque |
| `spells.*.description` | Texto até 8.000 caracteres |
| Outros textos de magia | Até 200 caracteres |

Os números são registros manuais independentes. Não calcular ataque, CA, CD, recursos, modificadores ou distribuição de espaços automaticamente como se fosse um motor de regras completo. Fórmulas em `attack/damage` ou conteúdo semelhante permanecem texto escapado. HTML textual pode ser armazenado, mas deve ser renderizado como texto com interpolação Vue, nunca `v-html`.

## Recursos / Contadores canônicos

`resources` conserva o formato 4A, máximo 20 itens, `name` até 60 caracteres e `0 ≤ current ≤ max ≤ 1.000.000`. Os opcionais abaixo não são inseridos em registros legados, e sua ausência é válida:

```json
{
  "name": "Foco", "current": 1, "max": 3,
  "color": "#11aabb", "description": "Descrição própria", "roll": "1d6+2",
  "rest": "long", "reset": "fixed", "reset_value": 2
}
```

- `color`: vazio/null ou `#` seguido de seis dígitos hexadecimais.
- `description`: vazio/null ou texto até 2.000 caracteres; `roll`: vazio/null ou texto até 120 caracteres, **sem execução** neste contrato.
- `rest`: `none|short|long`; ausência significa nenhuma política configurada.
- `reset`: `none|full|half_up|half_down|fixed`; ausência significa nenhuma política configurada.
- `reset_value`: inteiro 0–1.000.000, obrigatório exclusivamente quando `reset=fixed` e rejeitado se presente com outra política. Não dispara descanso, reabastecimento ou rolagem.
- Não usar esses metadados para barras de membros sem autorização/projeção real de personagem; resumo público continua apenas nome/PV/retrato permitido.

## Evidência executada e próximo responsável

Portas 8014/8084 confirmadas fechadas antes dos testes. Helper GD somente por processo, guardas existentes em PHP, PostgreSQL `freecast_test`, storage `storage/app/testing/phpunit-private`.

`php artisan test --filter Character`: **6 testes aprovados / 175 assertions**, 7,73s. Três novos cenários `CharacterSheetTest` e três regressões `CharactersCombatTest`: persistência de todas as seções/recursos, snapshot após nova requisição, mestre/atribuído/terceiro, resumo sem ficha, eventos/recibos sem conteúdo, edição/replay/409, reatribuição, documento genérico preservado e seleção/limpeza explícitas. Vinte e duas entradas inválidas verificaram chaves desconhecidas, tipos/listas/limites, tamanho agregado, gastos superiores/níveis duplicados e configurações de contador sem nenhuma ficha/evento/recibo gravado. O teste compara objetos independentemente da ordem JSONB, preservando tipos e ordem das listas.

A primeira execução focal falhou na comparação de ordem das propriedades JSONB, não em persistência. Corrigiu-se o comparador de objetos e repetiu-se a suíte. Uma chamada intermediária do wrapper teve erro de quoting antes da execução útil; a execução final propagou o código nativo corretamente. Não houve seed/migration em `freecast`.

Este checkpoint valida **backend**, não a interface final ou paridade 1:1. O próximo responsável deve implementar as abas, escolhas do modelo e formulários reais com este schema, preservar o fechamento do editor por reatribuição e validar com Playwright/CSRF/realtime antes de atualizar a matriz como concluída. Aplicação da migration em desenvolvimento permanece pendente de revisão/autorização.
