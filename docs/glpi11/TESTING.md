> **Arquivo histórico:** para a versão 1.3.0, consulte [COMPATIBILITY-1.3.0.md](COMPATIBILITY-1.3.0.md), [TESTING-1.3.0.md](TESTING-1.3.0.md) e [RELATORIO-TECNICO-1.3.0.md](RELATORIO-TECNICO-1.3.0.md). Os resultados abaixo não são evidência de execução desta edição.

> **Resultados e descrições históricos (v1.1.0 ou anteriores).** Para a nova faixa GLPI 11.0.x da v1.2.0, veja [TESTING-1.2.0.md](TESTING-1.2.0.md) e [COMPATIBILITY-1.2.0.md](COMPATIBILITY-1.2.0.md).

# Testes e homologação — arquivo de evidências anteriores

**Versão atual 1.1.0:** consulte [TESTING-1.1.0.md](TESTING-1.1.0.md) para os resultados e o roteiro da nova entrega. O conteúdo abaixo registra as revisões 1.0.1 e 1.0.0, sem reapresentá-las como testes da integração nova.

Revisão 1.0.1: **23/10/2026**. Evidências históricas 1.0.0: **22/10/2026**. Este documento distingue versões, análise de código, verificações automatizadas com classes reais, integração com banco e interação HTTP/navegador. Nenhum resultado equivale à aprovação da infraestrutura de produção da Service TIC.

## Resultados da revisão 1.0.1

A revisão estática dos contratos de `Session`, `Profile_User`, `FormAccessControlManager` e `DbUtils` foi concluída nas duas distribuições. A política atual cruza autorizações do perfil ativo com os escopos do formulário/grupo, aceita raiz `0` e nega interseção vazia. A pesquisa passa a abrir sem texto e aceitar um caractere, mantendo os limites de paginação e requisições.

Os resultados abaixo foram executados em **23/10/2026**, nas duas instalações sintéticas, com PHP **8.3.6** e MariaDB **10.11.14**. A regressão de navegador/HTTP utilizou Chrome Headless Shell **151.0.7922.34**, com Playwright. Não se aplicam automaticamente à 1.0.1 os números nem as medições da 1.0.0 apresentados nas seções históricas.

| Verificação 1.0.1 | GLPI 11.0.8 | GLPI 11.0.11 | Critério específico |
|---|---|---|---|
| Contratos e carregamento sem banco | 91 aprovadas; 0 falhas | 91 aprovadas; 0 falhas | Classes reais; nenhuma operação de banco; contexto de entidades explícito não vazio, raiz `0` e DBAL completo |
| Segurança e integração com banco | 126 aprovadas; 0 falhas | 126 aprovadas; 0 falhas | Autorizações do perfil ativo, recursividade, perfil alternativo, revogação, ACL, termo vazio/um caractere e paginação |
| Navegador e transporte HTTP | 29 aprovadas; 0 falhas | 29 aprovadas; 0 falhas | Autosserviço com raiz selecionada, formulário filho autorizado, abertura sem texto, um caractere, paginação, rejeições e envio nativo |
| Ciclo de formulário e resposta | 37 aprovadas; 0 falhas | 37 aprovadas; 0 falhas | Duplicação, exportação/importação, persistência, histórico e descrição pelas APIs públicas nativas |
| Atualização 1.0.0 → 1.0.1 | Aprovada; 6 tabelas preservadas | Aprovada; 6 tabelas preservadas | Instalação/ativação nativas; contagens e hashes dos registros iguais antes e depois |
| Sintaxe e integridade do código-fonte | 18 PHP sem erro; 3.877 arquivos de core iguais | 18 PHP sem erro; 3.888 arquivos de core iguais | Comparação dos arquivos reais dos TGZ com a extração original e a cópia instalada; nenhuma alteração encontrada |

Os relatórios novos são identificados por versão em `tests/results/1.0.1/`: `contracts-*.json`, `security-*.json`, `browser-regression-*.json`, `forms-*.json`, `upgrade-*.json` e `source-validation.json`, conforme as execuções efetivamente realizadas. Os relatórios anteriores permanecem em `tests/results/1.0.0/`, sem reclassificação como resultados da correção.

