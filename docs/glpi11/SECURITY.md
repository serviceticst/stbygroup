> **Arquivo histórico:** para a versão 1.3.0, consulte [COMPATIBILITY-1.3.0.md](COMPATIBILITY-1.3.0.md), [TESTING-1.3.0.md](TESTING-1.3.0.md) e [RELATORIO-TECNICO-1.3.0.md](RELATORIO-TECNICO-1.3.0.md). Os resultados abaixo não são evidência de execução desta edição.

> **Resultados e descrições históricos (v1.1.0 ou anteriores).** Para a nova faixa GLPI 11.0.x da v1.2.0, veja [TESTING-1.2.0.md](TESTING-1.2.0.md) e [COMPATIBILITY-1.2.0.md](COMPATIBILITY-1.2.0.md).

# Segurança — ST Usuários por Grupo 1.1.0

## Escopo

Este documento descreve os controles implementados e suas limitações. Não constitui certificação de segurança nem substitui os resultados de homologação da instalação. As versões permitidas são GLPI 11.0.8 e 11.0.11; a matriz desta revisão está em [TESTING-1.1.0.md](TESTING-1.1.0.md) e os contratos em [COMPATIBILITY.md](COMPATIBILITY.md).

O objetivo de segurança é permitir que um respondente autorizado selecione uma pessoa elegível dentro do contexto de uma pergunta salva, sem obter uma ferramenta geral de pesquisa de usuários. O grupo pertence à configuração administrativa; não é escolhido pelo respondente.

## Modelo de autorização

### Configuração pelo administrador

A configuração aceita apenas `groups_id`, como ID inteiro positivo. Exige sessão autenticada, direito nativo de criação ou atualização de formulários, existência do grupo, direito de leitura sobre ele e acesso à sua entidade.

Os hooks oficiais de criação e atualização complementam a validação com o contexto da pergunta: o administrador precisa poder editar o formulário real ao qual a seção pertence. Numa atualização que altere a seção, são verificados os contextos original e de destino. O grupo deve ser aplicável à entidade proprietária do formulário. O hook é restrito à classe exata da pergunta do plugin.

Essa verificação não confere direitos administrativos ao respondente nem modifica permissões de grupos, perfis ou usuários.

### Pesquisa e preenchimento

Antes da pesquisa e da aceitação da resposta, o plugin verifica:

1. Autenticação nativa e plugin ativo.
2. Perfil ativo válido e autorizações atuais do respondente nesse perfil, lidas do banco.
3. Pergunta recuperada novamente do banco, com a classe exata do plugin.
4. Vínculo entre pergunta, seção e formulário; o endpoint também confere o `form_id` informado.
5. Formulário não excluído e interseção não vazia entre entidades autorizadas, escopo do formulário e escopo do grupo.
6. Políticas nativas `FormAccessControlManager::canAnswerForm()`.
7. Configuração JSON válida, com grupo existente e aplicável ao contexto.
8. Elegibilidade atual do usuário dentro desse grupo e do conjunto permitido de entidades.

O endpoint não aceita `groups_id`, entidade, tipo arbitrário de objeto ou condições SQL. Acrescentar parâmetros inesperados produz erro de validação; alterar um ID não amplia o escopo consultado.

Uma autorização para preencher o formulário permite somente a consulta desta pergunta. Perfis de autoatendimento não recebem o direito global de listar usuários. A funcionalidade utiliza a autorização contextual do formulário, sem executar pesquisas sob identidade administrativa.

### Pré-visualização

A renderização e a pesquisa podem admitir a pré-visualização de um formulário por quem tenha direito de atualização sobre aquele formulário específico. A condição é calculada no servidor; não existe parâmetro HTTP para solicitar esse privilégio. A preparação de uma resposta para persistência utiliza a política normal de preenchimento, sem esse desvio de pré-visualização.

O token nativo de acesso direto é aceito somente como string limitada a 128 bytes, pelos mecanismos de acesso do GLPI. Um token explicitamente malformado não recorre silenciosamente ao token anteriormente salvo na sessão. O plugin não cria tokens de autenticação próprios.

## Entidades e perfis

A política preservada da 1.0.1 recupera as entidades autorizadas com `Profile_User::getEntitiesForProfileByUser($userId, $activeProfileId, true)`. A API filtra usuário e **perfil ativo**; inclui descendentes apenas dos vínculos recursivos. Não usa a união de todos os perfis do respondente. Uma permissão disponível somente em outro perfil não participa da consulta.

