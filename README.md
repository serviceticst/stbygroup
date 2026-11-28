# ST Users by Group — 1.0.0 / GLPI 11

**Service TIC Soluções Tecnológicas** · GPL-3.0-or-later  
Diretório: `stusersbygroup` · Namespace: `GlpiPlugin\Stusersbygroup`  
Nome sugerido do repositório: `st-users-by-group` (nenhum repositório remoto foi criado por este pacote).

## Sobre
Pergunta de formulário nativo para selecionar um usuário integrante direto e elegível do grupo configurado. Integração com condições, destinos e etapas de aprovação nativas. Preserva os filtros de acesso, perfil e entidade, a pesquisa, a validação no servidor, CSRF, a clonagem e a importação/exportação da base anterior.

## Requisitos
- GLPI 11.x estável, contratos verificados em tempo de execução; referência 11.0.13.
- PHP 8.2 ou superior, conforme os requisitos do GLPI.
- Não requer tabelas novas, alterações no core ou dependências adicionais.

## Idiomas
| Código | Nome localizado | Tipo de pergunta |
|---|---|---|
| pt_BR | ST Usuários por Grupo | Usuário de um grupo |
| en_GB / en_US | ST Users by Group | User from a group |
| es_ES | ST Usuarios por grupo | Usuario de un grupo |
| pt_PT | ST Utilizadores por Grupo | Utilizador de um grupo |

O GLPI carrega os catálogos Gettext (`locales/*.mo`) conforme a preferência do usuário. O inglês é o idioma-base. A tradução se aplica à categoria, ao tipo de pergunta, aos textos da interface, às mensagens de aprovação, configuração e diagnóstico. Nomes de grupos, usuários, perguntas e formulários cadastrados pelo administrador não são traduzidos automaticamente. O nome exibido na administração de plugins pode refletir a metadata gravada/cacheada pelo core; não é feita alteração global no banco para traduzi-lo por sessão.

## Instalação e migração
- Instalação nova: [INSTALL.md](INSTALL.md).
- Instalação com `stusuariosgrupo`: **[UPGRADE.md](UPGRADE.md)** antes de qualquer substituição.
- Testes: [TESTING.md](TESTING.md).
- Segurança: [SECURITY.md](SECURITY.md).
- Arquitetura: [ARCHITECTURE.md](ARCHITECTURE.md).

A versão 1.0.0 é a primeira versão com a nova identidade para GLPI 11, derivada do antigo ST Usuários por Grupo 1.3.0. A numeração foi reorganizada, não revertida. Não instale a distribuição de GLPI 12 neste ambiente.
