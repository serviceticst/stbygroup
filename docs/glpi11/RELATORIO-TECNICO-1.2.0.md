# Relatório técnico objetivo — ST Usuários por Grupo 1.2.0

**Alvo:** família GLPI 11.0.x; problema relatado em GLPI 11.0.12.  
**Origem:** pacote `stusuariosgrupo-glpi11-v1.1.0.zip` enviado pelo usuário.  
**Data:** 2026-11-10.

## Causa comprovada na versão anterior

O plugin 1.1.0 declara um intervalo `min=11.0.8`/`max=11.0.12`, mas `setup.php::plugin_stusuariosgrupo_check_prerequisites()` e `src/Compatibility.php::isSupported()` permitem somente os valores exatos 11.0.8 e 11.0.11. Na instância 11.0.12, a verificação de pré-requisitos falha e o `plugin_init_stusuariosgrupo()` não registra a pergunta.

## Alterações implementadas

1. `setup.php`: versão 1.2.0, metadados `>=11.0.0` e `<11.0.99`, pré-requisito por APIs reais em vez de whitelist. Metadados literais evitam depender do autoloader no momento da descoberta do plugin.
2. `src/Compatibility.php`: detecta classes, interfaces, métodos de registro e estratégia de validação específicas do GLPI nativo; rejeita GLPI fora da família 11.0.x, versões de PHP incompatíveis e APIs ausentes.
3. `src/QuestionType/UserFromGroup.php`: mantém o FQCN persistido e implementa a interface de validação antecipada onde ela existe. No GLPI 11.0.0, a validação autorizativa continua ocorrendo em `prepareEndUserAnswer()` antes da persistência.
4. `src/QuestionType/UserFromGroupImplementation.php`: implementação extraída da pergunta original, preservando o escopo de pesquisa, verificação de acesso, validação, importação/exportação e condições sem alterações semânticas deliberadas.
5. `tests/run.php`, `tests/integration.php` e `tests/compatibility-smoke.php`: retirado o bloqueio por patch exato e adicionada matriz sintética.
6. Documentação de instalação, atualização, compatibilidade e critérios de homologação revisada. Evidências antigas 1.1.0 preservadas e marcadas como históricas.

## Preservação de dados

Não houve alteração dos nomes das classes persistidas, da configuração `groups_id`, do formato dos snapshots `User/items_id/label`, de SQL nem de tabelas nativas. Nenhum script modifica o banco na instalação ou atualização. O plugin ainda depende dos contratos do GLPI para interpretar os dados históricos e por isso deve continuar instalado enquanto houver formulários dependentes.

## Verificações executadas

- Inspeção e integridade do ZIP recebido.
- Comparação pontual do código oficial GLPI 11.0.0/11.0.1/11.0.12 e documentação de plugin oficial.
- Teste sintético de matrizes com a versão 11.0.12 e de caminhos com interface de validação presente/ausente.
- Lint PHP completo, checagem sintática JavaScript e integridade do novo ZIP.

## Limite de evidência

**Não foi homologado em GLPI 11.0.12 real** com PHP web, banco, perfis, formulário publicado, AJAX, aprovação gerada ou navegador; também não foi demonstrado o funcionamento integral em todas as versões passadas/futuras de 11.0.x. A compatibilidade funcional deve ser confirmada pelos testes listados em `TESTING-1.2.0.md` antes de produção. Sem isso, o status correto é **candidato para homologação**, não “100% validado”.

## Fontes oficiais

- GLPI 11.0.12: https://github.com/glpi-project/glpi/tree/11.0.12
- GLPI 11.0.0: https://github.com/glpi-project/glpi/tree/11.0.0
- GLPI 11.0.1: https://github.com/glpi-project/glpi/tree/11.0.1
- Modelo oficial de requisitos de plugin: https://github.com/pluginsGLPI/empty/blob/main/setup.php.tpl