A suíte de segurança confirmou autorização recursiva versus local na raiz; formulário/grupo locais versus recursivos; entidade irmã fora da interseção; autorização presente apenas em perfil alternativo; revogação do perfil do respondente ou do candidato após a consulta; perfil inexistente; entidade removida; negação pela ACL nativa; termo vazio e um caractere com todos os mesmos filtros. A paginação sem texto retornou 20, 20 e 5 integrantes em três páginas, sem duplicação, além da página final vazia. As chamadas diretas ao controlador mantiveram sessão, CSRF, vínculo formulário/pergunta e limite de requisições. O rollback foi confirmado e os **11 contadores de registros/relacionamentos de fixtures retornaram zero** nas duas bases.

As **29 verificações de navegador/HTTP por versão** utilizaram um respondente com perfil de autosserviço, entidade visualmente ativa `0` sem recursividade e autorização recursiva separada para a entidade do formulário no mesmo perfil. O campo abriu sem digitação; a rolagem carregou 20, 20 e 5 integrantes, com a indicação de carregamento das páginas seguintes e `pagination.more` correto, sem repetição ou integrantes bloqueados. A busca de um caractere e a seleção de um integrante autorizado em entidade descendente funcionaram. Uma autorização existente apenas em outro perfil não habilitou o campo nem o endpoint. Foram confirmadas rejeições por CSRF ausente, alteração do grupo pelo cliente e sessão anônima, além da obrigatoriedade vazia.

O envio nativo válido retornou HTTP 200 e criou **exatamente um AnswersSet e um Ticket**, preservando a referência ao usuário e a identificação na descrição, junto da resposta de texto nativa. Um envio adulterado com integrante de entidade irmã não autorizada foi rejeitado sem gravar resposta ou chamado; o core novamente retornou HTTP **500** com `{"errors":[]}`, comportamento já observado na 1.0.0. Não houve erros JavaScript de execução nos fluxos finais das duas versões.

**Condição operacional observada na atualização:** a primeira execução na 11.0.8 encontrou o template Twig antigo, ainda exibindo a dica de mínimo de dois caracteres. Após a limpeza nativa com `php bin/console cache:clear`, o template novo foi utilizado e a suíte completa foi repetida com **29/29 aprovadas**. Por isso, README, INSTALL e UPGRADE incluem a limpeza pela conta usual do servidor e a recarga da página antes de reabrir os formulários. O resultado final da 11.0.8 refere-se a essa reexecução após a limpeza.

As **37 verificações do ciclo nativo** foram executadas novamente com a 1.0.1. Incluem clone, novos UUIDs, grupo exportado por nome completo, resolução automática e remapeamento explícito para outro grupo real, ausência/ambiguidade, rollback de importação incompatível, `AnswersHandler`, reconstrução e expansão da descrição por `ContentField`. Os fixtures foram removidos sem falhas de limpeza. Essa suíte usa as APIs por CLI, remapeia grupos dentro de cada base e não cria Ticket; o transporte entre instalações operacionais e a interface têm escopos próprios.

A **atualização nativa de 1.0.0 para 1.0.1** terminou com o plugin ativo nas duas distribuições. Foram comparados contagem e SHA-256 de seis tabelas: formulários, seções, perguntas, controles de acesso dos formulários, conjuntos de respostas e chamados. Todos permaneceram iguais. O registro da versão/estado do plugin e os efeitos normais de cache/log do ciclo de atualização não fazem parte dessa igualdade.

A conferência de integridade comparou somente os arquivos fornecidos nos TGZ, nos diretórios `src`, `templates`, `public`, `front`, `ajax`, `inc` e `bin`, contra a extração original e a cópia instalada. Não houve diferença nas duas comparações. Configuração de runtime, cache, logs, arquivos temporários sem relação com o core e `vendor` ficaram fora desse escopo.

Essas contagens são verificações de suítes com sobreposição, não jornadas independentes ou uma auditoria completa de segurança. ACLs por grupos no contexto real da organização, outras políticas/plugins, login, catálogo, concorrência e infraestrutura de produção continuam sujeitos à homologação. A ausência de falhas nas chamadas diretas ao controlador não é apresentada como prova de comportamento visual ou transporte HTTP.

