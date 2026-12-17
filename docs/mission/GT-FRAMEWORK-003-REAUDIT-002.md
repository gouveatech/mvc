# GT-FRAMEWORK-003-REAUDIT-002: revalidação da correção MVC

## Decisão final

**APROVADO PARA RELEASE**

SHA auditado: `8978212bd83e3c0b2b4f7762837eae6f34b436f1` (commit documental `b94b23166f15306e0a4afa289cd543dec74ffa29`). B1 está resolvido e não encontrei regressão. Restam três ressalvas não bloqueantes. Recomendo a missão `GT-FRAMEWORK-003-RELEASE`.

## Escopo da mudança

De `1644e4a` para `8978212`, a produção mudou só em `src/Middleware/NotFoundViewMiddleware.php` e em uma linha de `src/Provider/MvcServiceProvider.php`. `src/View`, `src/Controller`, `src/Exception`, `composer.json`, `composer.lock` e o workflow não mudaram. `src/` é a mesma árvore em `8978212` e `b94b231`: `cbe02b1256bc78588c4a7dbbac3aaa5b8ed82184`.

## B1: diferencial antes e depois

Sonda própria, fora do repositório, carregando o `src/` de cada SHA. Cada caso compara a resposta com `notFoundView` ativa contra a mesma aplicação sem ela: status, todos os cabeçalhos e corpo, dentro do kernel.

| Caso | `1644e4a` | `8978212` |
|---|---|---|
| A. JSON 404 com `Cache-Control` e `X-Request-Id` | substituído | preservado |
| B. View 404 do controller | substituída | preservada |
| C. `empty(404)` | substituído | preservado |
| D. Texto 404 próprio | substituído | preservado |
| E. Rota inexistente, `GET` e `POST` | página configurada | página configurada |
| F. Rota inexistente, `HEAD` | cabeçalhos certos, **com** corpo | cabeçalhos certos, corpo vazio |
| G. `HEAD` 404 de controller (JSON, texto, view) | substituído | preservado |
| H. Sem `notFoundView` | resposta do roteador | resposta do roteador |
| I. 200, 410, 500, 405, `OPTIONS` | preservados | preservados |
| J. `/products/999` | menu em "Home" | menu em "Products" |

Os testes de integração do candidato, executados sobre o `src/` original, falham em 6 casos; sobre o corrigido, os 51 passam.

## Casos adversariais

| Caso em `8978212` | Resultado |
|---|---|
| `charset=UTF-8` em maiúsculas, `text/plain` sem charset, `Content-Type` duplicado | preservados |
| `Content-Length: 9` forjado em `GET` | preservado |
| Corpo vazio `text/plain` em `GET` e `HEAD` | preservado |
| Stream com `seek` já consumido | preservado |
| `Not found` (f minúsculo) em `GET` | preservado |
| Exatamente `Not Found`, com ou sem cabeçalhos extras | substituído, limite documentado |
| Stream sem `seek` em `GET` | corpo perdido (R1) |
| `Not found` em `HEAD` | substituído (R2) |
| `Content-Length: 9` forjado em `HEAD` | substituído, mesma causa de R2 |
| Middleware global, `GET` e `HEAD` | vê a resposta final; cabeçalhos mantidos |
| Middleware registrado depois do MVC | preservado no 404 do controller |
| View configurada lança exceção | 500 genérico, sem conteúdo parcial; `HEAD` sem corpo |
| Requisição após a falha e 600 requisições alternadas | sem estado residual; nível de buffer 0 |

## Ressalvas não bloqueantes

**R1 — Corpo sem `seek` é consumido pela comparação.** `src/Middleware/NotFoundViewMiddleware.php`, expressão `$routerDefault`. Para qualquer 404 com `Content-Type` exatamente `text/plain; charset=utf-8`, o middleware converte o corpo em string. Se o stream não permite `seek` (pipe, resposta repassada de outro servidor), a resposta volta com status e cabeçalhos corretos e corpo vazio.

```php
return $responses->stream($streamSemSeek, 404, 'text/plain',
    ['Content-Type' => 'text/plain; charset=utf-8']);
```

Esperado: corpo intacto. Obtido: corpo vazio. Não bloqueia porque exige `notFoundView` ativa, um 404 em texto com esse cabeçalho exato e um stream sem `seek`, e o candidato original já descartava essa resposta. Correção para a próxima versão, que testei contra toda a sonda (só este caso muda, para preservado):

