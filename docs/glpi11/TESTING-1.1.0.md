> **Resultados e descrições históricos (v1.1.0 ou anteriores).** Para a nova faixa GLPI 11.0.x da v1.2.0, veja [TESTING-1.2.0.md](TESTING-1.2.0.md) e [COMPATIBILITY-1.2.0.md](COMPATIBILITY-1.2.0.md).

# Testes e homologação — ST Usuários por Grupo 1.1.0

Revisão de **23/10/2026**, aplicada ao pacote 1.0.1 fornecido. Os testes usam as distribuições reais do GLPI **11.0.8 e 11.0.11**, PHP 8.3.6, MariaDB 10.11.14 e dados fictícios em instalações locais isoladas. Não houve acesso à instalação operacional da organização.

## Resultados executados

| Verificação | GLPI 11.0.8 | GLPI 11.0.11 |
|---|---:|---:|
| Contratos com classes reais, sem banco | 101/101 | 101/101 |
| Segurança, elegibilidade, pesquisa, endpoints e guard | 208/208 | 208/208 |
| Aprovação nativa, condições, clone e importação | 33/33 | 33/33 |
| Regressão de formulários, grupo e histórico | 37/37 | 37/37 |
| Navegador/HTTP: configuração, seleção, envio e aceite | 50/50 | 50/50 |
| Atualização/ativação nativa | Ativa; 16 tabelas preservadas | Ativa; 16 tabelas preservadas |
| Arquivos originais de core comparados por bytes | 3.877 iguais | 3.888 iguais |

**Resultado:** nenhuma falha nas suítes finais. Sintaxe aprovada nos **22 arquivos PHP** do pacote e no JavaScript público; os templates Twig foram exercitados pelo GLPI no fluxo de navegador. A política de entidades, o contexto, o parser de IDs, o limitador e o endpoint de usuários originais da 1.0.1 permaneceram idênticos por comparação de bytes. O endpoint retorna o novo resultado do repositório sem relaxar suas verificações.

A suíte de segurança confirmou rollback e **15 contadores de fixtures iguais a zero** por versão. As suítes de ciclo nativo terminaram sem falha de limpeza. A atualização comparou contagens e SHA-256 de 16 tabelas de negócio, incluindo formulários, perguntas, respostas, destinos, chamados, aprovações, usuários, e-mails, grupos e perfis. Na 11.0.11, o scanner nativo já havia registrado o metadado 1.1.0 com estado `NOTUPDATED` antes do comando de instalação; a conclusão nativa levou ambas as instalações ao estado ativo.

No navegador, o respondente permaneceu na raiz 0, com autorização à entidade filha pelo mesmo perfil. A listagem percorreu **20 + 20 + 5 usuários distintos**, preservou o limite de grupo/entidade e mostrou o e-mail somente no tooltip. Foram exercitados login, e-mail principal/alternativo/fallback, um caractere e termo vazio. Também foram verificados o carregamento lento do editor de validações, novas linhas, a reabertura de seleções salvas e um destino composto somente por perguntas nativas.

O envio com condição falsa gravou a resposta sem criar o destino condicionado. O envio com o usuário correto criou um Ticket e uma TicketValidation com a etapa configurada. O aprovador entrou com perfil nativo autorizado e clicou **Aprovar** no timeline: a solicitação passou de **WAITING (2)** para **ACCEPTED (3)**, com `users_id_validate` igual ao próprio aprovador. Não houve erros JavaScript nos fluxos finais.

Relatórios completos: `tests/results/1.1.0/contracts-*.json`, `security-*.json`, `validations-*.json`, `forms-*.json`, `browser-approval-*.json`, `upgrade-*.json` e `source-validation.json`. Eles contêm dados sintéticos e resultados sanitizados; credenciais, sessões, tokens e screenshots não integram o pacote.

As contagens representam verificações de suítes, algumas com sobreposição, e não usuários, instalações ou jornadas independentes. As evidências históricas de 1.0.0 e 1.0.1 permanecem nas respectivas pastas; não são apresentadas como execução das funcionalidades novas.

## O que a integração comprova

O seletor de **Resposta de perguntas específicas** foi integrado ao campo nativo de etapas de validação. O plugin mantém o JSON do destino e a resposta `{itemtype: "User", items_id: ID, label: nome}`. O GLPI interpreta essa resposta por `ValidationFieldStrategy::SPECIFIC_ANSWERS`, produz `_validation_targets` e cria a aprovação pelo próprio fluxo do destino. A inclusão da pergunta no dropdown, isoladamente, não é considerada evidência de aprovação funcional.

Na aprovação ainda pendente, o destinatário real é identificado por `itemtype_target = User` e `items_id_target = ID selecionado`, junto à etapa correspondente. `users_id_validate` identifica quem efetivamente respondeu e pode continuar zero enquanto a solicitação aguarda ação. A validação do fluxo deve conferir esses campos no contexto nativo, sem alterar diretamente o banco.