## 1. Ambiente das evidências históricas 1.0.0

| Componente | Ambiente de execução |
|---|---|
| Distribuições GLPI | Cópias instaladas dos anexos 11.0.8 e 11.0.11; hashes dos anexos em `COMPATIBILITY.md` |
| PHP | 8.3.6, com as extensões necessárias às duas distribuições |
| Banco | MariaDB 10.11.14, InnoDB, instância local isolada por socket Unix |
| Dados | Usuários, grupos, entidades, formulários e chamados exclusivamente fictícios |
| Plugin | Instalado e ativado pelo ciclo nativo em ambas as instalações |
| HTTP | Servidor local de teste, em interfaces de loopback; sem proxy reverso ou TLS de produção |
| Navegador automatizado | Chrome Headless Shell 151.0.7922.34, distribuição Chrome for Testing, com Playwright |
| Perfil no fluxo principal de navegador | Administrador da instalação sintética; o perfil de autosserviço também foi exercitado na integração de política/repositório/controlador |
| Serviços da empresa | Nenhum SSH, servidor, banco, credencial ou dado operacional utilizado |

PHP 8.2, outras versões de PHP, MySQL/Percona, Docker, Oracle Linux/RHEL, SELinux, Nginx/PHP-FPM, balanceamento e plugins coexistentes não foram homologados por essas execuções. Não há certificação de todas as combinações aceitas pelo core.

## 2. Evidências executadas na versão 1.0.0

| Verificação | GLPI 11.0.8 | GLPI 11.0.11 | Alcance |
|---|---:|---:|---|
| Suíte isolada `tests/run.php` | 88 aprovadas; 0 falhas | 88 aprovadas; 0 falhas | Classes e bibliotecas reais, sem inicializar uma instalação operacional e sem operações de banco |
| Suíte `tests/integration.php` | 80 aprovadas; 0 falhas | 80 aprovadas; 0 falhas | Kernel, sessão sintética, banco, hooks, política, repositório e chamadas diretas ao controlador |
| Fluxo principal Playwright/HTTP | 23 aprovadas; 0 falhas | 23 aprovadas; 0 falhas | Editor, pesquisa, controles HTTP, rejeição de envios adulterados, envio válido e destino Ticket |
| Nova pergunta pela interface | 7 aprovadas; 0 falhas | 7 aprovadas; 0 falhas | Adicionar pergunta, categoria/tipo, inicialização do dropdown, seleção do grupo, salvar/reabrir e exclusão autorizada do item fictício |
| Anônimo, teclado e apresentação | 8 aprovadas; 0 falhas | 8 aprovadas; 0 falhas | Contexto HTTP sem cookies, seleção por teclado, temas nativos e tela de 390 px |
| Ciclo nativo de formulário/resposta | 37 aprovadas; 0 falhas | 37 aprovadas; 0 falhas | Duplicação, exportação/importação, remapeamento, rollback, `AnswersHandler`, snapshot e `ContentField` |
| Instalação e ativação nativas | Executadas com sucesso | Executadas com sucesso | Instalações locais sintéticas |
| Desativar/desinstalar/instalar/reinstalar/ativar | 5 etapas aprovadas | 5 etapas aprovadas | Contagens e hashes de 19 tabelas preservados, seguida de verificação em processo novo |
| Diagnóstico CLI `--json` | Executado com sucesso | Executado com sucesso | Registro do tipo, versão permitida, 2 perguntas dependentes e configurações válidas nos fixtures da execução |
| Medições sintéticas de busca | Executadas | Executadas | 10/100/1.000 integrantes, 5.000 usuários adicionados por base; detalhes na seção de desempenho |

Os números são contagens de verificações de cada suíte, com alguma sobreposição entre camadas. Não representam centenas de jornadas independentes, pentests ou testes de todos os recursos do GLPI.

O lint PHP dos **18 arquivos PHP do pacote** terminou sem erros. A comparação byte a byte com os anexos não encontrou alterações nos diretórios de core `src`, `templates`, `public`, `front`, `ajax`, `inc` e `bin`: **3.877 arquivos na 11.0.8 e 3.888 na 11.0.11**. Configuração de runtime, cache, logs e vendor ficaram fora dessa comparação.

