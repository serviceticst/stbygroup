> **Arquivo histórico:** para a versão 1.3.0, consulte [COMPATIBILITY-1.3.0.md](COMPATIBILITY-1.3.0.md), [TESTING-1.3.0.md](TESTING-1.3.0.md) e [RELATORIO-TECNICO-1.3.0.md](RELATORIO-TECNICO-1.3.0.md). Os resultados abaixo não são evidência de execução desta edição.

> **Resultados e descrições históricos (v1.1.0 ou anteriores).** Para a nova faixa GLPI 11.0.x da v1.2.0, veja [TESTING-1.2.0.md](TESTING-1.2.0.md) e [COMPATIBILITY-1.2.0.md](COMPATIBILITY-1.2.0.md).

# Arquitetura — ST Usuários por Grupo 1.1.0

## Objetivo e limites

O plugin adiciona o tipo **Usuário de um grupo** aos formulários nativos do GLPI. Cada pergunta seleciona um único usuário, dentre os membros diretos de um grupo salvo pelo administrador. A pesquisa e o envio aplicam a mesma política de elegibilidade no servidor.

O plugin utiliza as estruturas de perguntas e respostas do GLPI. Não cria tabelas, índices, serviços, sincronização de membros, tarefas automáticas ou autenticação própria. Não depende do Formcreator. Não altera o core, os tipos de pergunta existentes, chamados antigos ou destinos de outros formulários.

O suporte desta versão está limitado ao GLPI **11.0.8 e 11.0.11**. A declaração e os pontos de compatibilidade estão em [COMPATIBILITY.md](COMPATIBILITY.md). Os resultados executados, com seus limites, estão em [TESTING-1.1.0.md](TESTING-1.1.0.md).

## Componentes

| Componente | Responsabilidade |
|---|---|
| `setup.php` | Metadados, requisitos e registro da categoria, pergunta e hooks oficiais |
| `hook.php` | Instalação e desinstalação sem migração; aviso na desativação |
| `QuestionType/Category` | Categoria **ST Usuários por Grupo** no editor |
| `QuestionType/UserFromGroup` | Contrato nativo da pergunta, renderização, validação, formatação, condições e transporte de referências |
| `QuestionType/GroupConfig` | Configuração JSON restrita ao campo `groups_id` |
| `AccessPolicy` | Autenticação, contexto persistido da pergunta, acesso ao formulário, entidade e grupo |
| `QuestionGuard` | Validação contextual no salvamento da pergunta por hooks `PRE_ITEM_ADD` e `PRE_ITEM_UPDATE` |
| `QuestionContext` | Objetos validados de pergunta, formulário e grupo, e lista não vazia das entidades permitidas |
| `UserRepository` | Consultas de leitura, elegibilidade, pesquisa paginada e rótulos |
| `Input` | Leitura estrita de IDs inteiros positivos |
| `Controller/UserLookupController` | Endpoint autenticado de pesquisa e respostas JSON |
| `Condition/UserConditionHandler` | Igualdade/diferença por ID e editor com a consulta restrita do plugin |
| `Controller/ValidationQuestionsController` | Descoberta de perguntas de aprovação para editores do formulário |
| `Validation/DestinationGuard` | Validação das referências de aprovação nos hooks nativos de destino |
| `public/js/validation-questions.js` | Acrescenta opções ao seletor nativo de perguntas e restaura a seleção persistida |
| `RateLimiter` | Janela de requisições por sessão |
| `Audit` | Eventos técnicos limitados, sem respostas, nomes de usuários ou termos pesquisados |
| `Compatibility` | Lista explícita das versões permitidas e presença dos contratos essenciais |
| `Diagnostics` e `Console/DiagnoseCommand` | Inspeção de leitura e identificação dos formulários dependentes |
| `templates/question_admin.html.twig` | Seleção nativa de grupo no editor |
| `templates/question_enduser.html.twig` | Campo Select2 de seleção única e mensagens de estado |

As classes usam o namespace `GlpiPlugin\Stusuariosgrupo`. O carregamento segue o mecanismo de plugins do GLPI; o `composer.json` documenta o mapeamento PSR-4, sem bibliotecas adicionais de produção.

## Integração no editor

`plugin_init_stusuariosgrupo()` registra instâncias da categoria e do tipo em `QuestionTypesManager`. A consulta de usuários não ocorre durante esse registro. Nenhum JavaScript é incluído globalmente pelo plugin.

O editor recebe um campo de grupo nativo com o marcador `data-glpi-form-editor-specific-question-extra-data`. O controlador de edição do próprio GLPI transforma esse campo no `extra_data` da pergunta. A configuração é validada por `validateExtraDataInput()` e normalizada por `prepareExtraData()`.