A condição de igualdade/diferença usa o motor nativo de condições e o ID real. O campo de comparação usa uma referência nativa `User/items_id`, para que exportação/importação possam resolver o usuário por requisito de dados. Não compara o nome nem remove o ID interno. Os operadores permitidos para validação de formato de uma pergunta continuam sendo definidos pelo GLPI; a funcionalidade de aprovação é a de **Etapas de validação**.

## Preparar o teste na instalação de destino

1. Use uma cópia de homologação, com backup do banco e da pasta anterior do plugin. Mantenha as notificações de teste isoladas de destinatários reais.
2. Substitua a pasta completa por `stusuariosgrupo/` do novo ZIP. A estrutura final deve ser `plugins/stusuariosgrupo/setup.php`, sem duplicar o diretório.
3. Pelo GLPI, conclua a atualização/ativação do plugin para **1.1.0**.
4. Na raiz do GLPI, pela conta usual do servidor, execute:

   ```bash
   php bin/console cache:clear
   php bin/console plugins:stusuariosgrupo:diagnostico --json
   ```

5. Recarregue o navegador. Confirme a pergunta e o grupo já salvos, usando uma cópia do formulário antes de alterar um fluxo em uso.
6. Separe duas contas elegíveis do grupo, uma conta externa ao grupo e uma conta de entidade não autorizada. Para a aprovação real, use uma conta com o direito nativo de aprovar o tipo de chamado na entidade do destino.

O cenário informado — grupo Dados 56 em PLURIX, formulário WRPDV 5 em PLURIX > Atendimentos > TI e pergunta 888 — deve ser conferido na homologação da organização. Os IDs dos testes locais são próprios e não representam acesso a esses registros reais.

## Roteiro por funcionalidade

### 1. Nome exibido e ID interno

Abra o formulário como respondente. Clique no campo vazio e selecione um integrante. Tanto as opções quanto o valor selecionado devem mostrar somente o nome, por exemplo **Karoline Silva**, sem o sufixo `(#1164)` e sem o e-mail anexado.

Envie uma resposta válida e confirme que o usuário continua identificado pela conta correta. Na resposta nativa, `items_id` deve conter o ID real; o rótulo novo contém apenas o nome. Duas pessoas com o mesmo nome continuam sendo contas diferentes. Respostas históricas não são reescritas e podem manter o sufixo antigo no seu retrato histórico.

### 2. Tooltip de e-mail

Passe o mouse sobre uma opção da lista. O tooltip deve mostrar o e-mail padrão do usuário; se não houver endereço marcado como padrão, usa o primeiro cadastrado. Se a conta não tiver e-mail, o nome continua sendo exibido e não aparece um endereço inventado.

O e-mail não deve ficar permanentemente no texto da opção nem no campo selecionado. Endereços alternativos podem ser pesquisados, mas o tooltip continua mostrando somente o endereço padrão/fallback. O snapshot não deve acrescentar o campo de e-mail/tooltip. Em contas sem nome/sobrenome, o login usado como rótulo pode ser um endereço de e-mail.

### 3. Pesquisa e carregamento progressivo

Teste separadamente nome, sobrenome, login e e-mail, incluindo uma conta que tenha nome completo e login diferente. Pesquise um endereço completo, um trecho do endereço e um endereço alternativo. O usuário deve ser localizado somente se permanecer elegível ao grupo e ao contexto de entidade.

Abra o campo sem texto: a primeira página deve aparecer imediatamente, limitada a 20 resultados. Pesquise também com apenas um caractere. Em um grupo de teste com mais de 20 integrantes elegíveis, role até o final da lista: novas páginas devem ser carregadas e a mensagem **Carregando mais resultados...** deve aparecer durante a consulta. Não deve haver repetição de usuários por múltiplos perfis ou e-mails.

A busca continua no servidor, com até 100 caracteres, 10 termos, 50 páginas por pesquisa e limite de 60 consultas de usuários (`/lookup`) por minuto por sessão. Refine o termo para grupos maiores. Esses limites da versão anterior foram preservados.

### 4. Etapas nativas de validação

1. Salve a pergunta **Usuário de um grupo**, com o grupo correto. Se o preenchimento for necessário para garantir a solicitação de aprovação, marque a pergunta como obrigatória.
2. Abra o destino do formulário. Em **Etapas de validação**, configure a etapa desejada e escolha **Resposta de perguntas específicas**.
3. Confirme que a pergunta personalizada aparece junto das perguntas nativas compatíveis e selecione-a.
4. Salve o destino, feche e reabra a configuração. A pergunta e a etapa devem permanecer selecionadas.
5. Acrescente outra linha/opção de validação pelo controle nativo. A pergunta também deve estar disponível nessa linha; os valores das outras linhas não devem ser perdidos.
6. Envie o formulário escolhendo a conta aprovadora. Confira o chamado criado e a solicitação de aprovação, com o usuário e a etapa corretos.
7. Entre com a conta escolhida e responda à aprovação pelo GLPI. Confira a alteração de estado e o registro de quem respondeu.

A seleção não concede direitos de aprovação. Esses direitos vêm dos perfis do aprovador, do tipo de chamado e da entidade do destino. Configurar uma pessoa sem esses direitos pode criar uma solicitação que ela não consegue tratar, como no mecanismo nativo de resposta de perguntas.

