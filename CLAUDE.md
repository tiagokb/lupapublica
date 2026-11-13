@AGENTS.md

# Lupa Pública

Site cívico que mostra, de forma simples, os dados públicos da Câmara dos
Deputados: perfil, votações, proposições e gastos (cota parlamentar) de cada
deputado, além da tramitação das proposições.

## Regras do projeto

- **Sempre usar o Laravel Boost**: siga as diretrizes do `AGENTS.md`, ative as
  skills de `.claude/skills/` quando forem relevantes e use as ferramentas MCP
  do Boost (`search-docs`, `database-schema`, `tinker` etc.) antes de escrever
  código que dependa de uma versão específica.
- **Não usar Laravel Cloud.** O `boost.json` está com `"cloud": false` e a
  skill `deploying-to-cloud` foi removida. Não reinstalar.
- Pacotes sempre na última versão estável.

## Fonte de dados

- API: `https://dadosabertos.camara.leg.br/api/v2` (sem autenticação, lenta e
  paginada pelos parâmetros `pagina` e `itens`).
- Referência local: coleção Bruno em `docs/api/bruno/` e documentação em
  `docs/api/dados-abertos-camara.html`. Em 2026-11-13 batia 100% com
  `/api/v2/api-docs`.
- A API **não tem endpoint de votos por deputado**: só `/votacoes/{id}/votos`.
  Por isso os dados são importados pro nosso banco por jobs agendados, e o site
  lê do banco, nunca da API em tempo de requisição.

## Sincronização dos dados (`php artisan camara:sincronizar`)

- **Arquivos anuais** (`App\Enums\ArquivoCamara`): proposições, autores,
  votações, votação×proposição, votos e cota parlamentar. A Câmara regenera
  esses arquivos de madrugada. O job `SincronizarArquivoAnual` faz um HEAD e só
  baixa e reimporta se ETag, Last-Modified ou tamanho mudaram (controle em
  `arquivos_sincronizados`). A versão só é gravada depois de uma importação
  completa.
- **API**: deputados e partidos a cada execução. `ComplementarProposicoes`
  roda de hora em hora e completa as proposições parciais (criadas a partir de
  votações sobre proposições anteriores a `camara.ano_inicial`), com detalhes e
  autores, em lotes de `camara.proposicoes_por_complemento`.
- **Tramitações** (linha do tempo): `SincronizarTramitacoes` roda de hora em
  hora (minuto 30), só para as proposições principais (PL, PLP, PEC, MPV, PDL)
  em que `tramitacoes_ate_sequencia` é menor que `status_sequencia` (o último
  passo informado pelo arquivo anual). Processa as mais recentes primeiro, em
  lotes de `camara.tramitacoes_por_execucao`, e substitui a lista inteira da
  proposição. Os endpoints `/autores` e `/tramitacoes` da API não são paginados
  e devolvem HTTP 400 se receberem `itens`.
- As importações são idempotentes: upsert por chave natural. Despesas não têm
  chave estável, então o ano é substituído inteiro numa transação.
- Não há chaves estrangeiras entre os ids da Câmara (deputado, proposição,
  votação), porque cada arquivo chega independente e fora de ordem. Os índices
  existem.
- Agendamento em `routes/console.php`: arquivos às 8h e 20h; complemento e
  tramitações de hora em hora. Datas da Câmara vêm no horário de Brasília sem fuso, por isso
  `app.timezone` é `America/Sao_Paulo`.
- Exemplos: `--ano=2025 --arquivo=votacoesVotos --forcar` ou `--agora`
  (executa sem fila).

## Ambiente local

- PostgreSQL 18 via `docker compose up -d` (`compose.yaml`, container `lupa-pgsql`).
- `composer run dev` sobe o servidor, a fila, os logs e o Vite. O agendador
  não sobe junto: use `php artisan schedule:work` para testar a rotina.
- Primeira carga: `php artisan camara:sincronizar --agora` (~2 min por ano).
- Depois de clonar: `php artisan boost:update` regenera `AGENTS.md` e
  `.claude/skills/` a partir do `boost.json` (esses arquivos não são versionados).
