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

## Ambiente local

- PostgreSQL 18 via `docker compose up -d` (`compose.yaml`, container `lupa-pgsql`).
- `composer run dev` sobe o servidor, a fila, os logs e o Vite.
- Depois de clonar: `php artisan boost:update` regenera `AGENTS.md` e
  `.claude/skills/` a partir do `boost.json` (esses arquivos não são versionados).
