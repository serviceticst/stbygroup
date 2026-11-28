> **Arquivo histórico:** para a versão 1.3.0, consulte [COMPATIBILITY-1.3.0.md](COMPATIBILITY-1.3.0.md), [TESTING-1.3.0.md](TESTING-1.3.0.md) e [RELATORIO-TECNICO-1.3.0.md](RELATORIO-TECNICO-1.3.0.md). Os resultados abaixo não são evidência de execução desta edição.

> **HISTÓRICO — v1.1.0.** Este relatório descreve a versão anterior. Para a edição 1.2.0, leia [COMPATIBILITY-1.2.0.md](COMPATIBILITY-1.2.0.md). Não use o whitelist antigo como requisito da edição nova.

# Compatibilidade — ST Usuários por Grupo 1.1.0

## Suporte declarado

| Item | Declaração desta versão |
|---|---|
| GLPI permitido | **11.0.8 e 11.0.11**, por lista explícita |
| GLPI 11.0.9 e 11.0.10 | Não liberados por esta versão do plugin; não foram os pacotes usados na validação |
| Futuras versões 11.0.x | Exigem nova revisão e atualização deliberada da lista de compatibilidade |
| GLPI 10, 11.1 e 12 | Não suportados |
| PHP mínimo | 8.2, conforme `src/autoload/constants.php` de ambas as distribuições analisadas |
| PHP executado no laboratório | 8.3.6 |
| Banco do laboratório sintético | MariaDB 10.11.14; isso não equivale a homologação de todas as versões de MySQL/Percona |
| Formulários | Nativos do GLPI 11; sem dependência do Formcreator |

O intervalo de metadados `min = 11.0.8` e `max = 11.0.12` acompanha o limite superior exclusivo usado pelo gerenciador de plugins. A verificação de pré-requisitos e `Compatibility::isSupported()` restringem efetivamente a execução às duas versões explicitamente avaliadas. O intervalo não autoriza versões intermediárias nem significa suporte automático a correções futuras.

O GLPI estabelece seus próprios requisitos de PHP, banco e extensões. O plugin não amplia esse suporte. Não é necessário executar `composer install` para adicionar bibliotecas de produção do plugin.

## Pacotes analisados e integridade

| Anexo recebido | SHA-256 |
|---|---|
| `glpi-11.0.8(1).tgz` | `1be4b08dde96c4bc62dfd6a64d1704f335b7bf6ff5c88c9b51d25e2f41d0b420` |
| `glpi-11.0.11(3).tgz` | `b918b1df4900e008cfc02d84bc9c57eae661e7075465f50b301ec5582b134de2` |

Esses hashes identificam os arquivos recebidos nesta análise. Não constituem, por si, uma verificação de assinatura do fabricante. O código de produção do plugin não contém cópias dessas distribuições.

## Contratos comuns às duas versões

Os arquivos das primeiras seis linhas abaixo são idênticos entre os dois anexos. A análise foi feita sobre os arquivos reais, não apenas sobre nomes encontrados na documentação.

| Contrato | Assinatura ou comportamento utilizado |
|---|---|
| `QuestionTypesManager` | `registerPluginQuestionType(QuestionTypeInterface): void` e `registerPluginCategory(QuestionTypeCategoryInterface): void` |
| `QuestionTypeInterface` | Contratos de renderização, configuração, resposta, condições, exportação e importação |
| `AbstractQuestionType` | Implementação base sem predefinições e sem acesso anônimo por padrão |
| `QuestionTypeValidationInterface` | `validateAnswer(Question, mixed): ValidationResult` |
| `QuestionTypeCategoryInterface` | `getLabel(): string`, `getIcon(): string`, `getWeight(): int` |
| `Answer` | JSON da resposta, reconstrução e escape do resultado formatado |
| `JsonFieldInterface` | `jsonDeserialize(array): self` e serialização JSON da configuração |
| `Question` | `prepareExtraData`, `validateExtraDataInput`, resolução do tipo registrado e dados dinâmicos de importação/exportação |
| `AnswersHandler` | `prepareEndUserAnswer()` executado antes da persistência, dentro da transação de respostas/destinos |
| `FormAccessControlManager` | `canAnswerForm(Form, FormAccessParameters): bool` |
| `Profile_User` | `getEntitiesForProfileByUser($users_id, $profiles_id, $child = false)`; com `true`, expande somente vínculos recursivos do perfil informado |
| `Session` e `SessionInfo` | Perfil ativo e contexto nativo de ACL; sem alterar entidade ou grupos da sessão |
| `DbUtils` | `getEntitiesRestrictCriteria($table, $field, $value, $is_recursive, $complete_request)` com lista explícita não vazia e quinto argumento `true` |
| `DatabaseMapper` | Resolução de referências por tipo/nome e mapa explícito da instalação de destino |
| `CommonDBTM` e hooks oficiais | Validação contextual em `PRE_ITEM_ADD` e `PRE_ITEM_UPDATE`, limitada ao tipo do plugin |

