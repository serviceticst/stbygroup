# ST Users by Group v2.0.0 — GLPI 12

**Português (Brasil)** | [English](https://github.com/serviceticst/stbygroup/blob/glpi12/README.en.md)

![Release](https://img.shields.io/badge/release-v2.0.0-1769AA) ![GLPI](https://img.shields.io/badge/GLPI-12.x-36527B) ![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4) ![License](https://img.shields.io/badge/license-GPL--3.0--or--later-1B7F4B)

**Selecione usuários de um grupo específico nos formulários nativos do GLPI.**

Desenvolvido pela **[Service TIC Soluções Tecnológicas](https://servicetic.com.br)**.

[Documentação principal do projeto](https://github.com/serviceticst/stbygroup/blob/main/README.md)

## Sobre este lançamento

O **ST Users by Group v2.0.0** é um plugin desenvolvido para o GLPI 12 que permite restringir a seleção de usuários nos formulários nativos aos integrantes elegíveis de um grupo configurado pelo administrador.

A integração com o GLPI 12 contempla condições, destinos e etapas de aprovação, com proteção CSRF, validação no servidor e consultas parametrizadas.

## Destaques da versão

- Identificador e diretório: `stusersbygroup`.
- Namespace PHP: `GlpiPlugin\Stusersbygroup`.
- Tipo de pergunta para seleção única de usuários pertencentes ao grupo permitido, com pesquisa e validação de elegibilidade.
- Integração com condições, destinos e etapas de aprovação dos formulários nativos.
- Controle de acesso, entidades, perfis e proteção CSRF, com validações no servidor.
- Suporte a clonagem, importação e exportação de formulários com o tipo de pergunta registrado.
- Internacionalização com 115 chaves de tradução nos cinco catálogos Gettext compilados.
- Diagnóstico por CLI.
- Sem alterações no core, novas tabelas ou dependências externas adicionais.

## Compatibilidade

| Requisito | Versão |
| --- | --- |
| Plugin | **2.0.0** |
| GLPI | **12.x estável** |
| Intervalo | A partir de 12.0.0 e inferior a 13.0.0 |
| Referência técnica | 12.0.2 |
| PHP mínimo do plugin | 8.3+ |
| Diretório | `stusersbygroup` |
| Licença | GPL-3.0-or-later |

Respeite também os requisitos do próprio GLPI. O verificador de contratos pode bloquear versões incompatíveis. Este pacote não deve ser instalado na outra geração do GLPI.

## Idiomas

| Idioma | Locale |
| --- | --- |
| Português do Brasil | `pt_BR` |
| Inglês | `en_GB`, `en_US` |
| Espanhol | `es_ES` |
| Português de Portugal | `pt_PT` |

Os arquivos `.po` e `.mo` são incluídos. O idioma segue as preferências do usuário no GLPI. Nomes de grupos e textos cadastrados no formulário não são traduzidos automaticamente, e a administração de plugins pode exibir metadata armazenada pelo core.

## Download e instalação

Baixe **`stusersbygroup-glpi12-v2.0.0.zip`** nos arquivos anexados a este release (Assets).

1. Extraia o ZIP no diretório de plugins configurado no GLPI. Em Docker, utilize o volume persistente correspondente.
2. Confira que a pasta `stusersbygroup` está diretamente no diretório de plugins e é legível pelo usuário do serviço.
3. Acesse **Configurar > Plugins**, instale e ative o ST Users by Group.
4. Na raiz real do GLPI, execute como usuário do serviço:

   ```bash
   php bin/console cache:clear
   php bin/console plugins:stusersbygroup:diagnose --json
   ```

5. Em **Administração > Formulários**, adicione uma pergunta **Usuário de um grupo**, selecione o grupo permitido e configure, quando aplicável, as condições e etapas de aprovação. Teste no catálogo de serviços.

Consulte o arquivo `INSTALL.md` distribuído no ZIP para mais detalhes. Para instalações existentes, faça um backup antes de qualquer atualização e consulte a documentação técnica do pacote.

## Segurança e validação

37 arquivos PHP aprovados na verificação de sintaxe, 45 verificações de lógica local, 6 verificações JavaScript simuladas, 9 testes de política de versões e 5 catálogos MO. Também foram aprovadas 128 verificações isoladas com o código real do GLPI 12.0.2, sem consultas ao banco.

As verificações locais e simuladas não equivalem a testes funcionais completos em produção. A instalação web, os fluxos de aprovação e os quatro idiomas em sessões reais devem ser homologados antes da implantação. Consulte `TESTING.md`, `SECURITY.md` e `COMPATIBILITY.md` do pacote para resultados e limitações.

## Arquivos do release

- `stusersbygroup-glpi12-v2.0.0.zip` — plugin completo, traduções e documentação.
- `MANIFEST.sha256` — manifesto de integridade dos arquivos, incluído no ZIP.
- `LICENSE` — GPL v3 ou posterior, incluída no ZIP.

Para reportar erros, utilize **Issues** do repositório, quando habilitada, com versões, passos de reprodução e logs sanitizados.

***

### Desenvolvido por: Service TIC Soluções Tecnológicas

- [![E-mail](https://img.icons8.com/ios-filled/16/ffffff/mail.png)](mailto:contato@servicetic.com.br) **E-mail**: [contato@servicetic.com.br](mailto:contato@servicetic.com.br)
- [![Website](https://img.icons8.com/ios-filled/16/ffffff/domain.png)](http://www.servicetic.com.br) **Site**: [www.servicetic.com.br](http://www.servicetic.com.br)
- [![LinkedIn](https://img.icons8.com/ios-filled/16/ffffff/linkedin-circled.png)](https://www.linkedin.com/company/serviceticst) **LinkedIn**: [@serviceticst](https://www.linkedin.com/company/serviceticst)
- [![Instagram](https://img.icons8.com/ios-filled/16/ffffff/instagram-new.png)](https://www.instagram.com/serviceticst) **Instagram**: [@serviceticst](https://www.instagram.com/serviceticst)
- [![Facebook](https://img.icons8.com/ios-filled/16/ffffff/facebook-new.png)](https://www.facebook.com/serviceticst) **Facebook**: [@serviceticst](https://www.facebook.com/serviceticst)
- [![X](https://img.icons8.com/ios-filled/16/ffffff/x.png)](https://x.com/serviceticst) **Twitter**: [@serviceticst](https://x.com/serviceticst)
- [![YouTube](https://img.icons8.com/ios-filled/16/ffffff/youtube-squared.png)](https://youtube.com/c/serviceticst) **YouTube**: [@serviceticst](https://youtube.com/c/serviceticst)
- [![WhatsApp](https://img.icons8.com/ios-filled/16/ffffff/whatsapp.png)](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N) **Canal do WhatsApp**: [Clique aqui](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N)

[![Service TIC](https://github.com/user-attachments/assets/17192a13-f0b6-4531-add0-99c7f46c24b0)](https://servicetic.com.br/links/)
