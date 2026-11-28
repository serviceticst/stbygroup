> Versão 1.3.0: roteiro de integração preservado; **não executado nesta entrega** por ausência de banco e servidor GLPI completos. Os números históricos abaixo são de releases anteriores.

# Testes de integração com banco descartável

`integration.php` executa verificações com as classes e o banco reais de uma instalação GLPI de teste. Ele cria dados sintéticos, simula sessões pelas APIs internas e chama a política, o repositório, o tipo de pergunta, os controladores e os hooks do plugin. Na **1.1.0**, inclui pesquisa de nome/login/email, tooltip mínimo, interseção de entidades do perfil ativo, paginação sem texto ou de um caractere, permissões do editor de condições e referências a perguntas nas aprovações nativas. Não testa autenticação por senha, transporte HTTP ou comportamento visual do navegador.

## Preparação

Use uma instalação nova e isolada de **GLPI 11 estável compatível (priorize 11.0.8 e 11.0.13 para esta revisão)**, sem dados de produção. Instale e ative `stusuariosgrupo` nessa cópia. Mantenha os defaults da instalação: usuário administrador de ID 2 com perfil 4, perfil de autosserviço de ID 1 e perfil de ID 3 existente. O PHP CLI precisa dos requisitos normais da versão de GLPI e de permissão de escrita nos diretórios de sessão, cache e logs dessa cópia.

O banco precisa se chamar exatamente `stug_1108`, `stug_11011` ou ter um nome da forma `stug_test_<sufixo>`, com sufixo não vazio composto de letras minúsculas, números ou `_`. Todas as tabelas devem usar InnoDB. O teste recusa os demais nomes e mecanismos de armazenamento. **Não renomeie um banco operacional para contornar essa proteção.**

As credenciais são lidas exclusivamente da configuração normal do GLPI informado. O arquivo de teste não contém usuário, senha, endereço de banco ou acesso remoto embutidos. Nenhuma configuração do GLPI é alterada para permitir a execução.

## Execução explícita

A partir do diretório do plugin na cópia descartável:

```bash
php tests/integration.php /caminho/para/glpi-teste --apply-fixtures > resultado-integracao.json
```

Sem `--apply-fixtures`, o teste sai antes de inicializar o GLPI. Antes de criar dados, verifica a versão, o nome do banco, as tabelas, o plugin ativo e os defaults esperados. A opção significa que o operador escolheu deliberadamente uma instalação descartável para criar os fixtures; ela não torna seguro usar uma instalação operacional.

O programa escreve um aviso de execução no `stderr` e o relatório JSON no `stdout`. Códigos de saída: `0` para todas as verificações aprovadas com limpeza confirmada; `1` para falha de teste ou de limpeza; `2` para argumentos ou condições de preparação recusados. Uma falha durante a inicialização do próprio GLPI pode encerrar o PHP antes de produzir o relatório.

## Dados criados e limpeza

Os fixtures têm prefixo aleatório `STSEC-` e incluem entidades, grupos, usuários, emails, autorizações de perfil, associações diretas, formulários, perguntas e configurações de destinos. O teste também altera apenas seus próprios fixtures para verificar exclusão, desativação e revogação de acesso. Não cria chamados, solicitações definitivas de aprovação nem conjuntos de respostas de formulários. O ciclo de criação efetiva, clonagem, exportação e importação possui teste separado.

As alterações do banco ficam em uma transação revertida no bloco `finally`. Após o rollback, o teste consulta os IDs criados e as relações dependentes para confirmar que não restaram registros. O campo `remaining_fixture_rows_after_rollback` deve conter somente zeros, e `fixture_transaction_rolled_back` deve ser `true`. Uma falha nessa verificação aparece no relatório; o teste não tenta ocultá-la com exclusões adicionais.