Os relatórios JSON em `tests/results/1.0.0/` registram os resultados históricos desta seção. São evidências sanitizadas de dados fictícios, sem credenciais, cookies ou tokens. O pacote não inclui instalações GLPI, banco, runtime, navegadores, capturas de tela ou logs operacionais.

### Suíte isolada

Carrega `vendor/autoload.php` da distribuição informada e as classes reais do GLPI. Um bloqueio explícito faz o teste falhar se tentar acessar o banco. Verifica carregamento/assinaturas, registro da categoria/pergunta, parser de IDs, JSON de configuração, `Answer`, resposta opcional, contrato de escape, condições, requisitos de exportação, mapper de importação, limites, negação anônima, métodos HTTP e isolamento dos hooks.

O teste do mapper nessa suíte usa referências explicitamente mapeadas em memória. Ele não deve ser apresentado isoladamente como prova de exportação/importação integral de um formulário.

Execução a partir do diretório do plugin:

```bash
php tests/run.php /caminho/absoluto/da/distribuicao/glpi
```

O programa retorna JSON, com código de saída zero se todos os checks passarem. Não precisa de banco de teste nem cria fixtures.

### Integração com banco

Usa uma instalação GLPI completa, o kernel e os modelos reais. As sessões são estabelecidas com as APIs internas para isolar as regras de autorização; essa suíte não verifica login por senha ou transporte HTTP.

Ela cria e modifica fixtures somente com a opção explícita `--apply-fixtures`, em bases com nomes de teste permitidos e tabelas InnoDB. A suíte da versão 1.0.0 foi executada nas duas instalações. O rollback foi confirmado e os **11 contadores de registros/relacionamentos de fixtures retornaram zero** após aquela execução em cada versão do GLPI. O script atual foi adaptado à 1.0.1; seu resultado pertence à seção própria da revisão.

```bash
php tests/integration.php /caminho/absoluto/glpi-teste --apply-fixtures > resultado-integracao.json
```

Leia [tests/README-integration.md](tests/README-integration.md) antes de executar. Essa suíte não é um diagnóstico de leitura. Requer instalação descartável, mantém defaults específicos do instalador e não deve rodar junto com uso interativo. Logs, sessão, cache e lacunas de `AUTO_INCREMENT` não são revertidos por transação. Sem a opção, o script termina antes de inicializar o GLPI.

### Navegador e envio HTTP nativo

O fluxo principal executado em ambas as versões confirmou:

1. Categoria personalizada disponível, grupo salvo presente no editor, troca de grupo pela interface, gravação pelo endpoint nativo e reabertura com o grupo correto.
2. Pergunta nativa de texto preservada; duas perguntas do plugin renderizadas no mesmo formulário.
3. Pergunta obrigatória vazia bloqueada pelo fluxo de validação nativo.
4. GET autenticado no lookup com retorno 405; POST sem CSRF com retorno 403; POST válido com JSON 200.
5. Usuário externo ao grupo ausente da busca; integrante correto retornado e selecionado com seu ID real.
6. Envios diretos adulterados para `/Form/SubmitAnswers`, com usuário externo, array ou ID zero, rejeitados **sem acrescentar AnswersSet ou Ticket**.
7. Envio pelo botão nativo concluído com HTTP 200; um conjunto de respostas e um chamado gravados; referência `User`/ID preservada e identificação presente na descrição do chamado, junto do texto da pergunta nativa.
8. Segunda pergunta personalizada opcional deixada vazia no envio válido.
9. Nenhum erro JavaScript de execução no fluxo principal verificado.

**Particularidade do core:** os três POSTs adulterados diretamente para `/Form/SubmitAnswers` retornaram HTTP **500** com corpo `{"errors":[]}` nas duas versões. O controlador nativo captura a falha de validação como exceção e responde nesse formato. Não houve persistência parcial nem exposição de SQL, stacktrace ou configuração nos corpos observados. O plugin não altera esse controlador. A mensagem específica de seleção inválida é fornecida pelo contrato de validação da pergunta; não se deve prometer que um POST direto receberá HTTP 400/422 ou a mesma experiência do preenchimento normal.

