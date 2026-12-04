# Verificação do piloto

## Verificação local

- [ ] Revisão fixada, build aprovado e migrations conferidas na base beta.
- [ ] PostgreSQL, credenciais, chave, sessões, mídia e storage separados do desenvolvimento e dos testes.
- [x] Cópia sintética do banco e da mídia restaurada em instância de ensaio. Campanha, três logins, autorização, hash e reinício passaram em 4/12. [Evidência do Ciclo 7](../audit/CYCLE_07_REPORT.md#b-restauração).
- [ ] Preflight local aprovado e serviços iniciados conforme o [runbook](BETA_RUNBOOK.md).
- [x] Assinatura e flag de restrição por e-mail do Cloudflared conferidas. Pacote oficial e executável Caddy 2.11.9 verificados.
- [ ] Login, sessão, CSRF, assets, upload, download e WSS validados com o proxy. A segunda sessão confirma entrega e reconexão. O navegador confirma ausência de conteúdo misto.

## Sessão externa

- [ ] Autorização registrada para iniciar a revisão e a base aprovadas na janela combinada, com os endereços individuais e o procedimento de encerramento.
- [ ] PIN por e-mail concluído por cada participante autorizado. Um endereço fora da lista tem o acesso recusado antes do login Freecast.
- [ ] Um mestre e dois jogadores em dispositivos físicos independentes acessam HTTPS e entram com contas próprias. O navegador confirma WSS e recebe o evento de chat.
- [ ] Mestre cria uma mesa privada, distribui convites individuais e confirma aceite, expiração e revogação.
- [ ] Três participantes validam ficha, persona e NPC, chat público e privado, grupos, macro, rolagem, combate e persistência após recarga.
- [ ] Mestre testa upload, mapa, vínculo de token, desenho e névoa manual. Um observador tem acesso apenas às entidades e arquivos autorizados. O fundo já entregue pode ser baixado inteiro.
- [ ] Jogador perde a conexão, retorna e recupera estado. Depois, mestre revoga acesso e confirma bloqueio de histórico e downloads.
- [ ] Mestre encerra o piloto, confere indisponibilidade do hostname e preserva banco, mídia e logs privados.

O piloto externo permanece pendente até a execução em dispositivos físicos. Registre o resultado e a evidência de cada item da sessão. As etapas de paredes, portas, iluminação dinâmica e visão individual fazem parte do backlog pós-beta.