**Logs em arquivo, arquivos de sessão, alterações de cache e lacunas nas sequências `AUTO_INCREMENT` não são revertidos pela transação.** O cache nativo é limpo ao final para remover referências a entidades transitórias. Interrupção abrupta do processo, problemas no banco ou hooks de outros plugins podem impedir partes da finalização; por isso a instalação deve ser descartável e isolada. Não execute a suíte em paralelo com uso interativo dessa cópia.

O teste de caracteres literais altera temporariamente o `sql_mode` da própria conexão para incluir `NO_BACKSLASH_ESCAPES` e o restaura em `finally`. Não altera o modo global do servidor. A aplicação distribuída não altera nenhum SQL mode.

## Resultados por versão do plugin

Em 22/10/2026, a suíte da **versão 1.0.0** executou **80/80 verificações aprovadas em GLPI 11.0.8 e 80/80 em GLPI 11.0.11**, com PHP 8.3.6 e MariaDB 10.11.14. Os 11 contadores de registros/relacionamentos após rollback foram zero nas duas versões. Essas evidências permanecem em `results/1.0.0/`.

Em **23/10/2026**, a suíte da **versão 1.0.1** executou **126/126 verificações aprovadas em GLPI 11.0.8 e 126/126 em GLPI 11.0.11**, com PHP 8.3.6 e MariaDB 10.11.14. O rollback foi confirmado e os **11 contadores de registros/relacionamentos retornaram zero** nas duas bases. Os relatórios estão em `results/1.0.1/security-11.0.8.json` e `results/1.0.1/security-11.0.11.json`.

As verificações introduzidas na 1.0.1 incluem raiz visualmente selecionada com filha autorizada no perfil ativo, exclusão de autorizações de outros perfis, recursividade do perfil/formulário/grupo, revogação após consulta, perfil/entidade inexistentes, escopo raiz `0`, interseção vazia, manutenção da ACL nativa e pesquisa sem texto ou de um caractere. A paginação sem texto foi exercitada com 45 integrantes elegíveis, em páginas de 20, 20 e 5 resultados, além da página vazia posterior.

Em **23/10/2026**, a suíte atual da **versão 1.1.0** executou **208/208 verificações aprovadas em GLPI 11.0.8 e 208/208 em GLPI 11.0.11**, com PHP 8.3.6 e MariaDB 10.11.14. O rollback foi confirmado e os **15 contadores de registros/relacionamentos retornaram zero** nas duas bases. Os relatórios estão em `results/1.1.0/security-11.0.8.json` e `results/1.1.0/security-11.0.11.json`.

Além dos controles anteriores, a 1.1.0 verifica pesquisa parcial por login mesmo com nome real, emails principal/alternativo, fallback quando nenhum email é padrão, tooltip vazio para conta sem email e exclusão de candidatos bloqueados mesmo quando o email coincide. Confere homônimos com IDs internos distintos, nomes sem sufixo de ID, payload `id/text/title`, ausência do tooltip no snapshot e preservação de rótulos históricos. As 45 pessoas da prova de paginação possuem dois emails cada: a busca que coincide com ambos produz as mesmas páginas de 20/20/5 sem duplicação.

As verificações de aprovação cobrem os formatos nativos de configuração do editor e do banco, edições parciais, referência à pergunta do mesmo formulário, preservação de referências nativas, IDs não canônicos, mudança de formulário e tentativas de usar flags de importação/clonagem como dispensa de autorização. O controlador é exercitado com administrador, autosserviço, sessão anônima, CSRF ausente, IDs vinculados incorretamente e parâmetros extras. O editor de condições também é testado para negar sessões sem edição e preservar uma referência indisponível sem revelar o nome atual. Essas chamadas usam os objetos reais e os controladores diretamente; transporte HTTP e navegador possuem relatórios separados.

As medições sintéticas históricas de desempenho são relatadas separadamente; este arquivo não realiza teste de carga, concorrência ou estresse.

Os testes isolados sem banco continuam em `run.php` e podem ser executados separadamente:

```bash
php tests/run.php /caminho/para/distribuicao/glpi
```