A solução utiliza a menor combinação necessária desses contratos. Não herda `QuestionTypeItem` ou `AbstractQuestionTypeActors`, não substitui classes globais e não acessa métodos privados.

## Diferenças identificadas no GLPI

| Componente | Mudança de 11.0.8 para 11.0.11 | Decisão no plugin |
|---|---|---|
| `Question.php` | Acrescenta validação de valores predefinidos por `PredefinedValueValidationInterface` | Sem valores predefinidos ou preenchimento por URL; não depende dessa interface ausente na .8 |
| `AnswersHandler.php` | Mantém a exceção original quando o próprio rollback falha | Mesmo ponto de validação anterior à persistência nas duas versões |
| `Form.php` | Ajuste equivalente no tratamento de rollback | Nenhum tratamento por versão necessário |
| `SubmitAnswerController.php` | Ajusta a preferência de notificação ao delegar o preenchimento | O plugin não altera delegação |
| `FormActorsDropdown.php` | Vincula parâmetros do dropdown a token IDOR | O plugin usa endpoint próprio e configuração persistida da pergunta |
| `QuestionActorsDropdownController.php` | Valida o token IDOR antes de consultar atores | Não reutiliza esse endpoint para pesquisar usuários do grupo |
| `AbstractQuestionTypeActors.php` | Acrescenta placeholder para limpar uma seleção única | Campo próprio com Select2; classe não herdada |
| `QuestionTypeAssignee.php` e `ITILActorField.php` | A permissão de atribuição passa a considerar a entidade real do destino, calculada antes dos atores | Solicitante/observador/técnico mantêm o comportamento anterior; aprovações usam o campo `ValidationField` |
| `ITILActorFieldStrategy.php` | Ajustes de notificação do usuário atual e descarte de referência 0 | Não utilizado pelo tipo do plugin |
| `QuestionTypeItem.php` e tipos de seleção | Mudanças de rótulos, tradução e identificação de objetos | Não copiados nem herdados para executar a busca |

Essas diferenças mostram por que a equivalência de uma classe base não basta para declarar equivalência funcional de todos os fluxos do GLPI.

## Revisão de entidades da versão 1.0.1

O método `Profile_User::getEntitiesForProfileByUser()` mantém a mesma implementação nas duas distribuições: `src/Profile_User.php:788` na 11.0.8 e `:794` na 11.0.11. Ele consulta o banco por usuário e perfil, e inclui descendentes somente dos vínculos recursivos quando o terceiro argumento é `true`. Essa API evita agregar permissões de outros perfis.

`Session::getActiveEntities()` descreve a seleção visual corrente, enquanto `glpiprofiles` contém vários perfis. Nenhum dos dois substitui diretamente o conjunto de autorizações do perfil ativo usado na correção. A interseção com os escopos de formulário/grupo e a presença real das entidades são verificações adicionais do plugin. A raiz `0` permanece válida; resultado vazio é negado.

O gerenciador `canAnswerForm()` é idêntico nas duas versões e não possui verificação própria de entidade. A ACL continua recebendo o `SessionInfo` original. As listas por grupos dependem dos grupos carregados na sessão: a .11 usa `Group::getGroupsAncestorsIds()` no lugar do laço equivalente da .8. A mudança de escopo não autoriza substituir esse contexto nem contornar uma negação nativa.

