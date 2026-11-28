# Changelog

## 1.0.0 — GLPI 11 / Nova identidade
- Renomeado para `stusersbygroup`, namespace `GlpiPlugin\Stusersbygroup`, nome internacional ST Users by Group.
- Base funcional mantida: `stusuariosgrupo` 1.3.0.
- Gettext com inglês-base; pt_BR, en_GB, en_US, es_ES e pt_PT; 111 chaves de produção com catálogos PO e MO completos.
- Comandos `plugins:stusersbygroup:diagnose` (alias `diagnostico`) e `plugins:stusersbygroup:migrate-identity`.
- Migração explícita, simulável e reversível para metadata das perguntas e respostas históricas, sem criação de tabelas, sem mudanças no core e sem escrita automática.
- Mantidos controles de autenticação, entidades, grupo, perfil, CSRF, validação de respostas e escopo do editor de aprovação.
- Documentação e testes atualizados. Histórico técnico da identidade antiga em `docs/legacy/` (resultados anteriores, não repetidos automaticamente).
- Preservada a API de extensões, o CSRF e o mecanismo de consulta específicos do GLPI 11, sem retroportar APIs exclusivas do GLPI 12.