A lista é cruzada com a aplicabilidade do formulário e do grupo: cada objeto abrange sua própria entidade e, somente se recursivo, os descendentes. O grupo continua obrigado a ser aplicável à entidade proprietária do formulário. Entidades inexistentes são removidas e interseção vazia é negada. A raiz `0` é uma entidade válida, sem significar autorização universal.

Um candidato precisa ter associação direta ao grupo e vínculo com perfil existente aplicável a pelo menos uma entidade dessa interseção. A consulta usa `getEntitiesRestrictCriteria()` sobre `glpi_profiles_users`, com lista explícita não vazia, herança recursiva e `complete_request=true`. O perfil do candidato não precisa ser igual ao perfil ativo do respondente; sua aplicabilidade é verificada dentro do escopo já autorizado. Apenas participar do grupo não permite atravessar essa fronteira.

A checagem de lista não vazia é obrigatória: os helpers do core possuem atalhos para o contexto de todas as entidades e para parâmetros omitidos. Nenhuma autorização usa `''`, uma lista vazia ou um parâmetro enviado pelo navegador como substituto da interseção.

A entidade visualmente ativa deixa de bloquear, por si só, um formulário filho autorizado. A ACL do formulário permanece separada e recebe `Session::getCurrentSessionInfo()` sem modificações. Os grupos desse objeto são carregados pelo GLPI conforme o contexto ativo; políticas por grupos ou de outros plugins podem negar o formulário mesmo com interseção de entidades não vazia. O plugin respeita essa decisão, não troca a entidade, não amplia grupos da sessão e não altera o catálogo.

Não se incluem membros de grupos filhos ou relacionados. A recursividade do grupo nas entidades não equivale à recursividade de sua hierarquia de grupos.

| Exemplo | Comportamento |
|---|---|
| Raiz selecionada; perfil ativo autorizado no formulário filho | Pode consultar membros elegíveis desse contexto, se a ACL nativa permitir |
| Formulário e grupo recursivos em ancestral | A consulta cobre somente a parte do escopo autorizada no perfil ativo |
| Autorização da entidade existe apenas em outro perfil | Negado; os perfis não são unidos |
| Grant local na raiz sem recursividade | Não autoriza entidades filhas |
| Grupo de uma entidade irmã incompatível com o formulário | Negado |
| Membro do grupo sem perfil aplicável à interseção permitida | Excluído dos resultados e rejeitado no envio |
| Membro apenas de um grupo filho | Não incluído |

A entidade de um destino que venha a criar chamado não autoriza consultas adicionais. A 1.1.0 permite configurar a pergunta como origem de um aprovador pelo campo nativo de validação. Isso não altera a elegibilidade do campo geral nem concede direitos de aprovação ao escolhido. A permissão de agir na aprovação continua sendo controlada pelo GLPI.

## Validação da resposta e integridade

O parser de IDs aceita somente inteiros positivos ou sua representação decimal canônica. Rejeita zero, negativos, booleanos, floats, notação científica, prefixos, espaços, arrays, objetos, valores acima de `PHP_INT_MAX` e conteúdo de injeção.

`validateAnswer()` e `prepareEndUserAnswer()` executam a mesma resolução segura. A segunda ocorre antes da persistência, dentro da transação de respostas do GLPI. Ela cobre inclusive os valores que o validador geral do GLPI pode ignorar por considerá-los vazios.

A resposta só é aceita se o usuário estiver ativo, não excluído, dentro das datas de validade, fora da conta técnica de sistema configurada no GLPI, associado diretamente ao grupo e com perfil aplicável. Remoção do grupo ou desativação antes do envio exige nova seleção. Não há cache persistente próprio de membros ou autorizações e não há troca silenciosa do usuário recebido.

Para pergunta opcional, ausência de seleção é representada por string vazia. Para pergunta obrigatória, essa ausência é rejeitada. Arrays continuam inválidos, mesmo que contenham apenas um usuário.

O plugin não faz inserções SQL diretas sobre tabelas nativas. A configuração e a resposta são persistidas pelos mecanismos de perguntas e conjuntos de respostas do GLPI. A instalação e desinstalação não alteram esquemas nem eliminam respostas, perguntas ou chamados.

## SQL Injection e tratamento da pesquisa

As consultas são construídas com os critérios e as funções do DBAL do GLPI. Os campos, tabelas e operadores são definidos pelo código. Entradas externas não fornecem fragmentos SQL, condições, nomes de tabela ou nomes de coluna.

A busca utiliza `QueryFunction::locate()` para tratar o termo como valor e procurar uma ocorrência textual. `%` e `_` são caracteres literais de pesquisa, e não curingas para ampliar artificialmente a consulta. Quando há mais de uma palavra, todos os termos precisam encontrar correspondência nos campos permitidos.