`getEntitiesRestrictCriteria()` possui atalhos baseados na sessão quando a lista é omitida/vazia. O plugin passa uma lista explícita não vazia e `complete_request=true`, preservando a recursividade dos vínculos do candidato e impedindo a perda acidental da restrição. Os métodos ficam em `src/DbUtils.php:908` na .8 e `:953` na .11.

O catálogo nativo continua usando as entidades visualmente ativas para localizar formulários. A correção afeta a autorização e a elegibilidade da pergunta; não modifica o catálogo, a entidade selecionada ou a política de pré-visualização.

## Compatibilidade do endpoint e método HTTP

Foi observado no laboratório que o roteamento de plugins pode transformar uma incompatibilidade de método HTTP em erro 500 quando o atributo de rota restringe métodos. Nos anexos, `PluginsRouterListener.php` captura `ResourceNotFoundException`, mas não converte `MethodNotAllowedException` numa resposta 405. Os arquivos desse listener são iguais nas duas versões e já atualizam o contexto do roteador com a requisição recebida.

Para manter o tratamento previsível sem alterar o core, a rota `/lookup` é registrada com o atributo nativo e a política `Firewall::STRATEGY_AUTHENTICATED`, sem a propriedade `methods`. O controlador começa verificando `Request::isMethod('POST')`. Requisições de outros métodos recebem **405** e o cabeçalho **`Allow: POST`**, antes de qualquer consulta.

Essa adaptação é local ao controlador do plugin. Ela não desativa o firewall, CSRF ou os controles de sessão do GLPI, e não altera rotas de outros módulos. Os testes isolados invocam o controlador com GET, HEAD, PUT, PATCH, DELETE e OPTIONS. A validação HTTP completa do laboratório e seus resultados estão em [TESTING.md](TESTING.md).

## Integrações suportadas e limites nativos

| Recurso | Situação arquitetural |
|---|---|
| Pergunta própria no editor nativo | Implementado pelos contratos oficiais |
| Seleção única e busca de membros diretos | Implementado com endpoint próprio autenticado |
| Validação no envio e antes da persistência | Implementado por interfaces nativas |
| Referência ao User e snapshot da identificação | Persistidos no JSON nativo das respostas |
| Texto da resposta em tags de descrição | Usa o `AnswerTagProvider` nativo |
| Condições vazio/não vazio, visibilidade e igualdade/diferença por User ID | Handlers nativos e seletor restrito do plugin |
| Duplicação na mesma instalação | Configuração nativa preservada, com verificação contextual |
| Exportação/importação do grupo | Requisito por nome completo e resolução pelo `DatabaseMapper` |
| Aprovação por resposta de pergunta específica | Integração do seletor, guard de referências e execução nativa por `ValidationFieldStrategy` |
| Solicitante, observador e técnico | Mantêm a limitação anterior de classes nativas exatas |
| Predefinição de usuário | Não implementada; seleção atual obrigatória quando o campo for obrigatório |
| Usuários de grupos filhos | Não incluídos |
| Acesso anônimo | Negado para a pergunta e endpoint |

### Por que não herdar um tipo nativo de ator

`Form::getQuestionsByTypes()` compara `get_class()` com as classes solicitadas. Os seletores de `ITILActorField` e `ValidationField` pedem tipos nativos fixos. Consequentemente, uma subclasse de `QuestionTypeItem` ou de um tipo de ator não passa automaticamente a aparecer nas opções de destino.

Há verificações `instanceof` em partes posteriores do processamento, mas elas não corrigem a limitação do seletor. Na 1.1.0, a descoberta de perguntas de validação é ampliada por JavaScript registrado no hook oficial, um endpoint somente de edição e validação de referências nos hooks de destino. O campo de validação nativo, seu JSON e a execução permanecem intactos. Seu runtime já aceita o snapshot `User/items_id` produzido pelo plugin.

Os quatro contratos `ValidationField`, `ValidationFieldStrategy`, `ValidationFieldConfig` e `ValidationFieldStrategyConfig` foram comparados nas duas distribuições. A extensão não usa métodos privados, não substitui a classe final e não cria um segundo campo de aprovação. As novas condições usam `ConditionHandlerInterface`, e as referências a usuários são remapeadas por `FormSerializer`/`DatabaseMapper`.

### Ausência do plugin e acesso público