O contrato nativo de validação de `extra_data` recebe apenas um array; não recebe a pergunta nem seu formulário. Por isso, `QuestionGuard` acrescenta a validação do contexto completo pelos hooks oficiais de criação e atualização. Os hooks retornam imediatamente para qualquer objeto que não seja uma pergunta deste tipo. Para a pergunta do plugin, verificam o formulário de origem, o formulário de destino se houver mudança de seção, a permissão de edição e a aplicabilidade do grupo à entidade do formulário.

Ao reabrir a pergunta, o dropdown considera a entidade proprietária do formulário. Para um modelo de pergunta ainda não vinculado a um objeto persistido, utiliza a entidade ativa do administrador; a verificação contextual definitiva ocorre no salvamento. Campos desconhecidos e configuração inválida não geram uma consulta irrestrita.

Não há usuário predefinido na versão 1.1.0. Valores recebidos por parâmetros de predefinição da URL também não são aplicados. Cada preenchimento exige uma seleção atual quando a pergunta for obrigatória.

## Fluxo de pesquisa

1. O GLPI renderiza a pergunta pelo contrato `renderEndUserTemplate()`.
2. O plugin recupera a pergunta persistida, valida o contexto e apresenta o campo pesquisável.
3. O navegador envia `form_id`, `question_id`, `term` e `page` para a rota `/lookup`, sob o diretório web efetivo do plugin.
4. O kernel do GLPI aplica autenticação e CSRF. O controlador também confirma a sessão, o plugin ativo, a versão permitida, o método HTTP e o token CSRF de AJAX.
5. O controlador rejeita parâmetros inesperados e confirma que a pergunta pertence ao formulário informado.
6. `AccessPolicy` carrega o grupo da configuração salva. O navegador não informa um grupo alternativo, entidades ou condições de consulta.
7. `UserRepository` consulta somente os membros elegíveis e devolve a página com `id`, `text`, `title` (e-mail do tooltip) e indicador de próxima página.

A rota é declarada sem restrição de método no atributo Symfony para contornar o tratamento de incompatibilidade de método observado no roteador de plugins das duas versões. A primeira operação do controlador exige **POST** e responde **405**, com `Allow: POST`, para os demais métodos. Autenticação e CSRF permanecem no fluxo nativo. A justificativa detalhada está em [COMPATIBILITY.md](COMPATIBILITY.md).

O Select2 utiliza os recursos já fornecidos pelo GLPI. O código do campo é emitido somente quando a pergunta é renderizada. Os rótulos são inseridos como texto e o e-mail como atributo `title`, sem depender de uma eventual configuração global de escape do Select2. Nome, sobrenome e login são pesquisados por ocorrência parcial; endereços de e-mail são consultados por subquery de IDs. Os e-mails de apresentação são resolvidos em uma consulta adicional apenas para os até 20 usuários da página.

## Política de entidade e elegibilidade

O contexto de pesquisa é a interseção entre as **entidades autorizadas ao respondente no perfil ativo**, o escopo do formulário e o escopo do grupo. A entidade atualmente selecionada na interface não substitui essa lista de autorizações. A raiz pode permanecer selecionada enquanto uma pergunta de formulário filho autorizado é preenchida.

`Profile_User::getEntitiesForProfileByUser($usersId, $activeProfileId, true)` consulta os vínculos reais do usuário naquele perfil. O argumento `true` inclui descendentes somente quando o vínculo é recursivo. Não são unidos os perfis disponíveis em `glpiprofiles`, nem usadas APIs que agreguem todos os perfis do usuário.

Sejam `A` as entidades autorizadas no perfil ativo, `F` a entidade do formulário e seus descendentes quando ele for recursivo, e `G` o escopo equivalente do grupo. `AccessPolicy` produz `entityIds = A ∩ F ∩ G`, filtra entidades inexistentes e rejeita resultado vazio. A entidade raiz `0` é um ID válido; usuários, perfis, perguntas e grupos continuam exigindo IDs positivos. O grupo também precisa ser aplicável à entidade proprietária do formulário.

| Objeto | Condição aplicada |
|---|---|
| Sessão | Autenticada; perfil ativo válido; autorizações desse perfil lidas do banco |
| Formulário | Não excluído; escopo com interseção autorizada não vazia; políticas nativas de acesso satisfeitas |
| Grupo | Existente; aplicável à entidade proprietária do formulário e participante da interseção permitida |
| Usuário | Ativo, não excluído, dentro do período de validade e diferente da conta técnica de sistema configurada no GLPI |
| Associação ao grupo | Registro direto em `glpi_groups_users` para o grupo salvo |
| Perfil do usuário selecionável | Ao menos um vínculo com perfil existente aplicável a uma entidade de `entityIds`, usando a restrição nativa e sua recursividade |