O cenário de navegador cobre uma composição concreta de formulário e destino. Não certifica todos os destinos, todas as condições, todos os perfis ou todos os componentes do GLPI.

### Teclado, temas, mobile e sessão anônima

Nas duas versões, uma sessão nova sem cookies não obteve resultados: GET anônimo retornou 401; POST anônimo retornou 403 na 11.0.8 e 401 na 11.0.11. A seleção por foco, Enter, pesquisa do nome e Enter selecionou o integrante correto.

Foram inspecionados os temas nativos `auror` e `auror_dark` em desktop e largura de 390 px, usando o mecanismo visual de prévia de tema, sem alterar a preferência persistida. Não houve rolagem horizontal nesse viewport. Uma falha de contraste das dicas no tema escuro foi corrigida com a classe nativa `text-body`; o resultado final foi conferido nas duas versões. Essa verificação focal não substitui auditoria completa de acessibilidade, outros temas, dispositivos reais ou testes com leitor de tela.

### Duplicação, exportação/importação e histórico

Uma suíte focal executou **37 verificações por versão** pelas APIs públicas nativas, com fixtures próprios e limpeza sem falhas. `Form::clone()` preservou as duas perguntas, o grupo e os estados obrigatório/opcional; gerou novos UUIDs e vínculos de seção; a cópia nasceu inativa e o original permaneceu intacto.

`FormSerializer` exportou o caminho completo do grupo, sua dependência `Group` e a dependência do plugin. A importação resolveu um nome único automaticamente e também aceitou remapeamento explícito para outro grupo real, com ID diferente; a reexportação mostrou o novo caminho. Grupo ausente ou ambíguo gerou `MISSING_DATA_REQUIREMENT`, sem formulário parcial. Mapear um grupo incompatível com a entidade foi rejeitado na criação da pergunta e reverteu integralmente a importação.

O remapeamento foi exercitado entre grupos distintos **dentro de cada base de teste**, e não entre instalações operacionais. O transporte entre instâncias da organização e sua política de resolução de nomes continuam no roteiro de homologação.

Também foram verificados `AnswersHandler`, `AnswersSet` e `ContentField` reais: opcional `null` preparado como string vazia, snapshot calculado no servidor, reconstrução, escape do rótulo e inclusão na descrição expandida. O caso opcional `'0'` confirmou por execução a necessidade da segunda validação: o core o ignora inicialmente, mas o preparo do plugin o rejeita sem gravar conjunto de respostas nem incrementar uso. Renomear o usuário e removê-lo do grupo preservou o histórico; um novo envio com a associação removida foi recusado.

### Ciclo de vida e preservação dos dados

Nas duas instalações, foi pausado temporariamente o único formulário dependente fictício. Foram chamadas as APIs públicas nativas `Plugin::unactivate()`, `uninstall()`, `install()`, novamente `install()` na mesma versão e `activate()`. Cada uma das cinco etapas atingiu o estado esperado. Contagens e SHA-256 dos registros de 19 tabelas nativas permaneceram iguais, incluindo usuários, grupos, vínculos, perguntas/configurações, respostas, destinos e chamados.

O estado inicial dos formulários foi restaurado. Uma nova execução PHP confirmou plugin ativo na versão 1.0.0, tipo registrado, duas de duas perguntas resolvíveis, formulário dependente ativo e hashes iguais ao baseline. Logs/eventos do ciclo de vida, cache e estado do registro do plugin são efeitos nativos esperados e não entram nessa afirmação de preservação das tabelas de negócio. Este teste é reinstalação da **mesma versão**, não migração entre versões do plugin ou do GLPI.

## 3. Matriz histórica funcional e de compatibilidade — 1.0.0

Legenda: **A** = análise estática; **I** = teste isolado; **B** = integração com banco; **H** = HTTP/navegador; **P** = pendente na homologação da organização. Esta matriz registra a 1.0.0. Todas as linhas aprovadas localmente continuam sujeitas a **P** no ambiente de destino e não comprovam por si os novos cenários da 1.0.1.