```php
: $response->getBody()->isSeekable() && $response->getBody()->getSize() === 9
    && (string) $response->getBody() === 'Not Found';
```

**R2 — Em `HEAD`, texto de 9 bytes é confundido com o roteador.** O roteador remove o corpo antes de o middleware vê-lo, e sobra `Content-Length: 9`. Um controller que responda 404 com `text('Not found', 404, …)` é preservado em `GET`, mas em `HEAD` recebe os cabeçalhos da página configurada e perde os próprios. `docs/SECURITY.md` declara o critério de `HEAD` (corpo vazio e comprimento). O HTTP 0.1.0 não oferece um sinal melhor. Vale acrescentar à documentação que qualquer texto de 9 bytes se enquadra, não só `Not Found`.

**R3 — Assinatura idêntica.** Um controller que devolva exatamente `Not Found` recebe a página configurada e perde cabeçalhos extras. Documentado no README e em `docs/SECURITY.md`. Do mesmo modo, cabeçalhos que um middleware posterior acrescente ao 404 do roteador não passam para a página configurada, como já ocorria antes.

## Ressalvas N1 a N6 da auditoria anterior

| Item | Verificação |
|---|---|
| N1. Fiber suspenso | documentado em README, `ARCHITECTURE.md` e `SECURITY.md`, conforme o observado |
| N2. Limites dos buffers | a afirmação ampla foi retirada; `ob_clean()` e reabertura citados |
| N3. Exceções aninhadas | `VIEWS.md` descreve `getPrevious()`; conferido com partial ausente |
| N4. Contexto dos componentes | `COMPONENTS.md` afirma que não há isolamento |
| N5. `javascriptData()` | a forma recomendada `attribute(javascriptData())` gera um único atributo e recupera o valor original |
| N6. Detalhes menores | view ausente, caixa dos nomes e `display_errors` documentados |

`display_errors`: numa cópia temporária, com um aviso inserido em um partial e o servidor iniciado com `display_errors=1`, a demonstração não expôs nada. O controle, sem o `ini_set` do ponto de entrada, expôs. Avisos de inicialização do PHP, anteriores ao script, continuam dependendo da configuração do servidor.

## Core, HTTP e homologação real

`gouveatech/core` e `gouveatech/http` `v0.1.0` do Packagist. Registro, boot, rotas, `ControllerResponder`, middlewares e requisições consecutivas conforme a sonda acima.

`php -S` no PHP 8.1.25 e 8.5.13 deu resultados idênticos. Apache 2.4.58 isolado, em porta local com configuração temporária, confirmou rotas, variantes de 404, `HEAD` sem corpo com o mesmo comprimento do `GET`, 500 sem detalhe interno, CSS e escaping. As diferenças são do próprio Apache: 403 e 400 em caminhos hostis antes do PHP e a presença de `Content-Length` em respostas vazias. XAMPP global não foi alterado e os processos foram encerrados.

## Qualidade e compatibilidade

| Verificação | Resultado |
|---|---|
| `composer check` (PHP 8.5.13) | aprovado: 63 arquivos no lint, PHPStan sem erros, demonstração aprovada |
| PHPUnit local 8.1 a 8.5 | 51 testes, 110 asserções, 1 ignorado (symlink) em cada versão |
| `composer validate --strict`, `composer audit --locked` | válidos, sem avisos |
| Code Audit | 88 arquivos, 0 achados |
| Metadados Git | 0 achados |
| CI `50176068282` e `50176772065` | 12 de 12 jobs aprovados em cada |
| Quick Start independente | `8978212` instalado do GitHub, executado no 8.1.25 e 8.5.13 |
| Publicação | nenhuma tag, nenhum release, Packagist responde 404 |

## Limitações desta reauditoria

- Sondas de caminhos, URLs, buffers e Fibers não foram repetidas: o código correspondente não mudou.
- Sem sonda local em Linux (a CI Ubuntu cobre), PHP-FPM ou carga.

## Para a missão de release

O `CHANGELOG.md` ainda traz `Unreleased` e o README diz que a versão não foi publicada. Se forem atualizados antes da tag, o commit deve mudar só documentação, mantendo `src/` na árvore `cbe02b1256bc78588c4a7dbbac3aaa5b8ed82184`.
