# Arquitetura

`setup.php` registra categoria e tipo nativos de pergunta, hooks de ciclo de vida e extensão do editor. `src/QuestionType` concentra a configuração de grupo, renderização, validação e serialização. `src/AccessPolicy.php`, `src/UserRepository.php`, `src/Controller` e `src/Condition` tratam autorização, pesquisa, rotas e condições; `src/Validation` integra o fluxo de aprovação nativo. `public/js` e `templates` preservam o comportamento original da interface. Os catálogos são carregados pelo Gettext do GLPI, com o domínio `stusersbygroup`.

`src/IdentityMigration.php` é uma operação administrativa separada do ciclo de vida do plugin. `src/Console/MigrateIdentityCommand.php` disponibiliza os modos de planejamento, aplicação e reversão. Não cria tabelas. O tipo novo e o antigo são comparados por igualdade exata; apenas o tipo da pergunta e a metadata de tipo nos conjuntos de respostas históricas são migrados. A configuração e os IDs persistidos permanecem intactos. Veja UPGRADE.md.

A arquitetura detalhada da versão de origem está preservada em `docs/legacy/ARCHITECTURE.md`; nomes e comandos ali descritos são históricos.
