# Relatório técnico — ST Usuários por Grupo 1.3.0

**Data:** 25/11/2026 | **Origem:** 1.2.0 | **Alvo:** toda a família estável GLPI 11 | **Estado:** candidato para homologação.

## Diagnóstico inicial

O pacote original 1.2.0 já declarava `>=11.0.0 <11.0.99` e não bloqueava 11.0.13 pela numeração. A suíte original foi executada nos dois pacotes enviados e aprovou 102/102 testes isolados em cada um. Portanto, não foi comprovada uma falha específica de execução da 1.2.0 no GLPI 11.0.13. A entrega amplia e reforça a compatibilidade, não atribui um erro inexistente ao core.

## Comparação de código nativo

- `src/Glpi/Form/Question.php`: 11.0.13 acrescenta validação opcional de valor predefinido; o plugin não usa valor predefinido (retorno nulo), preservando a seleção explícita.
- `src/Glpi/Form/AnswersHandler/AnswersHandler.php`: mudanças na indexação concorrente e no tratamento de rollback; plugin não substitui a transação nem a persistência do core.
- `src/Glpi/Form/Destination/CommonITILField/ValidationField.php`: exportação/importação de etapas/templates modificada; a estratégia de resposta específica continua consumindo `{itemtype, items_id}`. A suíte nova exercita o mecanismo nativo em memória.
- `src/Glpi/Form/Condition/ConditionHandler/EmptyConditionHandler.php`: core passou a distinguir zero de vazio; o tipo normaliza IDs inválidos para string vazia, preservando o comportamento.
- `templates/pages/admin/form/form_destination.html.twig` e `templates/pages/admin/form/itil_config_fields/validation.html.twig`: âncoras usadas pela ponte do editor permanecem nas duas distribuições. `Toolbox::getItemTypeFormURL` confirma o caminho `/front/form/form.form.php`.
- `src/Plugin.php`: limite máximo da versão é exclusivo; `11.0.99` não representava toda a linha 11. A limpeza de cache Twig foi alterada no core; o procedimento conserva `cache:clear`.

## Mudanças no plugin

1. `setup.php` e `src/Compatibility.php`: 1.3.0, faixa inteira GLPI 11 estável, rejeição de pré-releases, pré-validação de APIs/assinaturas e reutilização do resultado de suporte na requisição. Assinaturas de extensão capturadas via Reflection foram iguais nas duas distribuições anexadas.
2. `src/QuestionType/UserFromGroup.php`: não declara a classe se requisitos essenciais falharem; evita tentar herdar contrato incompatível nesse ponto de entrada. O core pode omitir tipos indisponíveis, portanto proteger os formulários antes de mudanças.
3. `src/Validation/DestinationGuard.php`: filtra referências pelo tipo em consultas de até 500 IDs; só hidrata objetos personalizados encontrados, reutilizando-os dentro da operação. Validação de vínculo com o formulário e autorização preservada, inclusive detecção de IDs não canônicos e mapper de clone. Destinos sem referências não fazem a consulta nova; destinos nativos válidos com referências não são reescritos. Não há garantia de ganho em banco real sem benchmark.
4. `public/js/validation-questions.js`: observador de mutações limitado ao editor nativo e páginas com accordion já presente. Nenhum observador global nas telas de chamados e demais telas sem editor. Ponte de aprovação preservada; em erro de hidratação continua bloqueando o salvamento daquele editor por proteção contra perda de configuração.
5. `templates/question_enduser.html.twig`: envia explicitamente o CSRF reutilizável nativo, sem criar um token independente nem dispensar a validação do core.
6. `src/Diagnostics.php` e `src/Console/DiagnoseCommand.php`: lista requisitos faltantes; nenhuma migração ou gravação foi adicionada.

## Segurança e integridade

Mantidos autenticação, autorização de edição, CSRF, interseção de escopos de entidade e perfil ativo, grupo persistido, seleção única, conta ativa/não excluída, revalidação antes da persistência, limite de pesquisa e escaping de texto. Não há alterações de core, schema, IDs, dados históricos, arquivos de configuração de infraestrutura ou rotinas globais de chamados. Mantidos nome do plugin e FQCN persistido. Os filtros de usuários e condições não foram reescritos.

## Resultado e ressalvas

122/122 testes isolados em cada GLPI enviado; testes adicionais de política, lotes e JS simulados aprovados; lint PHP/JS aprovado. Não houve execução de GLPI web, MySQL/MariaDB, atualização real do plugin, browser real, testes de carga, integração com outros plugins ou execução de todos os patches 11. Declaração por faixa não garante futuro funcionamento. Consulte TESTING-1.3.0.md e COMPATIBILITY-1.3.0.md para gates e UPGRADE.md para reversão.

Fontes: arquivos enviados, código oficial do GLPI 11.0.0 consultado parcialmente e documentação oficial de requisitos de plugins; release oficial 11.0.13 em https://github.com/glpi-project/glpi/releases/tag/11.0.13.
