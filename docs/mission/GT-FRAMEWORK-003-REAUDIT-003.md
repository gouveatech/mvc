# GT-FRAMEWORK-003-REAUDIT-003: revalidação final do MVC

## Decisão final

**APROVADO PARA RELEASE v0.1.0**

"gouveatech/mvc aprovado para release estável v0.1.0."

SHA auditado: `d525baa2c60eb856fbd7e8650863b3d10c88ad3e` (commit documental `bbfdb57c57d13828e1278a3e11871cc223bff9c5`). Nenhum bloqueio e nenhuma regressão.

## Escopo inspecionado

Frente ao candidato aprovado `8978212`:

| Arquivo | Mudança |
|---|---|
| `src/Middleware/NotFoundViewMiddleware.php` | único arquivo alterado em `src/`: só classifica corpo `GET` que permita `seek` e tenha 9 bytes |
| `README.md`, `docs/SECURITY.md` | limites R2 e R3 |
| `tests/Integration/MvcServiceProviderTest.php` | 4 casos novos |
| `docs/mission/` | relatórios |

`composer.json`, `composer.lock`, workflow, exemplo, scripts e contratos públicos não mudaram. `src/` é a mesma árvore em `d525baa` e `bbfdb57`: `e48391b29df6398c50327c5d813a6f8ed4275e83`. Core e HTTP continuam os `v0.1.0` do Packagist.

## R1: resolvido

Sonda própria, fora do repositório, com um stream espião que registra cada chamada, sobre o `src/` anterior e o novo.

| Corpo de um 404 `text/plain; charset=utf-8` | `8978212` | `d525baa` |
|---|---|---|
| Sem `seek`, `Not Found`, `GET` ou `POST` | consumido e substituído | intocado |
| Sem `seek`, `Not found`, texto longo, tamanho desconhecido ou já lido em parte | consumido | intocado, mesma posição |
| Com `seek`, tamanho diferente de 9 ou desconhecido | cursor movido ao fim | intocado, mesma posição |
| Com `seek`, 9 bytes, diferente de `Not Found` | cursor movido ao fim | cursor movido ao fim (O1) |
| Padrão do roteador | substituído | substituído |

Na matriz de 40 verificações de 404 da reauditoria anterior, o único resultado que mudou foi o do stream sem `seek`, agora preservado. Os 4 testes novos falham sobre o `src/` anterior e passam sobre o novo.

Emissão real com `php -S`: um `GET` com corpo de pipe contendo `Not Found` e outro com `Not found` chegaram íntegros, com status, `Content-Type`, `Content-Length` e cabeçalho próprio.

## B1: sem regressão

- Rota inexistente em `GET` e `POST` recebe a página configurada; `HEAD` leva os mesmos cabeçalhos, sem corpo.
- 404 de controller em JSON, view, vazio e texto permanece intacto.
- Sem `notFoundView`, e com status 200, 405, 410, 500 ou `OPTIONS`, nada muda.
- A demonstração SAPI passou, inclusive `/products/999` com "Products" destacado.

## R2 e R3: documentados e aceitáveis para v0.1.0

**R2.** Um 404 de controller em `HEAD` com o mesmo tipo de conteúdo, corpo vazio e `Content-Length: 9` é tratado como rota inexistente. Reproduzido na emissão real: o `GET` preserva a resposta e o `HEAD` devolve os cabeçalhos da página configurada.

**R3.** Um 404 com assinatura idêntica à do roteador é substituído, com perda dos cabeçalhos extras; cabeçalhos acrescentados ao 404 do roteador por middleware posterior também podem se perder.

`README.md` e `docs/SECURITY.md` descrevem os dois casos corretamente. Não são bloqueios: o HTTP 0.1.0 não sinaliza "rota inexistente", a ambiguidade só existe com `notFoundView` ativa e o status 404 é mantido.

## Observação não bloqueante

**O1.** Um corpo com `seek` de exatamente 9 bytes é lido para comparação e fica com o cursor no fim. Isso já ocorria antes. A frase do `GT-FRAMEWORK-003-FIX-002.md` sobre preservar a posição vale para os tamanhos diferentes de 9. Não há efeito na resposta enviada, porque o emissor do HTTP rebobina corpos com `seek`; só um código que leia o corpo com `getContents()` sem rebobinar veria vazio.

## Qualidade e integração

| Verificação | Resultado |
|---|---|
| `composer check` (PHP 8.5.13) | aprovado: 63 arquivos no lint, PHPStan sem erros, demonstração SAPI aprovada |
| PHPUnit local 8.1 a 8.5 | 55 testes, 133 asserções, 1 ignorado (symlink) em cada versão |
| `composer validate --strict`, `composer audit --locked` | válidos, sem avisos |
| Code Audit | 90 arquivos, 0 achados |
| Autoria e metadados Git | 0 achados |
| CI `50184544063` e `50185104095` | 12 de 12 jobs aprovados em cada |
| Quick Start independente | `d525baa` instalado do GitHub com Core e HTTP `v0.1.0`, no PHP 8.1.25 e 8.5.13 |
| Publicação | nenhuma tag, nenhum release, Packagist responde 404 |

## Não repetido

Apache, caminhos, URLs, buffers e Fibers não foram refeitos: o código correspondente não mudou desde as auditorias anteriores. Sem sonda local em Linux (a CI Ubuntu cobre), PHP-FPM ou carga.

## Para a publicação

O `CHANGELOG.md` ainda traz `Unreleased` e o README diz que a versão não foi publicada. Se forem atualizados antes da tag, o commit deve mudar só documentação, mantendo `src/` na árvore `e48391b29df6398c50327c5d813a6f8ed4275e83`.