Os rótulos usam nome e sobrenome, com login como fallback visual somente quando ambos faltam. A pesquisa contempla nome, sobrenome, login e endereços de e-mail, inclusive alternativos. O filtro por e-mail usa `Glpi\DBAL\QuerySubQuery` dentro dos critérios externos de elegibilidade; múltiplos e-mails não multiplicam linhas nem páginas.

Cada resultado contém somente `id`, `text` e `title`. `title` é o e-mail padrão ou o primeiro cadastrado, seguindo a preferência de `UserEmail::getDefaultForUser`; a consulta em lote recebe apenas os IDs da página já autorizada. O endereço do tooltip não é anexado ao nome nem gravado como campo de contato no snapshot. Não são devolvidos telefone, lista de endereços, perfil ou cartão HTML. A consulta contextual autorizada segue a exposição mínima dos seletores nativos; não concede leitura administrativa geral do cadastro. O ID é usado internamente e não é acrescentado ao rótulo.

A pesquisa aceita de 0 a 100 caracteres em UTF-8, rejeita caracteres de controle e limita bytes, número de termos e paginação. Ao abrir o campo, o termo vazio solicita a primeira página já autorizada; a busca de um caractere também é permitida. Nenhuma ausência de texto retira filtros de grupo, perfil, entidade ou elegibilidade. O limite é de 20 resultados por página e 50 páginas por pesquisa; para grupos maiores ou consultas amplas, o usuário deve refinar o texto.

## XSS e dados mostrados ao usuário

As mensagens e atributos são produzidos por templates Twig com escape contextual. Os resultados do Select2 são construídos com `.text()` e o tooltip com `.attr('title', ...)`; nomes e e-mails não são interpretados como HTML. Mensagens de erro de AJAX são atribuídas por `textContent`.

`formatRawAnswer()` retorna texto simples e o tipo não implementa `RawAnswerIsHtmlInterface`. A classe `Answer` do GLPI aplica o escape ao texto antes de sua apresentação nos mecanismos nativos de resposta e tags.

O snapshot da identificação é calculado no servidor, não aceito do navegador. Mudanças posteriores no usuário ou grupo não alteram o texto histórico. O snapshot contém ID e identificação mínima; não armazena o campo de e-mail/tooltip separadamente, tokens, senha ou lista de integrantes. Se não houver nome/sobrenome, o fallback visual é o login, que pode ser um endereço de e-mail.

## CSRF, sessão e endpoint

O endpoint usa o controlador, roteador, sessão e firewall nativos. A política do controlador exige autenticação. O kernel valida o CSRF de AJAX pelo cabeçalho `X-Glpi-Csrf-Token`; o controlador confere novamente o token com preservação, conforme o contrato nativo para requisições AJAX concorrentes.

O método permitido é POST. Uma verificação explícita no início do controlador devolve 405 para outros métodos. Essa opção evita o comportamento de erro 500 do roteador de plugins ao não tratar adequadamente um método incompatível nas versões analisadas, sem retirar qualquer controle de autenticação ou CSRF.

Respostas de pesquisa usam `Cache-Control: no-store, private` e `X-Content-Type-Options: nosniff`. Não há CORS aberto, endpoint anônimo ou autenticação paralela.

## Configuração de aprovações e condições

A descoberta de perguntas para a validação usa endpoint POST autenticado, protegido por CSRF e limitado a quem pode editar o formulário real. O destino deve pertencer ao mesmo formulário. Os hooks nativos de criação/edição do destino verificam as referências personalizadas no servidor; o navegador não é a autoridade de autorização. Não são criadas aprovações manualmente por hooks de chamados. A resposta já revalidada pelo plugin é consumida por `ValidationFieldStrategy::SPECIFIC_ANSWERS`.

Condições de igualdade/diferença comparam apenas IDs positivos. O editor resolve a pergunta persistida por UUID, exige atualização do formulário e reutiliza `AccessPolicy` e `/lookup`. Se uma referência salva deixar de ser elegível, o editor preserva o ID com rótulo genérico, sem consultar ou revelar o nome fora do escopo. Referências nativas `User/items_id` permitem ao GLPI remapear o usuário na importação.

## Abuso, enumeração e desempenho

O plugin restringe a enumeração ao conjunto autorizado da pergunta, mas não promete impedir que um usuário autorizado percorra muitos nomes desse conjunto. A 1.0.1 permite explicitamente a consulta sem texto ao abrir o campo. Essa escolha amplia a facilidade de navegação dentro do conjunto autorizado, mantendo os limites de página e requisições. Não é possível obter dados de outro grupo por um parâmetro de pesquisa.

