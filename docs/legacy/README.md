# ST Usuários por Grupo

**Versão 1.3.0 — Service TIC Soluções Tecnológicas**  
Website: https://servicetic.com.br  
Licença: GPL-3.0-or-later

Plugin para os **formulários nativos do GLPI 11**. Acrescenta a categoria **ST Usuários por Grupo** e a pergunta **Usuário de um grupo** ao editor nativo. O administrador escolhe um grupo existente; o respondente pesquisa e seleciona um único integrante elegível desse grupo.

O plugin não depende de Formcreator, não modifica o core, não cria tabelas, não sincroniza usuários e não altera chamados ou formulários existentes durante instalação/ativação. A configuração e as respostas são gravadas pelo próprio GLPI nos objetos de formulários.

## Compatibilidade da versão 1.3.0

Faixa declarada: GLPI estável `>=11.0.0` e `<12.0.0` (toda a família 11), PHP >=8.2 e requisitos do core. Não há whitelist de patches. Versões de desenvolvimento, GLPI 10 e GLPI 12 são recusados. A verificação de classes, interfaces, métodos, constantes e contratos de extensão nativos evita registrar o tipo quando contratos essenciais incompatíveis forem detectados. Uma mudança de API pode requerer adaptação; a faixa não constitui garantia de funcionamento futuro.

**Validação desta entrega:** 122/122 testes isolados com classes reais do GLPI 11.0.8 e 122/122 com GLPI 11.0.13, PHP CLI 8.4.24. Testes adicionais simulados de escopo JS, consultas em lote e política de versões. Não foi executado um servidor GLPI completo, banco MySQL/MariaDB, navegador real nem instalação/atualização end-to-end nesta revisão. As demais versões da família 11 são alvo, mas não foram homologadas nesta execução. A estratégia de fallback da 11.0.0 permanece; requer teste específico nessa versão.

Consulte [COMPATIBILITY-1.3.0.md](COMPATIBILITY-1.3.0.md), [TESTING-1.3.0.md](TESTING-1.3.0.md) e [RELATORIO-TECNICO-1.3.0.md](RELATORIO-TECNICO-1.3.0.md). Os relatórios de versões anteriores são evidências históricas, não resultados desta edição.

## Estado da entrega

Pacote preparado para homologação; não aprovado para produção sem testes funcionais na infraestrutura de destino. Não salve formulários dependentes se o plugin estiver inativo ou se o tipo não estiver registrado: o editor nativo pode excluir perguntas de tipo desconhecido ao salvar.

## Funcionalidades

- Um grupo por pergunta e uma seleção de usuário por resposta.
- Configuração no editor nativo, usando o seletor de grupos do GLPI.
- Primeira página de usuários ao abrir o campo, sem precisar digitar; pesquisa também aceita um caractere, com espera de 300 ms entre digitação e consulta.
- 20 resultados por página; até 50 páginas por termo. Refine a busca em grupos maiores.
- Somente associação direta ao grupo configurado; grupos filhos não são incluídos.
- Exclui usuários inativos, excluídos, fora da validade da conta, sem autorização aplicável à entidade ou identificados como usuário de sistema do GLPI.
- Pesquisa parcial por nome, sobrenome, login e e-mail, inclusive endereços alternativos, sempre no servidor.
- Opções e seleção exibem somente o nome; o ID continua interno. E-mail padrão (ou primeiro cadastrado) aparece somente ao passar o mouse.
- A pergunta pode fornecer o aprovador em **Etapas de validação > Resposta de perguntas específicas**, pelo fluxo nativo do GLPI.
- Condições nativas de igualdade/diferença com um usuário, comparadas por ID real e com o mesmo seletor restrito ao grupo.
- Validação da associação atual e das permissões no servidor, inclusive novamente antes da persistência.
- Resposta salva com o ID do usuário e um retrato do rótulo calculado no servidor.
- Integração da resposta com a descrição do chamado pelo mecanismo nativo de respostas/tags.
- Exportação/importação com referência de grupo resolvida pelo GLPI, sem transportar IDs como se fossem universais.
- Diagnóstico de leitura para identificar perguntas/formulários dependentes e configurações inválidas.
- Interface em português do Brasil, com catálogos de tradução pelo mecanismo nativo do GLPI.

## Requisitos e versões

| Item | Requisito / limite |
|---|---|
| GLPI | Família 11 estável, mediante contratos nativos; 11.0.8 e 11.0.13 testados isoladamente |
| PHP | A partir de 8.2, atendendo também aos requisitos da versão instalada do GLPI |
| Banco | O mesmo banco usado pelo GLPI; nenhum banco adicional |
| Navegador | Recursos JavaScript, jQuery e Select2 fornecidos pelo GLPI |
| Administrador do formulário | Permissão de edição do formulário e leitura do grupo, dentro das entidades autorizadas |
| Respondente | Sessão GLPI autenticada e acesso ao formulário no contexto permitido |
| Instalação adicional | Não exige Composer, Node, Redis, tarefas agendadas ou serviços externos |