| Funcionalidade | GLPI 11.0.8 | GLPI 11.0.11 | Limite da evidência |
|---|---|---|---|
| Reconhecimento, instalação e ativação | B aprovado | B aprovado | Instalações sintéticas |
| Registro da pergunta | I+B+H aprovado | I+B+H aprovado | Categoria e classe oficiais |
| Configuração e edição do grupo | B+H aprovado | B+H aprovado | Dois grupos fictícios, gravação e reabertura |
| Criação de pergunta e exclusão autorizada | B+H aprovado | B+H aprovado | Pergunta nova pela interface, categoria/tipo, dropdown inicializado, salvar/reabrir e remover item de teste |
| Pesquisa paginada | B+H aprovado | B+H aprovado | Filtro real e página limitada |
| Entidades e herança de perfis | B aprovado | B aprovado | Raiz, filha, irmã, recursividade e perfil ausente |
| Permissões do formulário | B aprovado | B aprovado | Acesso normal, negação e pré-visualização de administrador |
| Obrigatório/opcional | B+H aprovado | B+H aprovado | Opcional vazio e obrigatório sem seleção |
| Envio e persistência | B+H aprovado | B+H aprovado | Envio HTTP nativo e reconstrução da resposta |
| Destino Ticket/descrição | H aprovado | H aprovado | Um chamado de teste, resposta e texto nativo |
| Histórico após mudança de elegibilidade | I+B aprovado | I+B aprovado | Snapshot mantido, sem nova pesquisa para formatar |
| Condições vazio/não vazio | I aprovado; P interface completa | I aprovado; P interface completa | Normalização e handlers; fluxos complexos precisam de homologação |
| Exportação/importação | I+B aprovado | I+B aprovado | APIs públicas reais, grupo automático/remapeado, ausência/ambiguidade e rollback por entidade |
| Duplicação | B aprovado | B aprovado | Clone nativo, novos UUIDs e preservação de grupo/obrigatoriedade |
| Diagnóstico de dependências | B aprovado | B aprovado | CLI de leitura, incluindo formulários inativos/excluídos na consulta |
| Desativação/desinstalação/reinstalação | B aprovado | B aprovado | Cinco etapas, 19 tabelas e verificação em novo processo; preservação não garante apresentação do tipo ausente |
| Atualização de versão anterior do plugin | Não aplicável | Não aplicável | 1.0.0 é a primeira versão; não há histórico anterior testado |
| Migração do core 11.0.8 para 11.0.11 | P | P | Foram instalações independentes, não uma migração de banco |
| Atribuição de solicitante/observador/técnico/aprovador | Não implementada | Não implementada | Seletores nativos filtram classes exatas; veja `COMPATIBILITY.md` |
| Regressão de pergunta nativa de texto | H aprovado | H aprovado | Preservada no editor, enviada e incluída na descrição |
| Teclado, tema claro/escuro e mobile | H aprovado no escopo focal | H aprovado no escopo focal | Temas auror/auror_dark, 390 px, Chrome; leitor de tela e outros dispositivos pendentes |
| Regressão de todos os tipos e plugins externos | P | P | Roteiro abaixo; não extrapolar do campo de texto |

## 4. Matriz histórica de segurança — 1.0.0

