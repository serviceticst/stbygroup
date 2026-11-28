# ST Users by Group

**Português (Brasil)** | [English](https://github.com/serviceticst/stbygroup/blob/main/README.en.md)

![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-36527B) ![GLPI 11](https://img.shields.io/badge/GLPI%2011-v1.0.0-1769AA) ![GLPI 12](https://img.shields.io/badge/GLPI%2012-v2.0.0-1769AA) ![License](https://img.shields.io/badge/license-GPL--3.0--or--later-1B7F4B) ![Languages](https://img.shields.io/badge/idiomas-4-555555)

**Seleção de usuários por grupo nos formulários nativos do GLPI.**

Desenvolvido pela **[Service TIC Soluções Tecnológicas](https://servicetic.com.br)**.

## Sobre o plugin

O **ST Users by Group** adiciona um tipo de pergunta aos formulários nativos do GLPI que permite restringir a seleção de usuários aos integrantes diretos e elegíveis de um grupo configurado pelo administrador.

A resposta pode ser utilizada nas condições do formulário e na configuração dos destinos e das etapas de aprovação nativas. Assim, é possível criar fluxos de atendimento em que o solicitante escolhe, por exemplo, um gerente ou responsável de uma lista previamente autorizada, sem disponibilizar indiscriminadamente todos os usuários da plataforma.

## Funcionalidades

- Tipo de pergunta **Usuário de um grupo** integrado ao editor de formulários nativos.
- Configuração do grupo permitido por pergunta e opção de obrigatoriedade.
- Seleção única e pesquisa por nome, sobrenome, login e e-mail, respeitando os critérios de elegibilidade e acesso.
- Uso da resposta em condições e etapas de aprovação nativas do GLPI, inclusive na configuração de destinos de chamados.
- Validação no servidor da associação do usuário ao grupo e dos controles de acesso aplicáveis.
- Compatibilidade com clonagem, exportação e importação de formulários que utilizem o mesmo tipo de pergunta registrado.
- Diagnóstico por linha de comando e registro de eventos do plugin.
- Traduções nativas Gettext, sem configuração separada de idioma.
- Instalação sem alterações no core, novas tabelas ou dependências externas adicionais.

## Qual versão devo instalar?

| GLPI | Plugin | PHP mínimo do plugin | Arquivo ZIP | Referência técnica |
| --- | --- | --- | --- | --- |
| 11.x estável | **1.0.0** | 8.2 | `stusersbygroup-glpi11-v1.0.0.zip` | 11.0.13 |
| 12.x estável | **2.0.0** | 8.3 | `stusersbygroup-glpi12-v2.0.0.zip` | 12.0.2 |

Baixe o arquivo correspondente na seção **Releases** deste repositório. Observe também os requisitos de PHP e extensões da sua própria versão do GLPI.

As distribuições são independentes e compartilham o identificador `stusersbygroup`. Não misture seus arquivos nem tente instalá-las lado a lado na mesma instância. O verificador de compatibilidade do plugin pode bloquear uma versão do core cujos contratos tenham mudado; a indicação de uma série do GLPI não certifica todas as suas versões futuras.

## Idiomas

| Idioma | Locale | Nome da pergunta |
| --- | --- | --- |
| Português do Brasil | `pt_BR` | Usuário de um grupo |
| Inglês | `en_GB` / `en_US` | User from a group |
| Espanhol | `es_ES` | Usuario de un grupo |
| Português de Portugal | `pt_PT` | Utilizador de um grupo |

O GLPI carrega os catálogos `.mo` de acordo com a preferência de idioma do usuário; os arquivos `.po` também acompanham o código-fonte. Textos cadastrados pelo administrador, como nomes de grupos e perguntas, não são traduzidos automaticamente. O nome mostrado na administração de plugins pode refletir a metadata armazenada ou em cache pelo core.

## Instalação

> [!IMPORTANT]
> Se você já utiliza `stusuariosgrupo`, leia a seção **Migração da identidade anterior** antes de instalar ou substituir arquivos.

1. Confirme a série do GLPI, a versão do PHP e os requisitos do ambiente.
2. Baixe o ZIP correto em **Releases** e extraia-o no diretório de plugins configurado no GLPI.
3. Confirme que existe uma única pasta `stusersbygroup/` diretamente nesse diretório, sem uma pasta intermediária. O usuário do serviço deve conseguir ler os arquivos.
4. Acesse **Configurar > Plugins**, instale e ative o ST Users by Group.
5. Na raiz real do GLPI, com o usuário do serviço, execute:

   ```bash
   php bin/console cache:clear
   php bin/console plugins:stusersbygroup:diagnose --json
   ```

Em Docker, extraia os arquivos no volume persistente correspondente aos plugins. Não utilize `chmod 777`. Consulte `INSTALL.md` dentro do ZIP para instruções completas.

## Como utilizar

1. Cadastre ou confira o grupo e seus membros no GLPI.
2. Abra **Administração > Formulários** e crie ou edite um formulário.
3. Adicione uma pergunta do tipo **Usuário de um grupo** e escolha o grupo permitido.
4. Configure a obrigatoriedade e, se necessário, utilize a resposta nas condições ou nas etapas de aprovação do destino.
5. Salve o formulário e faça um teste no catálogo de serviços com um usuário representativo do perfil de acesso.
6. Confirme se apenas os usuários elegíveis aparecem e se o destino e o fluxo de aprovação são executados conforme a configuração.

## Migração da identidade anterior

O ST Users by Group substitui a identidade anterior `stusuariosgrupo`. A alteração do diretório e do namespace não é uma atualização por simples substituição de pasta.

> [!WARNING]
> Não desinstale o plugin antigo nem abra/salve formulários dependentes durante a troca. Faça backup restaurável, homologue em cópia da base e siga integralmente o `UPGRADE.md` da distribuição correspondente. A migração do identificador não é um procedimento de atualização do core do GLPI.

O novo plugin oferece uma migração explícita, com simulação, plano e reversão controlada. A simulação abaixo é somente de leitura do banco e deve ser executada após a preparação indicada em `UPGRADE.md`:

```bash
php bin/console plugins:stusersbygroup:migrate-identity --dry-run
```

O procedimento foi projetado para preservar IDs, configurações, condições, destinos, aprovações e valores históricos, ajustando as referências de tipo de pergunta e metadata de respostas. A aplicação exige manutenção, backup, isolamento de escritores externos e um plano previamente conferido. Não há migração automática na instalação. Reexporte formulários após a migração.

## Segurança e privacidade

O plugin emprega validação no servidor, mecanismos de autenticação e CSRF do GLPI, restrições de entidade, perfil e associação ao grupo, além de verificações de compatibilidade. No GLPI 12, mantém as correções de geração de URLs e de construção de consultas parametrizadas da base anterior. Consulte `SECURITY.md` para detalhes e limites de segurança.

## Validação e suporte

Os dois pacotes passaram por verificações de sintaxe, lógica local, catálogos de idiomas e migração simulada. A edição para GLPI 12 também passou por verificações isoladas utilizando a distribuição real 12.0.2, sem execução SQL no banco do usuário. A base anterior 2.0.2 teve funcionamento confirmado em homologação; isso não certifica automaticamente a nova identidade.

A homologação integral das novas distribuições — incluindo navegador, banco, fluxos de aprovação e migração — permanece recomendada antes da implantação em produção. Os resultados e as limitações estão em `TESTING.md` dentro de cada pacote.

Para reportar problemas, utilize a seção **Issues** do repositório, quando habilitada, informando as versões de GLPI, PHP e plugin, o comportamento esperado e os passos de reprodução. Remova credenciais, tokens e dados pessoais dos logs e capturas.

## Documentação distribuída

Cada ZIP acompanha `INSTALL.md`, `UPGRADE.md`, `CHANGELOG.md`, `COMPATIBILITY.md`, `SECURITY.md`, `ARCHITECTURE.md`, `TESTING.md`, a licença e o manifesto `MANIFEST.sha256`.

## Licença e autoria

Distribuído sob **GNU General Public License v3.0 ou posterior (GPL-3.0-or-later)**. Consulte o arquivo `LICENSE` incluído no pacote.


***
### Desenvolvido por: Service TIC Soluções Tecnológicas (Developed by: Service TIC Technological Solutions)

- [![E-mail](https://img.icons8.com/ios-filled/16/ffffff/mail.png)](mailto:contato@servicetic.com.br) **E-mail**: [contato@servicetic.com.br](mailto:contato@servicetic.com.br)
- [![Website](https://img.icons8.com/ios-filled/16/ffffff/domain.png)](http://www.servicetic.com.br) **Site**: [www.servicetic.com.br](http://www.servicetic.com.br)
- [![LinkedIn](https://img.icons8.com/ios-filled/16/ffffff/linkedin-circled.png)](https://www.linkedin.com/company/serviceticst) **LinkedIn**: [@serviceticst](https://www.linkedin.com/company/serviceticst)
- [![Instagram](https://img.icons8.com/ios-filled/16/ffffff/instagram-new.png)](https://www.instagram.com/serviceticst) **Instagram**: [@serviceticst](https://www.instagram.com/serviceticst)
- [![Facebook](https://img.icons8.com/ios-filled/16/ffffff/facebook-new.png)](https://www.facebook.com/serviceticst) **Facebook**: [@serviceticst](https://www.facebook.com/serviceticst)
- [![X](https://img.icons8.com/ios-filled/16/ffffff/x.png)](https://x.com/serviceticst) **Twitter**: [@serviceticst](https://x.com/serviceticst)
- [![YouTube](https://img.icons8.com/ios-filled/16/ffffff/youtube-squared.png)](https://youtube.com/c/serviceticst) **YouTube**: [@serviceticst](https://youtube.com/c/serviceticst)
- [![WhatsApp](https://img.icons8.com/ios-filled/16/ffffff/whatsapp.png)](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N) **WhatsApp Channel**: [Clique aqui](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N)

[![image](https://github.com/user-attachments/assets/17192a13-f0b6-4531-add0-99c7f46c24b0)](https://servicetic.com.br/links/)
