# Opções de hospedagem

| Cenário | Configuração | Limite operacional |
|---|---|---|
| Desenvolvimento local | PHP/Node no Windows, PostgreSQL 17 em Docker, Reverb, fila e scheduler. Use os comandos do [README](../../README.md). | Loopback, ambiente persistente local. Validação em `freecast_test` segue o roteiro da [entrega 4D](../../docs-implementacao/ENTREGA-4D.md#repetir-os-testes). |
| Jogo privado e temporário | PC do mestre com piloto já documentado e túnel HTTPS. Primeiro resolver a revisão de contas e privacidade registrada em [Operação 4A](../../docs-implementacao/OPERACAO-4A.md). | Cloudflare Quick Tunnel tem limite de 200 requisições em voo e é destinado a teste. Exige o PC conectado. O piloto e o WebSocket remoto precisam ser validados com dispositivos próprios. [Quick Tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/do-more-with-tunnels/trycloudflare/). |
| Instância estável | VPS Linux com proxy HTTPS/WebSocket, PHP-FPM, PostgreSQL, Reverb, worker e scheduler sob supervisor. Volumes persistentes para mídia e banco, cópias externas com restauração testada. | Custos dependem de memória, disco, região e tráfego. A página oficial da Hetzner informa que as franquias de tráfego variam por localização. Dimensionar após medição de carga e cotar antes de contratar. [Hetzner Cloud](https://www.hetzner.com/cloud/). |

Para manter esta arquitetura, uma hospedagem de arquivos estáticos precisa de um backend separado. A composição atual fornece o PostgreSQL. A transferência dos arquivos privados para um bucket é evolução separada e depende de revisar ACL, URLs e custo de retenção. O Freecast mantém os recursos de jogo disponíveis por autorização de campanha.