| Cenário | Resultado observado / controle | Evidência local |
|---|---|---|
| Usuário fora do grupo | Recusado na elegibilidade e no envio nativo; nada persistido | B+H, ambas |
| ID de usuário inativo/excluído | Recusado | B, ambas |
| Conta fora de validade | Excluída da elegibilidade | B, ambas |
| ID de usuário inexistente | Consulta exige registro elegível; sem teste dedicado de banco nesta entrega | A; execução específica pendente |
| Conta técnica de sistema | Exclusão por `Config::getConfigurationValues('core', ['system_user'])` | A; execução específica pendente |
| Sem perfil aplicável ou perfil inexistente | Não apresentado nem aceito | B, ambas |
| Associação apenas em grupo filho | Não incluída | B, ambas |
| Tentativa de enviar grupo/condição arbitrária | Parâmetro extra recusado, sem mudar o grupo persistido | B, ambas |
| Pergunta de outro formulário ou de outro tipo | Recusada | B, ambas |
| Sessão anônima | Política/controlador recusam; contexto HTTP novo sem resultados | I+B+H, ambas |
| Formulário sem acesso/inativo/excluído | Recusado no preenchimento normal | B, ambas |
| Pré-visualização usada para tentar salvar sem acesso normal | Não autoriza a preparação da resposta | B, ambas |
| Outra entidade ou grupo incompatível | Recusado, inclusive em contexto recursivo inadequado | B, ambas |
| Arrays, booleanos, floats, zero, negativos, notação científica, overflow | Parser e preparação recusam; array e zero também enviados por HTTP | I+B+H conforme caso |
| Snapshot/rótulo forjado pelo cliente | Rejeitado como resposta; snapshot só é gerado no servidor | B, ambas |
| Remoção do membro ou desativação entre busca e preparo | Seleção antiga recusada | B, ambas |
| CSRF ausente | Negado no controlador e no kernel real | B+H, ambas |
| Método diferente de POST | Gate 405 antes da consulta; GET também por HTTP | I+B+H conforme método |
| SQL Injection / aspas / `%` / `_` | Consulta não ampliada; busca literal, inclusive com `NO_BACKSLASH_ESCAPES` | B, ambas |
| HTML/JavaScript em rótulo | Texto simples no contrato, escape nativo e callbacks Select2 de texto | I+A; pentest de navegador completo pendente |
| Duplicação por múltiplos perfis | Resultado sem duplicatas | B, ambas |
| Excesso de pesquisas | 60 permitidas na janela; seguinte recusada com 429 | I+B, ambas |
| Falha de configuração ou grupo indisponível | Negação segura; mensagem genérica e sem consulta ampla | B, ambas |

Não foi realizado pentest externo, teste distribuído de negação de serviço ou validação de todas as combinações de ACL. O limite de requisições é por sessão, não um limitador global por usuário/IP. A busca expõe intencionalmente nomes e IDs dos integrantes elegíveis a quem pode usar aquela pergunta.

## 5. Desempenho histórico medido — 1.0.0

Cada base recebeu **5.000 usuários sintéticos adicionais** e grupos com 10, 100 e 1.000 membros diretos. As medições ocorreram na **1.0.0**, em um processo, com banco local aquecido, entidade raiz e sessão de autosserviço. Foram 25 repetições para cada operação de repositório e 7 para a chamada direta do controlador. Tempo de criação dos fixtures foi excluído. Essas medições não avaliam o novo cálculo de entidades nem a abertura sem texto da 1.0.1.

| Integrantes | GLPI 11.0.8 — mediana / p95 da 1ª página | GLPI 11.0.11 — mediana / p95 da 1ª página | Máximo de itens devolvidos |
|---:|---:|---:|---:|
| 10 | 12,627 / 22,848 ms | 13,334 / 14,703 ms | 10 |
| 100 | 12,787 / 13,404 ms | 13,591 / 15,421 ms | 20 |
| 1.000 | 14,262 / 15,157 ms | 15,203 / 22,130 ms | 20 |

As medianas da chamada direta do controlador ficaram entre **14,385 e 15,898 ms** nesses cenários. Essa chamada não atravessa HTTP, proxy, PHP-FPM, TLS ou navegador. A última página foi verificada nos limites 1, 5 e 50, com `pagination.more=false` quando não havia resultados restantes. O pico de memória alocada registrado pelo PHP no processo de medição foi 28 MiB, incluindo o GLPI e os fixtures; isso não é memória exclusiva do plugin.

Os relatórios incluem mediana, p95, mínimo, máximo e número de repetições. Não representam SLA, capacidade simultânea, teste de estresse ou desempenho garantido em Percona/MySQL. Não houve benchmark de concorrência. O limite de 50 páginas requer refinar pesquisas muito amplas em grupos maiores.

### Procedimento para concorrência na homologação

Em cópia isolada, use sessões autenticadas independentes e cenários idênticos de grupo/entidade. Comece com 1, 5 e 10 respondentes, mantendo CSRF e o limite de sessão. Meça latência HTTP mediana/p95, erros, 429, tempo de banco e consumo do PHP-FPM, com e sem o campo no mesmo formulário. Registre hardware, banco, quantidade de usuários, número de membros e cache. Não remova os controles para obter números melhores e não faça carga no ambiente operacional. Esses resultados permanecem pendentes.

