# Instalação e primeira homologação

## 1. Confirmar o destino e preservar o ambiente

Instale inicialmente em homologação. Identifique a pasta **real** dessa instalação; em Docker, identifique o volume da aplicação. Não substitua arquivos em uma pasta de produção por semelhança de nome.

Confirme GLPI 11 estável (`>=11.0.0` e `<12.0.0`) com os recursos nativos exigidos pelo plugin (ver COMPATIBILITY-1.3.0.md). Confira o PHP do servidor web e o PHP CLI; ambos devem atender aos requisitos do core e ser >= 8.2. Os resultados de teste desta entrega estão em TESTING-1.3.0.md.

Preserve backup consistente do banco, configuração, arquivos/documentos e plugins. Inclua os diretórios externos definidos pela instalação, por exemplo `GLPI_CONFIG_DIR`, `GLPI_VAR_DIR` e `GLPI_LOG_DIR`, quando aplicável. Use o procedimento de backup/restore da organização; não presuma que copiar apenas o código seja suficiente. Valide a restauração.

## 2. Conferir o pacote

Inspecione o ZIP e compare seu SHA-256 com o informado na entrega:

```bash
unzip -t stusuariosgrupo-glpi11-v1.3.0.zip
unzip -l stusuariosgrupo-glpi11-v1.3.0.zip
sha256sum stusuariosgrupo-glpi11-v1.3.0.zip
```

O ZIP contém uma única raiz `stusuariosgrupo/`. Não contém core GLPI, dump, senhas, bibliotecas externas, configuração de infraestrutura nem um instalador que altere serviços.

## 3. Copiar o plugin

Extraia o ZIP para uma pasta temporária de inspeção. Copie somente `stusuariosgrupo/` para `plugins/` da instância escolhida. A estrutura esperada é:

```text
plugins/stusuariosgrupo/setup.php
plugins/stusuariosgrupo/hook.php
plugins/stusuariosgrupo/src/
plugins/stusuariosgrupo/templates/
```

Não mantenha duas cópias do mesmo plugin em `plugins` e `marketplace`. Não acrescente outro nível `stusuariosgrupo/stusuariosgrupo/`. Para atualizar uma cópia existente, siga UPGRADE.md em vez de sobrescrever arquivos sem backup.

O usuário do processo PHP precisa ler arquivos e atravessar diretórios. Siga o padrão de proprietário/grupo/permissões usado pela instalação. Em Oracle Linux/RHEL com SELinux, preserve/aplique o contexto correspondente ao diretório de plugins da aplicação. Não desabilite SELinux e não use permissão 777. O plugin não precisa gravar dentro da própria pasta; os logs usam a infraestrutura nativa do GLPI.

Não é necessário executar Composer, NPM, criar banco, configurar cron, reiniciar containers ou alterar Nginx/PHP-FPM especificamente para este plugin. Se a política de OPcache da instalação exigir recarga do serviço após a troca de arquivos, faça isso na janela aprovada da instância correta.

## 4. Instalar e ativar pelo GLPI

Entre com um administrador autorizado e acesse **Configurar > Plugins**. Instale e ative **ST Usuários por Grupo 1.3.0**. O GLPI controla o estado do plugin; as funções de instalação não criam tabelas nem alteram formulários.

Se houve atualização de uma versão já instalada, limpe o cache nativo antes de reabrir os formulários. Execute na raiz do GLPI, **pela conta usual do servidor**, para refletir os templates novos:

```bash
php bin/console cache:clear
```

Recarregue a página do formulário após a limpeza. No laboratório GLPI 11.0.8, um template Twig antigo manteve a dica de mínimo de dois caracteres mesmo depois da atualização dos arquivos. A limpeza corrigiu a apresentação e a repetição do fluxo foi aprovada; essa etapa foi incorporada ao procedimento por esse motivo. Veja também [UPGRADE.md](UPGRADE.md).

Confirme a categoria/pergunta em **Administração > Formulários**. Execute na raiz do GLPI, com o usuário de serviço adequado:

```bash
php bin/console plugins:stusuariosgrupo:diagnostico
```

O resultado deve indicar versão permitida e pergunta registrada. Nenhuma pergunta dependente é criada automaticamente.

## 5. Homologar com dados fictícios

Crie um grupo de teste e associe diretamente pelo menos dois usuários de teste elegíveis. Mantenha um terceiro usuário fora do grupo. Todos devem ter a entidade/perfil adequados ao cenário.

Crie um formulário de teste com acesso autenticado. Adicione uma pergunta **Usuário de um grupo**, selecione o grupo e salve. Reabra para conferir. Teste com o perfil realista de respondente, não apenas com Super-Admin:

1. Abrir o campo sem digitar, confirmar a primeira página de integrantes e pesquisar também com um caractere; verificar nome sem ID visual e ID interno correto; pesquisar nome, sobrenome, login e e-mail parcial e passar o mouse para ver o e-mail.
2. Pesquisar usuário externo e confirmar ausência.
3. Selecionar integrante, removê-lo do grupo antes do envio e confirmar rejeição.
4. Reassociar, reenviar e conferir resposta e descrição do chamado de teste.
5. Testar obrigatório/opcional, entidade filha, grupo recursivo e múltiplas perguntas. Com a raiz selecionada, verificar um formulário filho autorizado no perfil ativo; confirmar a negação para entidades sem autorização e para direitos existentes somente em outro perfil.
6. Configurar a pergunta em **Etapas de validação > Resposta de perguntas específicas**, salvar/reabrir, enviar e confirmar a etapa e o aprovador real no chamado.
7. Configurar criação condicional por igualdade com um usuário; enviar com esse usuário e com outro, e conferir os resultados opostos.
8. Conferir que perguntas nativas e formulários sem o plugin mantêm seu comportamento. Consulte [TESTING-1.1.0.md](TESTING-1.1.0.md).

Não envie notificações para destinatários reais durante os testes. Configure a homologação conforme sua política de isolamento. Não use contas ou dados de produção na massa de teste.

Use a matriz completa de TESTING.md antes de liberar produção. Não considere o diagnóstico de configuração uma aprovação funcional.

## 6. Produção

Promova apenas o pacote aprovado, na janela e instância definidas pela organização, com backup e reversão disponíveis. A entrega não executa qualquer instalação em servidores da Service TIC.

Para toda atualização futura do GLPI, rode os testes da matriz 1.3.0 antes de produção. As verificações de recursos não substituem testes funcionais reais.