`Section::getQuestions()` omite perguntas cujo tipo não esteja registrado. Desativar ou remover o plugin pode, portanto, deixar um formulário utilizável sem a pergunta personalizada. O editor possui aviso de perguntas inválidas, mas isso não substitui a retirada dos formulários dependentes de uso antes da operação.

Para acesso anônimo, o GLPI também omite tipos cujo `isAllowedForUnauthenticatedAccess()` é falso. O plugin não transforma automaticamente o formulário inteiro em privado. Um formulário que dependa desta seleção deve ser configurado para acesso autenticado pelo administrador.

O JSON histórico é preservado pelo plugin. A formatação nativa posterior depende da existência da pergunta e do tipo, conforme `Answer::getFormattedAnswer()`.

## Evidência disponível

### Revisão 1.1.0 — 23/10/2026

Os resultados de sintaxe, pesquisa/e-mail, segurança, configuração de aprovação, condições, envio e execução nativa estão em [TESTING-1.1.0.md](TESTING-1.1.0.md). Os relatórios desta entrega ficam em `tests/results/1.1.0/`. As tabelas abaixo são registros históricos das versões anteriores e não substituem os testes da nova integração.

### Revisão 1.0.1 — 23/10/2026

As duas distribuições receberam a mesma revisão de fontes e execuções próprias da 1.0.1, com PHP 8.3.6 e MariaDB 10.11.14 no laboratório sintético.

| Verificação | GLPI 11.0.8 | GLPI 11.0.11 |
|---|---|---|
| Contratos e classes reais, sem banco | 91 aprovadas; 0 falhas | 91 aprovadas; 0 falhas |
| Segurança com kernel, sessão e banco reais | 126 aprovadas; 0 falhas | 126 aprovadas; 0 falhas |
| Clone, importação/exportação e ciclo de respostas | 37 aprovadas; 0 falhas | 37 aprovadas; 0 falhas |
| Atualização nativa 1.0.0 → 1.0.1 | Plugin ativo; 6 tabelas preservadas | Plugin ativo; 6 tabelas preservadas |
| Sintaxe do pacote | 18 arquivos PHP sem erro | 18 arquivos PHP sem erro |
| Integridade dos arquivos de core fornecidos nos TGZ | 3.877 arquivos iguais | 3.888 arquivos iguais |
| Navegador e transporte HTTP da correção | 29 aprovadas; 0 falhas | 29 aprovadas; 0 falhas |

A suíte de segurança confirmou rollback e 11 contadores de fixtures iguais a zero. O ciclo de formulários não apresentou falha de limpeza. A atualização preservou contagens e hashes dos registros nas seis tabelas verificadas. A integridade foi comparada com os arquivos reais dos TGZ, tanto na extração original quanto na cópia instalada, nos diretórios explicitados em [TESTING.md](TESTING.md); não houve alteração do core. Essas verificações não incluem homologação na infraestrutura da Service TIC nem autorizam extrapolar para outras versões do GLPI.

O navegador confirmou o cenário de autosserviço com raiz selecionada e formulário filho autorizado, a abertura sem texto, a busca de um caractere, três páginas de 20/20/5 integrantes, rejeições de acesso e envio nativo com AnswersSet/Ticket, sem erros JavaScript. Na 11.0.8, a suíte final foi executada após `php bin/console cache:clear`: o cache Twig anterior ainda mostrava a dica antiga. A limpeza nativa passou a integrar os procedimentos de atualização desta entrega.

Os relatórios desta revisão ficam em `tests/results/1.0.1/`. O escopo, as limitações e a situação final da interface estão na seção própria de [TESTING.md](TESTING.md).

### Evidências históricas 1.0.0 — 22/10/2026

Os resultados quantitativos abaixo pertencem à **versão 1.0.0**. São preservados como histórico e não substituem as execuções próprias da revisão.

