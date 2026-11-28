# Testes e critérios de liberação — 1.2.0

## Executado no ambiente de edição

- Inspeção do ZIP original 1.1.0 e auditoria das restrições de versão.
- Comparação pontual de contratos com as fontes oficiais do GLPI 11.0.0/11.0.1/11.0.12.
- `php -l` sobre todos os arquivos PHP do novo pacote.
- Matriz sintética de versões/capacidades em `tests/compatibility-smoke.php`. **Mocks não substituem GLPI operacional.**
- Validação de estrutura e integridade do ZIP (manifesto SHA-256 / teste de leitura).

**Não executado aqui:** aplicação em GLPI 11.0.12, inicialização real com vendor GLPI, testes SQL/integração, Twig, navegador, perfis, submissão de formulário, etapas de aprovação ou produção. Evidências anteriores em `tests/results/1.1.0/` são históricas e não foram geradas por esta nova edição.

## Exemplo de testes somente leitura em homologação

```bash
# Executar na raiz real da instância, com backups já existentes.
php -v
php bin/console plugins:stusuariosgrupo:diagnostico --json
php plugins/stusuariosgrupo/tests/run.php "$(pwd)"
```

A suíte `tests/run.php` não realiza gravação no banco por projeto; `tests/integration.php` é separada e só deve ser executada em ambiente descartável, com dados fictícios, após leitura de `tests/README-integration.md`.

## Checklist obrigatório de homologação funcional

- [ ] Plugin reconhecido/ativo em `Configurar > Plugins`; uma única pasta `stusuariosgrupo` instalada.
- [ ] Diagnóstico com `supported_version = true`, `question_registered = true`, zero configurações inválidas.
- [ ] Pergunta aparece no editor nativo, permite configurar grupo; salvar/reabrir mantém `groups_id`.
- [ ] Busca carrega usuários do grupo autorizado e não lista usuários externos ao escopo ou à entidade.
- [ ] Rejeita usuário fora do grupo/inativo, entrada adulterada, CSRF ausente, sessão expirada.
- [ ] Respostas opcionais/obrigatórias e edição de formulários funcionam com perfis apropriados.
- [ ] Etapa de aprovação por **Resposta de perguntas específicas** seleciona a pergunta, salva/reabre e gera a validação para o usuário selecionado.
- [ ] Condições de igualdade/desigualdade com usuário selecionado operam corretamente.
- [ ] Duplicação, exportação/importação e respostas históricas funcionam.
- [ ] Testes sem efeitos colaterais em perguntas nativas e plugins existentes.
- [ ] Testes em instâncias GLPI 11.0.0/11.0.1 se suporte às versões iniciais for necessário.

Se qualquer etapa falhar, **não publicar a edição em produção**. Preserve logs do GLPI, versão exata do PHP, versão do GLPI, resultado de diagnóstico, prints e trace HTTP sem tokens.
