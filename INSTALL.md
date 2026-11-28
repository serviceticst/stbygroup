# Instalação — GLPI 11

## Instalação nova
1. Confirme que o ambiente usa GLPI 11.x estável e PHP 8.2+.
2. Extraia `stusersbygroup-glpi11-v1.0.0.zip` no diretório de plugins configurado pelo GLPI (não crie uma pasta adicional). A raiz do pacote é `stusersbygroup/`.
3. Atribua permissão de leitura ao usuário do serviço; diretórios 755 e arquivos 644 são suficientes na configuração habitual. Não utilize chmod 777.
4. No GLPI, acesse Configurar > Plugins e instale/ative o ST Users by Group. Em Docker, faça a extração no volume de plugins persistente, não em um caminho efêmero do contêiner.
5. Na raiz real do GLPI, como o usuário de serviço, execute `php bin/console cache:clear` e `php bin/console plugins:stusersbygroup:diagnose --json`.
6. Crie um formulário de teste com a pergunta User from a group (nome localizado), selecione um grupo e valide as permissões, os usuários elegíveis e a abertura de chamado com etapa de aprovação.

## Já usa stusuariosgrupo?
Não substitua a pasta, não desinstale o plugin antigo e não altere diretamente as classes no banco. Siga UPGRADE.md com backup e manutenção. A nova identidade representa um plugin distinto para o GLPI.

## Idiomas
Em Preferências do usuário, altere o idioma do GLPI. Se necessário, encerre e inicie a sessão, limpe o cache e recarregue o navegador. Após instalar catálogos novos, um reload do PHP pode ser necessário em ambientes com cache persistente.