O `setup.php` declara mínimo 11.0.0 e máximo exclusivo 12.0.0. A checagem de contratos é conservadora: uma mudança de assinatura pode recusar ativação mesmo quando uma adaptação simples seria possível. Não ignore o diagnóstico. O GLPI 11.0.13 é uma atualização de segurança publicada em 12/11/2026; mantenha o core atualizado dentro da política de homologação.

## Instalação rápida

1. Identifique a instância de **homologação**, versão do GLPI e PHP usado pelo servidor web.
2. Faça backup do banco, configuração, documentos/arquivos e plugins dessa instância. Confirme que a restauração está disponível.
3. Extraia `stusuariosgrupo-glpi11-v1.3.0.zip` no diretório `plugins` da instalação correta. A estrutura deve terminar em `plugins/stusuariosgrupo/setup.php`, sem um diretório duplicado.
4. Mantenha proprietário, permissões e contexto SELinux coerentes com os plugins existentes. O processo PHP precisa ler o código; não há necessidade de tornar o diretório inteiro gravável nem de usar `777`.
5. Em **Configurar > Plugins**, instale e ative **ST Usuários por Grupo**.
6. Após atualizar uma versão existente, execute `php bin/console cache:clear` na raiz do GLPI, pela conta usual do servidor. A limpeza nativa permite que os templates atualizados sejam utilizados; depois recarregue a página do formulário.
7. Execute o diagnóstico e homologue o fluxo antes de utilizar em produção.

Procedimento detalhado: [INSTALL.md](INSTALL.md). Não há migração de tabelas do plugin.

## Como configurar a pergunta

1. Ative a entidade em que o formulário será administrado. Isso evita selecionar um grupo de um contexto diferente durante a criação de uma pergunta.
2. Acesse **Administração > Formulários** e crie um formulário de teste, ou edite uma cópia autorizada.
3. Adicione uma pergunta, escolha a categoria **ST Usuários por Grupo** e o tipo **Usuário de um grupo**.
4. Informe o título, por exemplo **Qual colaborador necessita de atendimento?**, e a descrição desejada.
5. Em **Grupo permitido**, selecione um grupo já cadastrado, por exemplo **TI - Suporte Interno**.
6. Defina a obrigatoriedade pelo controle nativo da pergunta e salve.
7. Reabra a pergunta e confirme o grupo salvo.
8. Configure o controle de acesso do formulário para usuários autenticados. Depois, ative/publique conforme o fluxo nativo.
9. Preencha com um usuário de teste representativo do perfil de autoatendimento. Abra o campo para ver a primeira página, refine pelo nome se necessário e selecione um resultado.

Não existe valor padrão de usuário nesta versão. Toda resposta exige seleção explícita, exceto perguntas opcionais deixadas vazias.

### O que precisa ser verdadeiro para o usuário aparecer

O usuário precisa satisfazer **todas** as condições abaixo:

1. Ser membro direto do grupo salvo na pergunta.
2. Estar ativo, não excluído e dentro do período de validade definido no GLPI.
3. Ter uma autorização com perfil existente aplicável a pelo menos uma entidade permitida ao **perfil ativo do respondente** que também esteja no escopo do formulário e do grupo. A herança de entidades respeita os vínculos recursivos do GLPI.
4. Não ser o usuário de sistema definido pelo GLPI.
5. Estar em uma consulta cujo formulário e grupo sejam válidos nesse contexto, com o acesso nativo ao formulário autorizado.

A permissão de autoatendimento para preencher esse formulário autoriza somente essa consulta contextual. O plugin não concede leitura administrativa geral de usuários.

### Entidades: política da 1.0.1 preservada na 1.1.0

A seleção considera as entidades autorizadas ao respondente **no perfil atualmente escolhido**, dentro dos limites do formulário e do grupo. Assim, permanecer visualmente na entidade raiz não bloqueia uma pergunta de formulário filho quando esse perfil possui a autorização necessária. Direitos de outros perfis da mesma pessoa não são somados.

| Situação | Comportamento |
|---|---|
| Raiz selecionada; perfil ativo autorizado na entidade do formulário filho | Pode consultar, se a política de acesso do formulário e os demais critérios permitirem |
| Formulário ou grupo marcados recursivos | Abrangem descendentes somente onde houver autorização do perfil ativo |
| Autorização do integrante em ancestral, marcada recursiva | Pode torná-lo elegível numa entidade permitida do formulário/grupo |
| Integrante somente em entidade irmã fora do escopo permitido | Não aparece e não é aceito |
| Autorização da entidade existe apenas em outro perfil do respondente | Não é utilizada |
| Membro de grupo filho, sem associação direta ao grupo escolhido | Não aparece e não é aceito |
| Formulário da raiz sem recursividade | Continua restrito à raiz, mesmo que o respondente possa acessar filhas |

