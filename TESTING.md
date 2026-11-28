# Testes — ST Users by Group 1.0.0 (GLPI 11)

Resultados desta compilação em `tests/results/current/`. PHP 8.4.24 CLI, Node.js 22 e Python 3. A suíte não usou o banco de dados do usuário.

| Teste | Resultado |
|---|---|
| Sintaxe PHP | 30/30 arquivos aprovados |
| Sintaxe JS e escopo do editor simulado | 6 verificações aprovadas |
| Política de versões sintéticas | 9/9 aprovadas |
| Traduções | 111 chaves em cada um dos 5 catálogos MO; placeholders conferidos |
| Migração de identidade | 26 verificações com banco simulado, incluindo aplicação/reversão, falha de gravação, drift e bloqueios |
| Lógica local | OK 36 local checks with simulated GLPI 11 contracts; no real core, DB or HTTP. |

A versão 11 deriva do plugin 1.3.0 fornecido. Foram revisados também os contratos de Answer, AbstractCommand e DBmysql de GLPI 11.0.13 no código-fonte oficial. A distribuição executável completa GLPI 11 não foi fornecida nesta conversa; os testes que dependem das classes reais (tests/run.php, tests/destination-batch.php e tests/locales.php) permanecem para execução no ambiente de homologação. Os resultados anteriores arquivados não constituem testes da nova identidade.

## Homologação ainda necessária para as duas versões

- Instalação/ativação real e funcionamento com PHP/DB/web do GLPI correspondente.
- Formulário novo e formulário migrado: pesquisa, seleção, obrigatoriedade, condições, acesso e validação de associação ao grupo.
- Editor de aprovação, abertura de chamado e aprovação real; clonagem, exportação e importação.
- Alternância de idioma de usuários reais, inclusive mensagens AJAX e Select2.
- Migração e reversão em cópia restaurável da base, com backup, ambiente offline e manutenção. Não execute testes que criam fixtures em produção. Veja UPGRADE.md.

## Comandos locais
```bash
php tests/migration.php
php tests/offline.php
node tests/editor-scope.js
python3 tests/locales.py
php tests/run.php /caminho/para/glpi
php tests/locales.php /caminho/para/glpi
php tests/destination-batch.php /caminho/para/glpi
```
Os três últimos requerem as classes reais do GLPI compatível. O arquivo `tests/README-integration.md` descreve a suíte que grava apenas em ambiente descartável, nunca em produção.