## 6. Roteiro de homologação e regressão

Use dados fictícios, controles de notificação isolados, perfis representativos e a mesma combinação de PHP/banco/proxy/plugins da futura instalação. Registre resultado, evidência e responsável por cada etapa.

| Grupo de testes | Procedimento / critério de aceite |
|---|---|
| Instalação | Backup/restauração disponíveis; ZIP íntegro; uma pasta; instalar/ativar; diagnóstico íntegro |
| Editor | Criar pergunta nova, selecionar grupo, título/descrição/obrigatoriedade, salvar/reabrir, trocar grupo, duplicar e excluir uma pergunta descartável autorizada |
| Pesquisa | Abrir sem digitar, pesquisar com um caractere, grupo vazio, nome inexistente, homônimos, acentos, apóstrofos, `%`, `_`, muitos resultados e paginação; nunca listar fora do conjunto permitido |
| Mudanças do cadastro | Renomear grupo, adicionar/remover integrante, desativar/excluir usuário, alterar validade/perfil, excluir grupo; refletir mudanças sem reinstalar |
| Entidades | Raiz selecionada com formulário filho autorizado; grant local/recursivo; entidades irmãs; perfil alternativo; grant revogado; grupo e formulário recursivos/não recursivos; interseção vazia; negar contexto incompatível |
| Resposta | Obrigatório sem valor, opcional vazio, usuário válido, alteração de membro antes de enviar, leitura posterior, nome alterado após envio e histórico preservado |
| Segurança | Repetir matriz com perfil de autosserviço, sessão expirada, IDs trocados/inexistentes, conta de sistema, ausência de CSRF, POST manual e controle de taxa |
| Composição | Uma e várias perguntas do plugin, perguntas ocultas por condições, seções condicionais, campos obrigatórios/opcionais e perguntas nativas no mesmo formulário |
| Destinos | Criar chamado de teste, verificar descrição, entidade, categoria, atores nativos e aprovações já configurados; não esperar que este tipo apareça no seletor de ator |
| Transporte | Duplicar formulário; exportar/importar; grupo com ID diferente; grupo ausente/ambíguo; resolver referência no fluxo nativo sem criar grupo automaticamente |
| Regressão nativa | Formulário sem plugin; tipos usuário, grupo, atores e objetos GLPI; condições, categorias, solicitantes, observadores, técnicos, aprovações, notificações e controle de acesso |
| Coexistência | Ativar os demais plugins realmente usados, repetir criação/edição/busca/envio e verificar que não houve colisão de assets, hooks ou permissões |
| Interface | Tema claro e escuro, larguras desktop/móvel, zoom, teclado, foco, limpar seleção, carregamento/erro/vazio; leitor de tela com tecnologia adotada pela organização |
| Operação | Diagnóstico antes de desativar; retirar formulários de uso; preservar dados; desativar/reinstalar/reativar; conferir configuração e histórico antes de reabrir |
| Atualização | Homologar 1.0.0 → 1.0.1 com perguntas e respostas existentes; testar o core separadamente; comparar contratos em nova versão; nunca apenas remover o bloqueio de compatibilidade |

Testes com outros plugins, envio real de notificações, acessibilidade com leitor de tela, todos os navegadores, carga concorrente e o ambiente da empresa permanecem pendentes até execução local pela organização. O uso de componentes nativos ajuda a manter a aparência, mas não constitui uma auditoria de acessibilidade.

## 7. Critérios para aprovação operacional

A liberação exige resultados satisfatórios na matriz pertinente à instalação, ausência de falhas de autorização, associação/grupo e entidade, persistência íntegra, destinos corretos, plano de retirada dos formulários dependentes e reversão testada. Um teste positivo sob Super-Admin não substitui um preenchimento pelo perfil de autosserviço utilizado.

Guarde versão/hash do pacote, relatório de diagnóstico e evidências sanitizadas. Não inclua senhas, cookies, tokens, dumps ou dados reais de usuários em relatórios compartilhados. Se surgir uma incompatibilidade, mantenha os formulários afetados fora de uso e preserve a configuração para investigação.
