# Histórico de versões

## 1.3.0 — 2026-11-25

- Faixa de compatibilidade de toda a família GLPI 11 estável, sem lista de patches; GLPI 10, 12 e pré-releases recusados.
- Verificação antecipada de contratos de extensão, classes, métodos, constantes e parâmetros de acesso; resultado de suporte reutilizado somente na requisição atual.
- Consulta de referências de aprovação em lotes de até 500 IDs, filtrada pelo tipo deste plugin; hidratação somente de perguntas personalizadas.
- Observador JavaScript restrito ao editor de formulários/destinos; cabeçalho CSRF nativo explícito na busca de usuários.
- Diagnóstico exibe requisitos ausentes. Mantidos dados, classe persistida, ACLs, seleção, condições e aprovação nativa.
- 122/122 testes isolados em cada distribuição real enviada (11.0.8/11.0.13), além de testes simulados de escopo, consultas e política de versões. Sem execução end-to-end nesta revisão.

## 1.2.0 — 2026-11-10

- Corrige bloqueio explícito do GLPI 11.0.12, presente no `setup.php` e em `Compatibility.php` da 1.1.0.
- Deixa de usar lista fixa de patches; declara `>=11.0.0` e `<11.0.99` e verifica a disponibilidade das APIs realmente necessárias.
- Compatibilidade adaptativa à ausência da interface `QuestionTypeValidationInterface` na versão 11.0.0, mantendo a revalidação obrigatória de entrada via `prepareEndUserAnswer()` antes da gravação.
- Preserva a classe `GlpiPlugin\Stusuariosgrupo\QuestionType\UserFromGroup`, a chave `groups_id`, as respostas e os hooks; não adiciona SQL nem altera objetos nativos.
- Atualiza verificações isoladas de compatibilidade e documentação para 11.0.x. Esta entrega não inclui homologação funcional em instância real 11.0.12; exige testes de uso e validações antes de produção.

## 1.1.0 — 2026-10-23

- Integra a pergunta em **Etapas de validação > Resposta de perguntas específicas**, mantendo configuração, execução e registros de aprovação nativos.
- Descoberta de perguntas restrita a editores do formulário, com CSRF, vínculo ao destino e proteção das referências por hooks no servidor.
- Preserva a seleção ao salvar/reabrir e ao adicionar etapas; remapeia referências personalizadas no clone e reutiliza o transporte nativo de importação/exportação.
- Acrescenta condições nativas de igualdade/diferença por ID real, com seletor restrito ao grupo e referência `User/items_id` remapeável na importação.
- Remove o sufixo `(#ID)` das opções, da seleção e dos novos rótulos de resposta; mantém IDs internos e snapshots históricos.
- Exibe um e-mail padrão/fallback somente no tooltip, com texto seguro e apenas para usuários já autorizados.
- Pesquisa parcial por nome, sobrenome, login e todos os e-mails, inclusive endereços alternativos. Subquery evita duplicar usuários e paginação.
- Mantém abertura sem digitação, mínimo zero, 20 resultados por página, carregamento progressivo, filtros multientidade da 1.0.1 e revalidação no envio.
- Sem tabelas novas, mudanças de core ou concessão de direitos de aprovação. Compatibilidade mantida com GLPI 11.0.8 e 11.0.11; PHP mínimo 8.2.
- Resultados e roteiro de teste por funcionalidade em `TESTING-1.1.0.md`; evidências anteriores preservadas em suas pastas de versão.

## 1.0.1 — 2026-10-23

### Correções e uso do campo

