# Integração com GLPI 12 — ainda não executada

## Verificação inicial sem banco

Na pasta do plugin, use o caminho absoluto da instalação real do GLPI 12.0.2:

```bash
php tests/preflight.php /caminho/absoluto/glpi
php tests/search-criteria.php /caminho/absoluto/glpi
```

O primeiro verifica requisitos e carrega as classes do plugin contra a distribuição real; o segundo compila SQL com o DBAL real, sem executar consultas. Não inicializam o kernel, nem acessam o banco. A execução com core real ainda está pendente; não confundir com os testes locais simulados.

## Integração completa (somente laboratório descartável)

Use instalação nova descartável de GLPI 12.0.2, com plugin instalado/ativo, PHP CLI adequado, tabelas InnoDB, banco `stug_1202` ou `stug_test_<sufixo>` (letras minúsculas, números e `_`) e defaults esperados pelo script (usuário admin 2, perfil 4, perfil autosserviço 1 e perfil 3 existente). Nunca renomeie banco operacional para contornar a proteção. Desabilite notificações externas no laboratório.

```bash
php tests/run.php /caminho/absoluto/glpi
php tests/destination-batch.php /caminho/absoluto/glpi
php tests/integration.php /caminho/absoluto/glpi --apply-fixtures
```

O primeiro usa classes reais do core sem banco; o segundo usa classes reais e iterador de banco simulado; o terceiro cria fixtures e testa rollback em banco real. Logs, cache, sessões e lacunas de AUTO_INCREMENT não são revertidos. Revise o roteiro antes de executar. Os testes foram adaptados aos contratos novos, mas não rodados com o GLPI 12 nesta entrega. Resultados históricos em `docs/glpi11/tests-results/` referem-se exclusivamente ao GLPI 11.

## Regressão local da versão 2.0.2 (sem GLPI/banco)

```bash
php tests/offline.php
php tests/render-url.php
php tests/search-criteria.php
php tests/audit.php
node tests/editor-scope.js
for scenario in official explicit static nullable mixed untyped typed-serialize union-return wrong-input wrong-return non-static reference variadic extra-param wrong-serialize new-method missing-factory missing-parent; do
  php tests/json-contract.php "$scenario" || exit 1
done
```

Apenas o primeiro cenário replica a assinatura oficial consultada; os demais são variantes simuladas para validar a política de compatibilidade. Não substitui os três testes de integração anteriores.