Recursividade de entidade não inclui membros de grupos filhos. O conjunto consultado continua sendo o dos membros diretos do grupo configurado, cruzado com os perfis aplicáveis a `entityIds`. O perfil do candidato não precisa ser o mesmo perfil do respondente: a primeira autorização determina onde o respondente pode consultar; a segunda confirma a elegibilidade da pessoa selecionada nesse escopo.

O repositório entrega ao DBAL a lista explícita não vazia e usa `getEntitiesRestrictCriteria(..., true, true)`: recursividade habilitada e `complete_request=true`. A lista não é substituída por `''` ou por um filtro dependente de `glpishowallentities`. Mesmo com essa proteção, uma interseção vazia é negada antes da consulta.

`FormAccessControlManager::canAnswerForm()` recebe o `SessionInfo` original. As políticas nativas continuam usando usuário, perfil e grupos do contexto real; uma ACL por grupos pode depender das entidades visualmente ativas. O plugin não troca entidade/perfil, não amplia os grupos da sessão e não modifica o catálogo nativo para obter uma concessão. A pré-visualização continua sujeita ao direito real de atualização do formulário; o envio não herda esse desvio.

A entidade de um chamado que venha a ser criado não amplia esta pesquisa. A aprovação é configurada explicitamente no destino nativo; a seleção não concede direitos de aprovador nem altera solicitantes, observadores ou técnicos.

## Fluxo de envio

O GLPI recebe a resposta pelos nomes nativos `answers_<id da pergunta>`. O tipo implementa dois pontos oficiais:

- `validateAnswer()` retorna um `ValidationResult` para as mensagens de validação do formulário.
- `prepareEndUserAnswer()` repete a autorização, validação de formato e elegibilidade imediatamente antes da construção da resposta persistida, dentro da transação iniciada pelo GLPI.

A segunda verificação é necessária: nas duas versões analisadas, o validador geral do GLPI ignora alguns valores considerados vazios por `empty()`. O plugin não permite que `0`, `"0"`, booleanos ou arrays contornem a validação final. Uma pergunta opcional pode produzir resposta vazia; uma pergunta obrigatória não pode.

Não há substituição silenciosa de usuário. Se uma associação deixar de ser elegível entre a pesquisa e o envio, a resposta é rejeitada na nova verificação. A transação, persistência do conjunto e criação dos destinos continuam sob responsabilidade do GLPI.

## Dados persistidos

O GLPI salva a configuração na própria pergunta:

```json
{"groups_id": 24}
```

O GLPI salva a referência do usuário na resposta nativa:

```json
{
  "itemtype": "User",
  "items_id": 17,
  "label": "Ana de Teste"
}
```

Os números e o nome acima são exemplos fictícios. O ID e o rótulo são construídos no servidor a partir de um usuário elegível. O campo `label` é um snapshot mínimo da identificação mostrada no envio. Remover o usuário do grupo, desativá-lo, renomeá-lo ou excluir seu cadastro posteriormente não reescreve a resposta histórica.

Uma resposta opcional sem seleção é armazenada como string vazia, e não como `null`: a reconstrução de `Answer` do GLPI rejeita `raw_answer = null`. O formatador do plugin retorna texto simples; a classe `Answer` do GLPI aplica o escape de HTML.

A exibição histórica depende de o GLPI ainda conseguir carregar a pergunta e o tipo. Excluir a pergunta ou remover o plugin pode impedir a apresentação amigável pelo core, mesmo que o JSON continue preservado. Os procedimentos operacionais precisam considerar essa dependência.

## Condições, destinos, importação e duplicação

As condições disponíveis são vazio/não vazio, visibilidade e igualdade/diferença por ID real. `UserConditionHandler` implementa `ConditionHandlerInterface`; o motor `Engine` nativo chama seu comparador tanto com o ID escalar do preenchimento como com o snapshot persistido. O template emite os campos nativos `[itemtype]=User` e `[items_id]`, ambos com `data-glpi-conditions-editor-value`. O editor exige autorização real de edição e usa o mesmo `/lookup` restrito, sem dropdown geral de usuários.

