# Testes e homologação — 1.3.0

Data: 25/11/2026. Ambiente de análise: PHP CLI 8.4.24 e Node.js 22.16.0; pacotes GLPI enviados pelo solicitante. O PHP disponível não possui as extensões mysqli e intl, não há servidor MySQL/MariaDB nem instalação GLPI operacional. Não foi possível obter demais distribuições pelo ambiente de execução (DNS externo indisponível). Não se executou instalação, atualização, submissão autenticada, SQL real ou navegador real nesta revisão.

## Execuções efetivas

| Suíte | Resultado |
|---|---|
| `tests/run.php` — classes reais GLPI 11.0.8 | 122/122; zero operações DB |
| `tests/run.php` — classes reais GLPI 11.0.13 | 122/122; zero operações DB |
| `tests/compatibility-smoke.php` — números sintéticos | 12 casos OK; nenhum core inexistente aceito |
| `tests/destination-batch.php` | OK nos dois cores, iterador simulado; 1001 IDs em 3 consultas simuladas, vazio em 0 |
| `tests/editor-scope.js` | 6 verificações com DOM simulado OK |
| PHP lint | 25 arquivos sem erros sintáticos |
| JS syntax | 2 arquivos OK |

O teste isolado da aprovação executa `ValidationField::applyConfiguratedValueToInputUsingAnswers` real, com `AnswersSet`/`Answer` e configuração em memória: verifica ID do aprovador, etapa de validação, resposta opcional vazia e coexistência com ator nativo. Não cria TicketValidation nem chamados no banco. As verificações de segurança isoladas exercitam rejeição anônima, métodos HTTP, IDs inválidos, snapshots, escopo explícito e registro do tipo. Não demonstram autenticação real, ACLs com dados persistidos, CSRF no transporte HTTP, funcionamento do Select2 real, tempo de consulta em banco ou concorrência.

Evidências novas em `tests/results/1.3.0/`. As evidências anteriores foram preservadas, mas não são testes da versão 1.3.0.

## Repetir testes isolados

```bash
php tests/run.php /caminho/para/glpi
php tests/destination-batch.php /caminho/para/glpi
GLPI_TEST_VERSION=11.0.13 php tests/compatibility-smoke.php
node --check public/js/validation-questions.js
node tests/editor-scope.js
```

## Matriz obrigatória antes de produção

1. Em instalação descartável de cada versão pretendida, instalar GLPI com requisitos oficiais, criar banco isolado, instalar/ativar plugin 1.3.0 e verificar diagnóstico. Para teste de atualização, carregar dados sintéticos com plugin 1.2.0, guardar hashes/contagens e substituir pela nova versão. Confirmar que perguntas, destinos, configurações, respostas e histórico permanecem íntegros.
2. Executar `php tests/integration.php /caminho/para/glpi-teste --apply-fixtures` somente em instalação descartável, banco `stug_test_<sufixo>` ou nomes autorizados, conforme `tests/README-integration.md`. Conferir rollback, resultados e ausência de fixtures remanescentes. Nunca executar em produção. A suíte não inclui todos os fluxos de navegador.
3. No navegador: criar/editar pergunta, selecionar grupo, salvar/reabrir, pesquisa vazia, um caractere, nome/login/e-mail, paginação, escolha única, seleção obrigatória/opcional, labels com HTML, expiração de sessão, CSRF inválido e chamadas com IDs de outro formulário.
4. Testar respondente autosserviço, editor, perfis distintos, entidade raiz/filhas/irmãs, recursividade, revogação de direitos e associação removida entre seleção e envio. Validar que nenhum usuário não elegível é exposto ou persistido. Testar acesso direto por token conforme ACL nativa.
5. Criar chamados fictícios com destino e etapas de validação por respostas específicas; combinar com atores e templates nativos, adicionar/remover etapa, salvar/reabrir; testar clonagem e importação/exportação (inclusive etapas e templates no 11.0.13). Verificar aprovador real e ausência de alterações indevidas em outros atores. Testar condições de igualdade, diferença, vazio e não vazio; conferir tags e respostas históricas.
6. Testar formulário somente nativo, outras telas e plugins ativos; confirmar que salvamento normal funciona. Simular falha de rede da rota de aprovação: ponte mantém bloqueio protetivo de salvamento do editor até recarregar, evitando perda de IDs não hidratados; essa proteção preexistente também pode atingir destinos nativos naquele editor, não outras páginas. Confirmar comportamento esperado.
7. Medir consultas/latência e concorrência com grupos representativos; analisar logs PHP/GLPI, verificar ausência de erros e avisos novos, sem enviar notificação para destinatários reais. Testar reversão com backup coerente.

**Gate de produção:** todos os testes funcionais acima aprovados, diagnóstico sem erros, backup restaurável, sem regressões observadas e aceite do responsável. Não aprovar produção apenas pela faixa de versão ou pelos testes isolados.
