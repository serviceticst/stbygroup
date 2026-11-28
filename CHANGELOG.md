# Changelog

## 2.0.0 — GLPI 12 / Nova identidade
- Renomeado para `stusersbygroup`, namespace `GlpiPlugin\Stusersbygroup`, nome internacional ST Users by Group.
- Base funcional mantida: `stusuariosgrupo` 2.0.2.
- Gettext com inglês-base; pt_BR, en_GB, en_US, es_ES e pt_PT; 115 chaves de produção com catálogos PO e MO completos.
- Comandos `plugins:stusersbygroup:diagnose` (alias `diagnostico`) e `plugins:stusersbygroup:migrate-identity`.
- Migração explícita, simulável e reversível para metadata das perguntas e respostas históricas, sem criação de tabelas, sem mudanças no core e sem escrita automática.
- Mantidos controles de autenticação, entidades, grupo, perfil, CSRF, validação de respostas e escopo do editor de aprovação.
- Documentação e testes atualizados. Histórico técnico da identidade antiga em `docs/legacy/` (resultados anteriores, não repetidos automaticamente).
- Preservadas as correções de URL do plugin, compatibilidade JSON e consultas parametrizadas que compunham a versão 2.0.2 para GLPI 12.0.2.