Durante a carga das opções personalizadas, o seletor de perguntas e o botão de atualização ficam temporariamente indisponíveis para proteger a seleção salva. Se a carga falhar, recarregue a página e resolva o erro de sessão/rota antes de salvar; não remova os controles de CSRF.

### 5. Condição efetivamente avaliada por User ID

Em um formulário de teste, configure a criação de um destino para ocorrer quando a pergunta do plugin **É igual a** a conta A. Escolha A no seletor restrito ao grupo, salve e reabra para confirmar a regra.

Envie uma resposta selecionando A: o destino condicionado deve ser criado. Envie outra selecionando a conta B: esse destino não deve ser criado. Inverta para **É diferente de** e confirme os resultados opostos. O conjunto de respostas pode existir mesmo quando uma condição impede a criação do destino, conforme o fluxo normal do GLPI.

Renomear A não deve transformá-la em outra conta nem alterar a comparação. As condições existentes de vazio/não vazio e visibilidade devem continuar funcionando. Salve uma pergunta nova antes de configurar condições que dependam dela.

### 6. Regressão multientidade e grupo

Mantenha visualmente a entidade raiz 0 selecionada com um perfil que também esteja autorizado à entidade filha do formulário. Abra o formulário pelo acesso nativo permitido e confirme o carregamento e o envio dos integrantes elegíveis. Não deve ocorrer `entity_denied` apenas por a raiz estar selecionada.

Repita com uma conta cuja autorização à filha exista somente em outro perfil e com uma conta sem autorização à entidade. O campo ou a consulta deve ser negado. Uma autorização na raiz sem recursividade não deve se transformar em permissão para todas as filhas.

Pesquise pelo nome, login e e-mail de um usuário externo ao grupo e de um membro situado somente em entidade fora da interseção permitida. Nenhum desses usuários deve aparecer. A ACL do formulário continua sendo aplicada com a sessão real; a correção não contorna uma negação do GLPI por grupo ou outra política.

### 7. Revogação e envio adulterado

Selecione um integrante e, em outra sessão administrativa, remova sua associação ao grupo ou desative sua conta antes do envio. A resposta deve ser recusada na revalidação; não deve ser gravado um snapshot elegível antigo nem criado um chamado com essa seleção.

Em uma homologação técnica, confira a recusa de arrays, ID inexistente/externo, `groups_id` ou entidade enviados como parâmetros extras, falta de CSRF e tentativa de vincular uma pergunta de outro formulário à aprovação. A suíte automatizada usa modelos/controladores reais para esses cenários; a interface e os códigos HTTP do core podem variar conforme o tipo de entrada inválida.

### 8. Duplicação, exportação/importação e histórico

Duplique o formulário configurado e confirme que a etapa da cópia referencia a pergunta da cópia. Envie um teste pela cópia. Exporte e importe pelo fluxo nativo, resolvendo o grupo e, se houver condição com usuário, o requisito desse usuário na instalação de destino. O GLPI exporta esse requisito pelo nome exibido, mas tenta localizá-lo pelo login; se forem diferentes, selecione explicitamente a conta correta no mapeamento nativo. Reabra as configurações e confirme o remapeamento.

Nas versões analisadas, o campo nativo não exporta a etapa nomeada (`ValidationStep`) como requisito de dados. Ao transportar o formulário para outra instância, confira e reselecione a etapa correta no destino importado; não presuma que o mesmo número identifica a mesma etapa. Os testes de transporte desta entrega usam registros diferentes dentro da mesma base isolada, não duas instalações operacionais.

Leia uma resposta antiga e uma nova; os rótulos históricos devem permanecer preservados. Formulários e destinos sem perguntas do plugin devem continuar usando seus controles nativos. Antes de reverter para 1.0.1, remova ou reconfigure as novas condições e referências de aprovação; veja [UPGRADE.md](UPGRADE.md).

## Reproduzir as suítes incluídas

Contratos e classes reais, sem banco:

```bash
php tests/run.php /caminho/absoluto/glpi
```

Integração com banco descartável, somente após ler [tests/README-integration.md](tests/README-integration.md):

```bash
php tests/integration.php /caminho/absoluto/glpi-teste --apply-fixtures
```

A suíte de integração cria fixtures e executa rollback; logs, cache, sessões e sequências de IDs têm efeitos normais fora desse rollback. Não execute essa suíte em produção nem simultaneamente com uso interativo da mesma instalação. Os testes de navegador e os roteiros internos de laboratório são evidências do ambiente descrito, não serviços ou dependências de execução do plugin.

## Limites da verificação

A entrega não altera arquivos de core e não instala dependências adicionais. A homologação local não cobre todos os outros plugins, bancos, proxies, políticas externas, volume concorrente ou navegadores usados pela organização. O suporte permanece explicitamente limitado às versões GLPI 11.0.8 e 11.0.11 analisadas. Os seletores de solicitante, observador e técnico conservam a limitação anterior; a integração nova é a de aprovação e condições descrita neste documento.