| Verificação | GLPI 11.0.8 | GLPI 11.0.11 |
|---|---|---|
| Código-fonte e contratos relevantes | Analisado estaticamente | Analisado estaticamente |
| Carregamento de classes e assinatura dos contratos | Validado por teste automatizado com classes reais | Validado por teste automatizado com classes reais |
| Suíte isolada `tests/run.php` | 88 verificações aprovadas em PHP 8.3.6 | 88 verificações aprovadas em PHP 8.3.6 |
| Registro nativo da categoria e pergunta | Validado na suíte isolada | Validado na suíte isolada |
| Instalação e ativação do plugin | Executadas no laboratório sintético com banco | Executadas no laboratório sintético com banco |
| Desativação, desinstalação e reinstalação 1.0.0 | Executadas; 19 tabelas nativas preservadas | Executadas; 19 tabelas nativas preservadas |
| Duplicação, exportação/importação e respostas nativas | 37 verificações aprovadas pelas APIs públicas | 37 verificações aprovadas pelas APIs públicas |
| Elegibilidade, entidades, persistência e HTTP com banco | Resultados consolidados em `TESTING.md` | Resultados consolidados em `TESTING.md` |
| Editor completo, navegador, temas e dispositivos | Consulte os testes efetivamente registrados em `TESTING.md` | Consulte os testes efetivamente registrados em `TESTING.md` |
| Instância real da Service TIC e plugins coexistentes | Pendente de homologação | Pendente de homologação |
| Futuras atualizações | Não declaradas compatíveis | Não declaradas compatíveis |

Os 88 testes isolados não inicializam uma instalação web, não conectam ao banco e não substituem o GLPI por stubs. Carregam as classes e bibliotecas reais de cada distribuição, exercitando entradas, contratos, registro, serialização, condições, mapper, limites e negações anônimas. As conclusões funcionais com banco e navegador são retiradas de suas próprias suítes, descritas em `TESTING.md`, e não inferidas desse número.

## Segurança do core

O [anúncio oficial do GLPI 11.0.11](https://github.com/glpi-project/glpi/releases/tag/11.0.11) identifica a versão como atualização de segurança e inclui correção de SQL Injection no dropdown de atores de formulários. O plugin não corrige nem neutraliza vulnerabilidades de outras partes do GLPI 11.0.8. A atualização do core deve ser conduzida separadamente, com backup, homologação e revisão dos demais plugins.

## Como liberar uma versão futura

1. Obter a distribuição exata da nova versão e registrar seu hash.
2. Comparar os contratos listados neste arquivo, o roteador de plugins e o processamento de respostas, incluindo valores vazios e rollback.
3. Verificar a política nativa de sessão, CSRF, entidades, perfis e importação/exportação.
4. Executar a suíte isolada usando o `vendor/autoload.php` da nova distribuição.
5. Executar os testes de integração de `TESTING.md` com banco descartável e dados fictícios.
6. Validar editor, pesquisa, envio, histórico, duplicação, importação, destinos, desativação e coexistência dos plugins usados pela organização.
7. Só após os resultados, atualizar a lista explícita de versões, documentação, testes e versão do pacote.

Não basta mudar o `max` de `setup.php`. O projeto não contém uma permissão genérica para todas as versões 11.0.x.

## Fontes e referências

- [GLPI 11.0.8 — código oficial](https://github.com/glpi-project/glpi/tree/11.0.8).
- [GLPI 11.0.11 — código oficial](https://github.com/glpi-project/glpi/tree/11.0.11).
- [Desenvolvimento de plugins — documentação oficial](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/index.html).
- [Formulários — documentação oficial](https://help.glpi-project.org/documentation/modules/administration/forms).
- [Tag Management 2.14.8 — referência solicitada](https://github.com/pluginsGLPI/tag/tree/2.14.8): a referência de changelog da linha 2.14 indica suporte ao GLPI 11 e pergunta nativa de tags. O código exato 2.14.8 não pôde ser obtido pelas tentativas realizadas, incluindo os endpoints de download; nenhuma implementação foi copiada ou presumida a partir dele. Não foi substituído por 2.15.0 ou pela branch principal.
- [Example — setup.php da branch principal](https://github.com/pluginsGLPI/example/blob/main/setup.php): na consulta realizada durante este desenvolvimento, declarou `PLUGIN_EXAMPLE_MIN_GLPI = 12.0.0` e máximo `12.0.99`. Por esse motivo, a branch atual foi excluída como referência de implementação para GLPI 11. Nenhum código de produção deste pacote foi copiado dela.

As referências complementam o estudo dos anexos, que são a fonte concreta das assinaturas utilizadas.
