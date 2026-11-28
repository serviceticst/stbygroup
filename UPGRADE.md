# Migração de identidade: stusuariosgrupo → stusersbygroup

**Leia tudo antes de usar.** Procedimento para GLPI 12 já atualizado e funcional. Não é um procedimento de upgrade do core GLPI 11 para 12. Não execute em produção sem testar uma cópia restaurável do banco.

## O que muda
- `glpi_forms_questions.type`: classe exata `GlpiPlugin\Stusuariosgrupo\QuestionType\UserFromGroup` para `GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup`.
- `glpi_forms_answerssets.answers`: somente o campo de metadata `raw_question_type` dos objetos de resposta com essa classe exata. A troca é por tokens JSON, não por substituição textual global; preserva os IDs, labels, valores e dados de usuários.
- Configuração do grupo (`extra_data`), IDs/UUIDs, condições, destinos, estratégias de aprovação, tickets, validações e relações não são regravados. O core mantém a identificação de cada pergunta e as referências por IDs/UUIDs. O plugin não cria tabelas.
- Backups externos de exportações JSON continuam intactos. Reexporte os formulários após migrar; exportações antigas contêm o tipo anterior e devem ser importadas com o plugin antigo em ambiente separado antes de remigrar/reexportar.

## Preparação e simulação
1. Faça backup completo do banco e dos volumes de plugins/configuração/arquivos. Confirme restauração em ambiente separado. Guarde o pacote antigo 2.0.2 fora de qualquer diretório que o GLPI escaneie.
2. Instale a pasta nova `stusersbygroup` lado a lado com a antiga. Durante a janela, restrinja acesso web/API e interrompa cron, workers e qualquer outro processo que escreva no banco. O modo de manutenção sozinho não interrompe todos esses processos.
3. Habilite manutenção (`php bin/console maintenance:enable`). Desative o antigo (não desinstale), instale e ative o novo. Não abra nem salve formulários dependentes durante a transição; o core pode omitir tipos não registrados. Use CLI/local administrativo conforme a política do ambiente.
4. Em um shell **como o usuário de serviço do GLPI**, crie uma pasta privada e persistente fora do webroot (ajuste caminho conforme seu ambiente). Exemplo Linux:

```bash
umask 077
mkdir -p /var/lib/glpi/stusersbygroup-migration
chmod 700 /var/lib/glpi/stusersbygroup-migration
```

Se `/var/lib/glpi` for a raiz de código do seu ambiente, escolha outro volume privado fora dela. A pasta precisa ser gravável pelo usuário do serviço e não exposta por servidor web.

5. Na raiz real do GLPI, execute a simulação. O arquivo deve não existir antes do comando:

```bash
php bin/console plugins:stusersbygroup:migrate-identity --dry-run \
  --plan-file=/var/lib/glpi/stusersbygroup-migration/plan.json
```

Sem `--plan-file`, o comando somente imprime contagens. Com o arquivo, ele salva um plano privado (0600) contendo IDs, quantidades e hashes antes/depois, sem valores de respostas, senhas ou dados de usuários. Revise as contagens e confirme que o banco e a versão correspondem ao ambiente desejado. O plano não substitui backup. O comando lê conjuntos de respostas em lotes de 500; em bases grandes pode levar tempo.

## Aplicação
Somente quando o backup e a simulação forem conferidos, a janela estiver ativa e todos os outros escritores estiverem parados:

```bash
php bin/console plugins:stusersbygroup:migrate-identity --apply \
  --plan-file=/var/lib/glpi/stusersbygroup-migration/plan.json \
  --confirm-backup-and-offline
php bin/console cache:clear
php bin/console plugins:stusersbygroup:diagnose --json
php bin/console plugins:stusersbygroup:migrate-identity --dry-run
```

A aplicação exige o GLPI em manutenção, banco primário, tabelas InnoDB e somente a nova identidade ativa. Revalida o plano contra o banco e executa em uma transação, checando as linhas escritas e verificando que não restam referências antigas. Um plano divergente, dados ambíguos ou falha de verificação bloqueiam a aplicação. Não há escrita automática na instalação. O controle de concorrência exige que todos os escritores estejam realmente interrompidos; a flag de confirmação não pode verificar os processos externos.

Confirme que a nova simulação retorna 0 perguntas e 0 respostas antigas, que o diagnóstico lista as perguntas esperadas, que os grupos e aprovações estão corretos e que as respostas históricas podem ser consultadas. Teste os quatro idiomas e os fluxos de acesso, seleção e aprovação numa cópia de homologação. Retire a pasta antiga dos diretórios de plugins somente após aprovação, preservando a cópia de backup. Não é necessário apagar manualmente o registro do plugin antigo. Libere o acesso e reinicie os processos somente após a validação.

## Reversão
Somente durante a mesma janela de manutenção, **antes de reabrir o acesso e antes de novas respostas/perguntas com a identidade nova**. Mantenha o novo plugin ativo e o antigo inativo até a reversão ser concluída. Use o mesmo plano:

```bash
php bin/console plugins:stusersbygroup:migrate-identity --rollback \
  --plan-file=/var/lib/glpi/stusersbygroup-migration/plan.json \
  --confirm-backup-and-offline
php bin/console cache:clear
```

O comando revalida hashes, IDs e referências; recusa se registros forem editados ou se existirem referências novas fora do plano. Depois de sucesso, desative o novo plugin e restaure/ative o antigo da cópia mantida. Limpe o cache e confirme o funcionamento. Se ocorrer erro, mantenha a manutenção, preserve logs e plano e use o backup testado conforme o procedimento do administrador. Não force atualização por SQL, não gere um novo plano para "corrigir" uma reversão e não ignore falhas. Após retomar a operação, a reversão exige outra migração planejada ou restauração avaliada para não perder novos registros.

## Limites de validação
A implementação foi verificada por testes locais com banco simulado. O script não foi executado contra o seu banco e a migração deve ser homologada em uma cópia real. O modo de manutenção do GLPI não substitui o isolamento operacional e o backup. Os registros de ciclo de vida do plugin são geridos pelo próprio GLPI.