O grupo também precisa ser aplicável à entidade proprietária do formulário. Um grupo exclusivo de uma entidade filha não pode ser vinculado a um formulário da raiz para contornar essa restrição. Se necessário, administre um formulário naquela entidade ou use um grupo ancestral com recursividade apropriada, seguindo a política da organização.

Os controles de acesso do formulário continuam sendo avaliados pelo GLPI na sessão atual. A correção não troca a entidade selecionada, não altera filtros do catálogo e não amplia automaticamente uma autorização por grupo que o GLPI tenha negado nesse contexto.

A entidade do chamado pode ser escolhida por outras configurações de destino. Ela não amplia o conjunto consultado. Quando a pergunta for configurada explicitamente em uma etapa de validação, o destino nativo utiliza o usuário selecionado como alvo da aprovação.

## Resposta, histórico e destino

O GLPI recebe o ID do usuário selecionado e um rótulo mínimo produzido a partir do cadastro no momento do envio. O navegador não fornece esse rótulo. A resposta é persistida pelo `AnswersHandler` nativo, na mesma transação utilizada pelo GLPI para o envio.

Se o integrante for removido do grupo ou desativado **antes do envio**, uma seleção antiga será rejeitada. Se a mudança ocorrer **depois de uma resposta salva**, o plugin não reescreve a resposta histórica.

Para incluir o nome no chamado, use a composição nativa de descrição ou a tag da resposta disponibilizada pelo editor do destino. Não é necessário alterar o objeto Ticket.

A **1.1.0 integra o seletor de perguntas das etapas de validação** e mantém a configuração no campo nativo do destino. O GLPI lê a referência `User/items_id` da resposta e cria a solicitação de aprovação pelo seu fluxo normal. Não há gravação paralela em `TicketValidation` nem alteração do core. Os seletores de solicitante, observador e técnico mantêm o comportamento anterior.

Para configurar: salve a pergunta, abra o destino do formulário, adicione uma etapa de validação, escolha **Resposta de perguntas específicas** e selecione a pergunta do plugin. Salve, reabra e confirme a seleção. Envie um formulário de teste e confira no chamado o usuário e a etapa de aprovação. O aprovador precisa ter, por seus próprios perfis, permissão para validar o tipo de chamado na entidade do destino; a seleção não concede esse direito.

Preserve as perguntas e os arquivos do plugin enquanto suas respostas precisarem ser exibidas. O GLPI pode não formatar uma resposta antiga se a pergunta original tiver sido excluída ou o tipo estiver indisponível. O JSON já salvo não é apagado pelo plugin, e o conteúdo já gravado na descrição de um chamado não é reescrito.

## Condições, duplicação e transporte

A pergunta pode ser usada como critério de visibilidade e criação condicional de destino. Além de vazio/não vazio e visibilidade, oferece **É igual a** e **É diferente de** um usuário do grupo. A comparação é pelo ID real, antes e depois da persistência; nomes iguais não tornam contas diferentes equivalentes. O editor reutiliza a consulta restrita do plugin. Salve a pergunta antes de configurar essas condições.

A condição armazena uma referência nativa `User/items_id`, permitindo ao exportador/importador do GLPI resolver o usuário por requisito de dados. As regras de validação de formato de uma pergunta seguem os operadores que o próprio GLPI permite; a integração de aprovação descrita acima é a de **Etapas de validação**.

Na mesma instalação, a duplicação utiliza o mecanismo nativo e mantém a referência do grupo, sujeita ao contexto de entidade do formulário. Na exportação, o grupo vira uma dependência pelo seu nome completo. Na importação, o GLPI precisa resolver essa referência para o ID local; grupos ausentes ou ambíguos exigem resolução. O plugin não cria o grupo automaticamente e não presume que os IDs sejam iguais em outro GLPI.

## Diagnóstico

Execute na raiz da instalação, com o usuário de serviço apropriado:

```bash
php bin/console plugins:stusuariosgrupo:diagnostico
php bin/console plugins:stusuariosgrupo:diagnostico --json
php bin/console plugins:stusuariosgrupo:diagnostico --form-id=123
```

Troque `123` por um ID real somente se desejar filtrar. O comando verifica versão, registro, interfaces e configuração básica; lista IDs de formulários e perguntas dependentes. Não cria políticas, perguntas, usuários, chamados ou grupos. Não substitui testes de permissões do respondente.

O comando é descoberto enquanto o plugin estiver ativo. Execute e guarde o resultado **antes de desativar**.