- Corrige o bloqueio de formulários filhos autorizados quando o respondente permanece visualmente na entidade raiz.
- Determina as entidades permitidas pelos vínculos atuais do usuário no perfil ativo, com recursividade nativa, e cruza esse conjunto com os escopos do formulário e do grupo. Não soma permissões de outros perfis.
- Preserva a ACL nativa usando a sessão real, a aplicabilidade do grupo à entidade proprietária do formulário e a revalidação antes da persistência.
- Aceita a entidade raiz `0`, exige conjunto de entidades existentes não vazio e usa restrição explícita de entidades nas consultas.
- Mostra a primeira página ao abrir o campo sem texto e aceita pesquisa com um caractere. Mantém paginação de 20 resultados, teto de 50 páginas, máximo de 100 caracteres, espera de 300 ms e limite de 60 requisições/minuto por sessão.
- Remove a dica de mínimo de dois caracteres e usa a rolagem progressiva do Select2 fornecido pelo GLPI, com a mensagem “Carregando mais resultados...”. Pesquisa e paginação continuam no servidor.
- Mantém classes persistidas, configuração, snapshot e ausência de tabelas/migrações próprias.
- Documenta a revisão 1.0.1 separadamente das evidências históricas 1.0.0; resultados novos são consolidados em TESTING.md após execução.

### Compatibilidade e limites

- Continua limitada a GLPI 11.0.8 e 11.0.11, com PHP mínimo 8.2.
- Não modifica o catálogo nativo, a entidade selecionada nem a interpretação das políticas de acesso de outros plugins.
- Permanecem as restrições de acesso anônimo, atores de destino, membros de grupos filhos e desativação documentadas nesta entrega.

## 1.0.0 — 2026-10-22

Primeira entrega do ST Usuários por Grupo para os formulários nativos do GLPI.

### Funcionalidades

- Categoria própria e pergunta de seleção única de usuário pertencente a um grupo configurado.
- Configuração persistida em `Question.extra_data`, usando o ciclo de vida nativo.
- Pesquisa dinâmica com paginação, identificação de homônimos e exposição mínima de dados.
- Preservação do ID e rótulo calculado no envio, sem reescrita de respostas históricas.
- Resposta disponível para a descrição dos destinos nativos.
- Contratos oficiais de duplicação, exportação/importação e condições de visibilidade/vazio.
- Diagnóstico de leitura pelo console nativo.
- Catálogo de traduções nativo em português do Brasil e estrutura para outros idiomas.
- Documentação, suíte de contratos sem banco, integração com banco descartável, evidências de execução e roteiro de homologação.

### Segurança

- Grupo determinado pela pergunta persistida; não existe filtro de grupo aceito do respondente.
- Sessão, acesso ao formulário, vínculo da pergunta, grupo e entidade validados no servidor.
- Revalidação da elegibilidade antes de persistir cada resposta.
- Escopo de uma entidade ativa, com herança recursiva nativa e associação direta ao grupo.
- Exclusão de contas inativas/excluídas/fora da validade e do usuário de sistema.
- Rejeição de IDs malformados, arrays, dados inesperados e referências não resolvidas.
- Proteção CSRF nativa, limite de 60 buscas/minuto por sessão e respostas HTTP sem cache.
- Consultas pelo construtor nativo e busca literal, sem aceitar SQL ou condições do navegador.
- Escape contextual, rótulos em texto e logs limitados sem respostas, nomes ou segredos.

### Compatibilidade

- Implementação dirigida às fontes anexadas do GLPI 11.0.8 e 11.0.11; demais versões exigem nova avaliação.
- PHP mínimo 8.2 conforme os requisitos das versões analisadas.
- Verificação do método HTTP no próprio controller para evitar falhas de roteamento de plugins dessas versões.
- Sem dependências adicionais, tabelas próprias, alterações de core ou atribuição automática de atores.

### Limites registrados

- Seletores nativos de solicitante, observador, técnico e aprovador não incluem este tipo personalizado.
- Sem acesso anônimo, seleção múltipla, herança de grupos filhos ou predefinição de usuário.
- Desativação deve ser precedida da retirada de uso dos formulários dependentes.
- Testes locais não substituem a homologação do ambiente de destino; veja TESTING.md.