As tags nativas inserem a identificação selecionada na descrição. Para aprovações, a 1.1.0 estende a descoberta de perguntas no seletor de **Resposta de perguntas específicas** por `ADD_JAVASCRIPT` e um endpoint exclusivo de edição. O seletor, os nomes dos campos e o JSON de configuração continuam nativos. O guard valida o vínculo da pergunta ao formulário no servidor. O JavaScript acompanha novas linhas e o conteúdo carregado por AJAX, sem substituir a execução do destino.

`ValidationFieldStrategy::SPECIFIC_ANSWERS` já aceita a resposta `{itemtype: User, items_id: ID, label: ...}`. `ValidationField` produz `_validation_targets` e o GLPI cria o registro de aprovação na transação nativa do destino. Não há implementação paralela de `TicketValidation`, herança de classe final, substituição global ou alteração de core. A cópia remapeia as referências personalizadas de perguntas com `CloneMapper`, porque o campo nativo não declara esse remapeamento no contrato de clone; a importação utiliza `DatabaseMapper`. Solicitante, observador e técnico não são ampliados nesta versão.

A exportação converte o ID do grupo em seu nome completo e declara uma `DataRequirementSpecification`. A importação usa o `DatabaseMapper` oficial para resolver o grupo na instalação de destino. IDs numéricos de outra instalação não são reaproveitados. Referências não resolvidas bloqueiam a importação até serem tratadas no fluxo nativo. A duplicação na mesma instalação preserva a configuração e continua sujeita à verificação contextual do grupo. As condições com `User/items_id` também viram requisitos de dados nativos na exportação, para que o usuário seja resolvido na instalação de destino. Rótulos históricos não são reescritos, inclusive os antigos com `(#ID)`.

## Desempenho e operação

A abertura do campo consulta a primeira página sem exigir texto. A busca aceita de 0 a 100 caracteres e no máximo 10 termos; um caractere também é válido. Termo vazio dispensa somente o filtro textual, preservando todos os filtros de autorização, grupo, entidade e elegibilidade. O campo aguarda 300 ms após a digitação. As páginas contêm até 20 resultados, com limite de 50 páginas por pesquisa; a consulta lê até 21 linhas para determinar se existe uma próxima página. Há limite de 60 requisições por sessão numa janela móvel de 60 segundos, inclusive consultas sem texto.

As consultas usam `DISTINCT` para evitar repetição por múltiplos vínculos de perfil. Não são carregados todos os usuários ao abrir o formulário. A implementação não mantém cache próprio de membros ou autorizações; utiliza os mecanismos nativos de contexto e hierarquia do GLPI.

`Diagnostics` permite identificar perguntas dependentes sem modificá-las. Na desativação, o plugin emite um aviso; o callback nativo não fornece veto por retorno booleano. O GLPI pode omitir perguntas de tipos inativos, razão pela qual os formulários dependentes devem ser retirados de uso antes da desativação ou remoção. Consulte [UPGRADE.md](UPGRADE.md).

## Fontes dos contratos

A análise utilizou os arquivos anexados das versões 11.0.8 e 11.0.11, especialmente:

- `src/Glpi/Form/QuestionType/QuestionTypesManager.php`, `QuestionTypeInterface.php`, `AbstractQuestionType.php` e `QuestionTypeValidationInterface.php`;
- `src/Glpi/Form/Question.php`, `Answer.php` e `AnswersHandler/AnswersHandler.php`;
- `src/Glpi/Form/AccessControl/FormAccessControlManager.php`;
- `src/Profile_User.php`, método `getEntitiesForProfileByUser()`; `src/Session.php`, métodos de perfil, entidades e `getCurrentSessionInfo()`;
- `src/DbUtils.php`, métodos `getEntitiesRestrictCriteria()`, `getSonsOf()` e `getAncestorsOf()`;
- `src/Glpi/Form/Export/Context/DatabaseMapper.php`;
- `src/Glpi/Form/Destination/CommonITILField/ITILActorField.php`, `ValidationField.php`, `ValidationFieldStrategy.php`, `ValidationFieldConfig.php` e `src/Glpi/Form/Form.php`;
- `src/Glpi/Form/Condition/ConditionHandler/ConditionHandlerInterface.php`, `Condition/Engine.php` e `Export/Serializer/FormSerializer.php`;
- `src/UserEmail.php`, `src/User.php` e `src/Glpi/DBAL/QuerySubQuery.php`;
- `src/Glpi/Kernel/Listener/RequestListener/PluginsRouterListener.php`;
- `public/js/modules/Forms/EditorController.js`.

Referências públicas: [repositório GLPI 11.0.8](https://github.com/glpi-project/glpi/tree/11.0.8), [GLPI 11.0.11](https://github.com/glpi-project/glpi/tree/11.0.11) e [documentação oficial de plugins](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/index.html).