Eventos técnicos limitados são escritos pelo mecanismo nativo no log `stusuariosgrupo.log`, dentro de `GLPI_LOG_DIR`. Não são registrados nomes, pesquisas, respostas, tokens ou credenciais. A configuração e a rotação dos logs continuam sob responsabilidade da instalação GLPI.

## Atualização, desativação e reversão

Veja [UPGRADE.md](UPGRADE.md). A instalação/desinstalação não altera os registros nativos pertencentes aos formulários.

**Não desative simplesmente o plugin com formulários dependentes disponíveis ao público interno.** Nas versões analisadas, o GLPI pode omitir perguntas de tipos indisponíveis e permitir que o restante do formulário continue sendo preenchido. O ciclo de vida oficial não oferece um veto confiável por retorno booleano. O plugin avisa, mas não promete impedir a operação.

Liste as dependências, retire esses formulários de uso pelo mecanismo nativo, preserve o backup e só depois desative/remova ou substitua o código. Para reverter, restaure a pasta conhecida do plugin, reative, valide e reabra os formulários. Não apague perguntas nem respostas para fazer a reversão.

## Solução de problemas

| Sintoma | Verificação |
|---|---|
| Plugin não aparece | Estrutura `plugins/stusuariosgrupo/setup.php`, permissões de leitura, versão e instância corretas |
| Ativação recusada | GLPI 11 estável, contratos exigidos e PHP >= 8.2; confira o diagnóstico |
| Tipo não aparece no editor | Plugin ativo, diagnóstico `question_registered=true`, cache nativo atualizado e página recarregada |
| Grupo não aparece para configurar | Ative a entidade do formulário; confirme leitura de grupos e aplicabilidade da entidade/recursividade |
| Configuração recusada | Grupo existe, usuário pode ler o grupo e editar o formulário; grupo aplica-se à entidade proprietária |
| Colaborador não aparece | Confirme associação direta, conta ativa/válida, perfil ativo do respondente e entidades permitidas em comum com o formulário/grupo |
| Usuário foi escolhido mas envio recusado | Refaça a busca: associação, validade, autorização, grupo ou formulário podem ter mudado |
| HTTP 403 / sessão expirada | Reabra o formulário autenticado; verifique controle de acesso e CSRF sem desativar a proteção |
| HTTP 429 | Aguarde um minuto; o limite é compartilhado entre perguntas na mesma sessão |
| Erro de carregamento | Verifique logs nativos e do plugin; confira se o proxy encaminha corretamente `/plugins/stusuariosgrupo/lookup` |
| Campo ausente em acesso anônimo | Comportamento nativo esperado; esta pergunta não permite uso anônimo |
| Campo ausente após desativação | Reative o plugin e retire de uso os formulários afetados antes de outra alteração |
| Pergunta não aparece na etapa de validação | Salve pergunta e destino; confirme plugin 1.3.0 ativo, cache limpo, permissão de editar o formulário e acesso à rota `validation-questions` |
| Aprovação criada, mas usuário não consegue atuar | Confira direito nativo de aprovação para o tipo de chamado e a entidade do destino |
| Tooltip sem e-mail | A conta pode não ter endereço cadastrado; o nome continua disponível |
| Pergunta não aparece no seletor de solicitante/técnico | Limitação documentada dos destinos nativos; use a resposta na descrição |

## Documentação do pacote

- [INSTALL.md](INSTALL.md): instalação e primeira homologação.
- [UPGRADE.md](UPGRADE.md): atualização, dependências e reversão.
- [ARCHITECTURE.md](ARCHITECTURE.md): componentes, contratos e persistência.
- [SECURITY.md](SECURITY.md): autorização, controles e riscos residuais.
- [COMPATIBILITY.md](COMPATIBILITY.md): diferenças verificadas e limites de suporte.
- [TESTING-1.3.0.md](TESTING-1.3.0.md): resultados atuais, limites e roteiro de homologação.
- [TESTING-1.1.0.md](TESTING-1.1.0.md): evidências históricas e roteiro de regressão.
- [TESTING.md](TESTING.md): evidências históricas e matriz de regressão.
- [CHANGELOG.md](CHANGELOG.md): mudanças da versão.
- [LICENSE](LICENSE) e [NOTICE.md](NOTICE.md): licença e atribuições.

## Fontes oficiais

- https://github.com/glpi-project/glpi/tree/11.0.8
- https://github.com/glpi-project/glpi/tree/11.0.11
- https://github.com/glpi-project/glpi/releases/tag/11.0.13
- https://help.glpi-project.org/documentation/modules/administration/forms
- https://glpi-developer-documentation.readthedocs.io/en/master/plugins/index.html

As decisões dependentes de versão foram conferidas nas fontes das versões entregues, e não inferidas da documentação de uma versão futura.
