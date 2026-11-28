# Testes — ST Users by Group 2.0.0 (GLPI 12)

Resultados desta compilação em `tests/results/current/`. PHP 8.4.24 CLI, Node.js 22 e Python 3. A suíte não usou o banco de dados do usuário.

| Teste | Resultado |
|---|---|
| Sintaxe PHP | 37/37 arquivos aprovados |
| Sintaxe JS e escopo do editor simulado | 6 verificações aprovadas |
| Política de versões sintéticas | 9/9 aprovadas |
| Traduções | 115 chaves em cada um dos 5 catálogos MO; placeholders conferidos |
| Migração de identidade | 26 verificações com banco simulado, incluindo aplicação/reversão, falha de gravação, drift e bloqueios |
| Lógica local | OK 45 local checks with simulated GLPI/Symfony contracts; no real core, database or HTTP. |
| Código real GLPI 12.0.2 fornecido | 128/128 verificações isoladas; 0 consultas ao banco |
| Preflight | 23 classes carregadas, sem boot de banco |
| Compilador de consultas real | 106 verificações de pesquisa, sem execução SQL |
| Editor de condições e formulário | 90 verificações com contratos simulados |
| Contratos JSON simulados | 18 cenários aprovados |
| Auditoria | 9 verificações simuladas |
| Traduções pelo helper Gettext GLPI e Laminas reais | 15 verificações |
| Lote de aprovação | 1001 IDs em 3 consultas simuladas; nenhum SQL |

A distribuição GLPI 12.0.2 enviada pelo usuário foi usada diretamente para testes de contratos e do compilador de consultas. A versão antiga 2.0.2 teve funcionamento confirmado pelo usuário; a versão de nova identidade ainda não foi executada em instalação web. A suíte de contratos emite avisos de depreciação de métodos de inspeção Symfony usados apenas pelo teste, registrados em arquivo separado.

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

No GLPI 12 também: `php tests/preflight.php /caminho/para/glpi` e `php tests/search-criteria.php /caminho/para/glpi`.