A rota de usuários `/lookup` tem limite de **60 requisições por sessão numa janela móvel de 60 segundos**. A rota administrativa `/validation-questions` exige edição do formulário e CSRF; ela não usa esse limitador. Excesso recebe 429 e `Retry-After: 60`. O campo também espera 300 ms antes de enviar uma busca. A janela não é um limitador global por conta, IP ou instalação; sessões adicionais possuem suas próprias janelas. Controles de tráfego da infraestrutura continuam relevantes para ataques distribuídos.

As consultas usam índices e associações existentes do GLPI e `DISTINCT` para não repetir um usuário com múltiplos perfis. Não são criados índices nativos, cópias de membros, serviços residentes ou jobs de sincronização. Resultados quantitativos de desempenho só devem ser considerados quando registrados em [TESTING.md](TESTING.md).

## Logs, diagnóstico e privacidade

`Audit` usa `Toolbox::logInFile()` com códigos de evento e, quando disponíveis, IDs estruturais de formulário, pergunta, grupo e entidade. Não inclui termos de pesquisa, usuário escolhido, rótulos, respostas, tokens, cookies, cabeçalhos ou texto bruto de exceção.

Há deduplicação por código durante 60 segundos e limite de códigos recentes por sessão/requisição, para reduzir repetição. A falha de escrita do log não expõe detalhes internos na resposta HTTP. Os próprios logs do GLPI, PHP, servidor web e banco seguem suas configurações independentes.

O comando `plugins:stusuariosgrupo:diagnostico` é de leitura. Pode mostrar títulos e IDs de formulários/perguntas dependentes, pois é uma ferramenta administrativa de manutenção. Sua saída deve ser compartilhada conforme as regras internas da organização. Não lista respostas de usuários nem integrantes dos grupos.

## Importação, desativação e acesso anônimo

O grupo é exportado como requisito de nome completo. A importação precisa resolvê-lo no contexto da instalação de destino por `DatabaseMapper`; IDs de origem não são tratados como IDs locais. Ausência ou ambiguidade deve ser resolvida pelo fluxo nativo antes da importação. Não há criação automática de grupos para sanar a pendência.

Quando o plugin é desativado, o GLPI pode omitir suas perguntas do formulário em vez de impedir todo o preenchimento. A rotina de desativação não possui um veto confiável por retorno booleano. Antes de desativar ou remover, identifique e retire de uso os formulários dependentes, preserve backups e siga [UPGRADE.md](UPGRADE.md).

A pergunta não permite acesso anônimo. Se o administrador publicar o formulário inteiro com acesso anônimo, o comportamento nativo é ocultar esta pergunta para visitantes. Portanto, formulários que dependam dela devem ser configurados para usuários autenticados. O plugin não altera silenciosamente as políticas do formulário.

## Dependência da segurança do GLPI e riscos residuais

O [GLPI 11.0.11 foi publicado como atualização de segurança](https://github.com/glpi-project/glpi/releases/tag/11.0.11), incluindo correção de SQL Injection no dropdown nativo de atores de formulários. Este plugin não reutiliza esse endpoint para sua consulta e não deve ser apresentado como correção das vulnerabilidades existentes no GLPI 11.0.8.

O administrador deve conduzir a atualização do GLPI por procedimento separado, com backup, homologação e avaliação dos demais plugins. Permanecem dependências da sessão, autenticação, permissões, integridade do banco, renderização e atualizações de segurança do próprio GLPI e de sua infraestrutura.

Também permanecem pendentes, até execução na organização, os testes com as entidades reais, perfis efetivos, volume de dados, plugins coexistentes, navegador e procedimentos de operação. Não foi realizado pentest externo ou certificação. O limite de compatibilidade futura é explícito: uma nova versão do GLPI exige revisão dos contratos e repetição dos testes.

## Reporte de vulnerabilidades

Encaminhe o relato por um canal privado de suporte já confirmado com a **Service TIC Soluções Tecnológicas**. O site institucional é [https://servicetic.com.br](https://servicetic.com.br); este pacote não presume um endereço de e-mail de segurança específico.

Informe a versão do plugin, versão exata do GLPI/PHP, cenário, resultado esperado e observado e passos mínimos de reprodução em homologação com dados fictícios. Inclua somente trechos de log sanitizados. Não envie credenciais, cookies, tokens, dumps de produção, listas reais de usuários ou outros dados pessoais desnecessários.

Se a falha estiver no core, a análise deve distinguir o código do plugin do GLPI e usar também o processo de reporte indicado no [SECURITY.md oficial do GLPI](https://github.com/glpi-project/glpi/security/policy). Até a correção, retire de uso apenas os formulários afetados conforme o impacto confirmado e preserve os dados para investigação.
