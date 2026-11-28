# Compatibilidade e limitações — 1.2.0

| Campo | Situação |
|---|---|
| GLPI | 11.0.0 até 11.0.98, limite superior 11.0.99 exclusivo |
| GLPI 11.0.12 | Corrigido bloqueio de whitelist da 1.1.0; APIs fundamentais verificadas com fonte oficial |
| GLPI 11.0.8/11.0.11 | Evidências históricas de testes da 1.1.0; nova edição exige regressão |
| GLPI 11.0.0 | `QuestionTypeValidationInterface` ausente; validação no `prepareEndUserAnswer()` do plugin, antes da persistência |
| GLPI 11.0.1 em diante | Interface de validação nativa é implementada quando disponível, além da revalidação antes de persistir |
| GLPI 11.1/12 e GLPI 10 | Fora da faixa; recusados |
| PHP | >=8.2, mais requisitos do GLPI instalado |
| Dados | Sem novas tabelas, colunas ou migrations; classe persistida mantida |

## Contratos conferidos no código oficial

- `QuestionTypesManager::registerPluginCategory`, `registerPluginQuestionType` e `isValidQuestionType`: GLPI 11.0.0 e 11.0.12.
- `QuestionTypeValidationInterface`: ausente em GLPI 11.0.0 e presente em 11.0.1 e 11.0.12. Adaptado pelo ponto de entrada `QuestionType/UserFromGroup.php` sem renomear o tipo persistido.
- `ValidationField` com estratégia `SPECIFIC_ANSWERS`: GLPI 11.0.1 e 11.0.12, integrando a resposta `{itemtype: User, items_id: ID, label: ...}` sem alterar o método nativo.
- `AbstractQuestionType`, `QuestionTypeInterface`, `ConditionValueTransformerInterface`, `FormAccessParameters`: código oficial 11.0.0/11.0.1/11.0.12 consultado.

Verificações em tempo de execução recusam contratos/rotas/estratégias essenciais ausentes. Uma checagem estática não detecta mudanças semânticas no core, no HTML/Twig, no JavaScript, no banco real, nas regras de perfis ou na rotina de atualização dos plugins.

## Garantia / homologação

Não há garantia técnica de **100% em toda e qualquer versão atual ou futura** sem executar testes reais contra essas distribuições. Esta edição resolve a recusa explícita da 11.0.12 e aumenta a abrangência do código. As versões futuras 11.0.x requerem homologação; o escopo 11.0.0 requer teste específico do fluxo de resposta. O ambiente real GLPI 11.0.12, seu banco de dados, permissões e plugins de terceiros **não** foram acessados na execução desta tarefa.

Fontes: https://github.com/glpi-project/glpi/tree/11.0.12 ; https://github.com/glpi-project/glpi/tree/11.0.0 ; https://github.com/glpi-project/glpi/tree/11.0.1 ; https://github.com/pluginsGLPI/empty/blob/main/setup.php.tpl
