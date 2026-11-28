# Compatibilidade — ST Usuários por Grupo 1.3.0

| Escopo | Estado desta entrega |
|---|---|
| GLPI 11.0.8 | Distribuição enviada; 122 testes isolados aprovados |
| GLPI 11.0.13 | Distribuição enviada; 122 testes isolados aprovados |
| Demais GLPI 11 estáveis | Alvo da faixa de versão, condicionado aos contratos; homologação pendente |
| GLPI 11.0.0 | Fallback de validação durante a preparação da resposta preservado; consulta parcial ao código oficial, execução pendente |
| GLPI 11.1.x e demais futuras versões 11 | Não bloqueadas pela numeração estável; podem ser recusadas por mudança de contrato |
| GLPI 10, GLPI 12, versões dev/RC | Fora do escopo e recusadas |
| PHP | Mínimo 8.2 e requisitos do core; execução isolada feita em PHP 8.4.24 |

`setup.php`: mínimo 11.0.0, máximo 12.0.0 exclusivo. `Compatibility.php` complementa a regra com versão estável e verificação de classes, interfaces, métodos públicos, constantes, assinaturas de extensão e parâmetros nomeados de controle de acesso. Não há lista fixa de patches. O resultado de suporte é reutilizado somente no processo da requisição, não em cache persistente. A validação conservadora pode rejeitar um core mesmo que uma adaptação seja simples; não contorne a checagem. Ela não detecta todas as mudanças semânticas, de DOM, PHP, banco ou dependências.

A classe persistida `GlpiPlugin\Stusuariosgrupo\QuestionType\UserFromGroup` não foi renomeada. O fallback sem interface de validação antecipada foi mantido. O carregamento do tipo é evitado quando a verificação detecta contrato incompatível; isso não impede o core de tratar perguntas de tipo indisponível como inválidas. Retire formulários dependentes de uso antes da mudança e **não os salve se houver alerta de tipo desconhecido**.

## Fontes

- Pacotes fornecidos: `glpi-11.0.8(2).tgz`, `glpi-11.0.13.tgz` e `stusuariosgrupo-glpi11-v1.2.0.zip`.
- https://github.com/glpi-project/glpi/releases/tag/11.0.13
- https://glpi-developer-documentation.readthedocs.io/en/master/plugins/requirements.html
- https://github.com/glpi-project/glpi/tree/11.0.0/src/Glpi/Form

A faixa de versão não equivale a aprovação de todas as distribuições. Consulte TESTING-1.3.0.md.
