# Segurança

- O grupo e a pergunta são resolvidos no servidor. A listagem é limitada a membros diretos elegíveis, com escopo de entidade, sessão e perfil. A seleção é revalidada antes da preparação da resposta.
- Mantidos controles CSRF e autenticação nativos da versão de GLPI correspondente, limites de pesquisa e auditoria sem nomes, tokens ou valores submetidos.
- O JavaScript do editor é limitado às perguntas/estratégias de aprovação do formulário. A aprovação é processada pela implementação nativa do GLPI.
- Traduções são tratadas como textos e os templates preservam o escaping HTML/JS existente.
- A migração é exclusivamente administrativa, via CLI, sem endpoint web. Exige confirmação explícita de backup e operação offline, manutenção, banco primário, tabelas transacionais, plano privado e verificação antes e depois. Sem mudanças automáticas no banco na instalação ou desinstalação.
- Nenhuma dependência externa nova. A homologação em cópia real continua necessária. Para o modelo de ameaças e detalhes da base, consulte o histórico em `docs/legacy/SECURITY.md`.
