# GT-FRAMEWORK-003-REAUDIT: auditoria independente da camada MVC

## Decisão final

**REPROVADO — CORREÇÕES OBRIGATÓRIAS**

SHA auditado: `1644e4a5f38570471c378924ff0cb1f8c99f8cc2` (commit documental `a6b44737c1c35b40795103c7370101e9b83d4037`).

Há um bloqueante, B1: a página 404 configurada substitui **toda** resposta 404 da aplicação. As demais áreas auditadas não apresentaram defeito bloqueante.

## B1 — `NotFoundViewMiddleware` sobrescreve qualquer resposta 404

**Arquivo:** `src/Middleware/NotFoundViewMiddleware.php`, linhas 63 a 68; registrado em `src/Provider/MvcServiceProvider.php` quando `notFoundView` é configurado.

**Causa:** o middleware decide só pelo status (`getStatusCode() !== 404`). O comentário da própria classe promete substituir apenas o 404 em texto simples do roteador ("Replaces the HTTP router's plain 404 response").

**Reprodução mínima** (aplicação com `notFoundView: 'nf'` e um controller):

```php
final class Api {
    public function __construct(private ControllerResponder $r) {}
    public function json($request, $parameters) {
        return $this->r->json(['error' => 'invoice_not_found', 'id' => 7], 404,
            ['Cache-Control' => 'no-store', 'X-Request-Id' => 'abc']);
    }
}
// GET /json
```

| | Obtido | Esperado |
|---|---|---|
| `GET /json` | `text/html`, página genérica `nf`; `Cache-Control` e `X-Request-Id` perdidos | JSON e cabeçalhos do controller |
| `GET` de controller com `view('product-gone', …, 404)` | página genérica `nf` | a view escolhida pelo controller |
| `GET` de controller com `empty(404)` | HTML com corpo | resposta vazia |
| `HEAD /nope` | `kernel()->handle()` devolve corpo HTML, desfazendo a remoção feita pelo roteador | corpo vazio |

**Visível na demonstração do repositório:** em `GET /products/999`, `ProductController::show()` renderiza o 404 com `active => 'products'`. O middleware descarta essa resposta e o menu passa a destacar "Home". Reproduzido no `php -S` e no Apache.

**Impacto:** qualquer aplicação que ative a página 404 perde o corpo, o tipo de conteúdo e os cabeçalhos de todos os 404 próprios, inclusive os de API. A falha é silenciosa: o status continua 404.

**Correção mínima sugerida** (só no MVC): substituir apenas a resposta que o roteador do HTTP 0.1.0 produz.

```php
$response = $handler->handle($request);
if ($response->getStatusCode() !== 404
    || $response->getHeaderLine('Content-Type') !== 'text/plain; charset=utf-8') {
    return $response;
}
$head = $request->getMethod() === 'HEAD';
$routerDefault = $head
    ? $response->getHeaderLine('Content-Length') === '9' && $response->getBody()->getSize() === 0
    : (string) $response->getBody() === 'Not Found';
if (!$routerDefault) {
    return $response;
}
// renderiza a view; em HEAD, devolve a resposta com corpo vazio
```

Testei essa variante nos seis casos acima, registrada no lugar do middleware original: JSON, view própria e resposta vazia preservados, `/nope` com a página configurada e `HEAD` sem corpo. A limitação é que um controller que devolva exatamente `text('Not Found', 404)` também recebe a página configurada. Se a correção adotar esse critério, documentar. Um sinal explícito de "rota não encontrada" exigiria mudar o HTTP, fora do escopo.

**Testes de regressão exigidos:** 404 em JSON com cabeçalhos; 404 com view própria; `empty(404)`; rota inexistente em `GET` e em `HEAD`; `/products/999` na demonstração mantendo o destaque em "Products".

## Achados não bloqueantes

**N1 — Renderização suspensa e abandonada em Fiber trava o renderer.** Se um template chama `Fiber::suspend()` e o Fiber nunca é retomado, `RenderCoordinator` mantém uma referência forte a ele. O Fiber não é destruído, todo `render()` seguinte lança `ConcurrentRenderingException` e dois buffers ficam abertos, engolindo a saída posterior. Se for retomado, o que outro contexto escreveu no intervalo entra no resultado. O contrato já proíbe suspender durante a renderização, por isso não bloqueia. Recomendo documentar essa consequência em `docs/SECURITY.md`. Cancelar com `Fiber::throw()` limpa corretamente.

**N2 — Perda silenciosa de conteúdo quando o template manipula buffers.** `ob_clean()`, ou `ob_end_clean()` seguido de `ob_start()`, mantêm o nível da pilha e o resultado sai truncado, sem exceção. Um buffer não removível aberto pelo template permanece na pilha do chamador (limite do PHP). O uso é proibido pelo contrato; a frase do README sobre evitar saída parcial deveria dizer "quando o nível da pilha muda".

**N3 — Tipo da exceção depende da profundidade.** View ou layout ausente no topo lança `ViewNotFoundException`. Partial ausente, componente desconhecido ou nome inválido dentro de um template chegam como `RenderingException`, com a exceção específica em `getPrevious()`. `UnknownComponentException` só chega assim. Documentar em `docs/VIEWS.md`.

**N4 — Componentes enxergam os dados do chamador.** O componente recebe o mesmo `RenderContext` do template, e `$context->data()` devolve tudo. Partials não herdam dados; componentes, na prática, sim. Documentar em `docs/COMPONENTS.md`.

**N5 — `javascriptData()` não serve para atributo HTML.** Dentro de `data-x="<?= … ?>"`, o valor `" autofocus onfocus=alert(1) x="` produz `<div data-x="" autofocus onfocus=alert(1) x="">`. O contrato fala em posição de valor JavaScript, portanto é uso indevido, mas vale dizer com todas as letras: só dentro de `<script>`; em atributo, passar o JSON por `attribute()`. Uma chave `__proto__` também altera o protótipo quando o JSON é usado como literal de objeto.

**N6 — Detalhes menores.** `notFoundView` inexistente não é detectada no boot e transforma todo 404 em 500. A demonstração não define `display_errors=0`: com a diretiva ligada, um aviso de template entra no HTML com o caminho do arquivo. A comparação `layout === view` é textual, e `render('A', [], 'a')` no Windows renderiza o mesmo arquivo duas vezes.

## Resultado por área

| Área | Resultado |
|---|---|
| Resolução de views | Aprovada no Windows. Saída idêntica do PHP 8.1 ao 8.5 |
| Renderização e contexto | Sem vazamento entre renderizações; N3 e N4 |
| Output buffering | Buffers do chamador preservados nos casos detectáveis; N2 |
| Fibers e reentrância | Concorrência rejeitada; N1 |
| Layouts, sections e partials | Conforme o contrato |
| Componentes | Ciclos e desconhecidos rejeitados; N4 |
| Escaping | Sem violação; N5 |
| Controllers e HTTP | **B1** na página 404; demais respostas conforme |
| Provider e ciclo de vida | Conforme |
| Quick Start | Executado como consumidor independente |
| SAPI e Apache | Rotas, escaping e 500 sem detalhe interno conformes, exceto B1 |

## Sondas independentes

Todas fora do repositório, em diretório temporário.

- **Caminhos:** 36 nomes adversariais contra duas raízes, com junctions para fora da raiz, para um diretório de prefixo semelhante (`root-evil`), para dentro da raiz e a própria raiz como junction. Fugas bloqueadas com `UnsafeViewPathException`; separadores, NUL, quebras de linha, wrappers, extensões e nomes codificados rejeitados; `CON`, `NUL` e `COM1` não resolvem. Wrappers como raiz são recusados.
- **URLs:** 600 mil entradas aleatórias, 166.289 distintas aceitas por `urlAttribute()`, conferidas contra o parser WHATWG do Node com bases `http` e `https` (332.578 verificações): nenhum esquema fora de HTTP(S), nenhum caminho relativo saindo do host e nenhuma credencial.
- **Buffers:** 14 templates hostis com dois buffers do chamador abertos. Em todos, menos no buffer não removível, a pilha voltou ao nível original e a renderização seguinte funcionou.
- **Fibers:** suspensa, retomada, cancelada, abandonada e 200 Fibers consecutivas, metade com exceção.
- **Contexto:** contexto retido após o render é recusado; dados e sections não passam para o render seguinte; chaves `context` e `content` não substituem o helper; ciclos de partial (inclusive por diferença de maiúsculas) e limite de profundidade funcionam.
- **Core/HTTP:** 3.000 requisições alternando sucesso e erro, com registro de providers em ordem invertida: sem crescimento de memória, pilha de buffers estável, dependências scoped recriadas a cada requisição, exceção de template vira 500 genérico sem conteúdo parcial. Após `shutdown()`, o kernel é recusado.

## Resultados SAPI e Apache

`php -S` no PHP 8.1.25 e 8.5.13 e Apache 2.4.58 isolado (PHP 8.5.13, porta local, configuração temporária): as seis rotas respondem 200, `/demo/error` responde 500 sem a mensagem da exceção, o CSS é servido como `text/css`, a entrada maliciosa em `/contact` sai escapada e `HEAD` não tem corpo. O Apache no Windows recusa com 403 o caminho contendo `<script>` antes de chegar ao PHP. A configuração global do XAMPP não foi alterada e os processos foram encerrados.

## Compatibilidade e qualidade

| Verificação | Resultado |
|---|---|
| `composer check` (PHP 8.5.13) | aprovado: 61 arquivos no lint, PHPStan sem erros, demonstração aprovada |
| PHPUnit local 8.1 a 8.5 | 43 testes, 69 asserções, 1 ignorado (symlink) em cada versão |
| `composer validate --strict`, `composer audit --locked` | válidos, sem avisos de segurança |
| Code Audit | 84 arquivos, 0 achados |
| Metadados Git | 0 achados |
| CI `50165790962` (`a6b4473`) e `50164517115` (`1644e4a`) | 12 de 12 jobs com sucesso em cada |
| Dependências | Core e HTTP `v0.1.0` do Packagist; sem repositórios locais |
| Publicação | nenhuma tag, nenhum release, Packagist responde 404 |

O consumidor independente instalou o candidato pelo repositório VCS do GitHub, com Core e HTTP públicos, e executou o bloco extraído do README no PHP 8.1.25 e 8.5.13.

## Limitações desta auditoria

- Caminhos Unix não foram sondados localmente: não há WSL nem Docker nesta máquina. A cobertura é a dos jobs Ubuntu da CI, que passaram; não li os logs deles.
- Symlinks do Windows não puderam ser criados sem privilégio; junctions foram usadas.
- Sem teste de PHP-FPM, carga ou UNC.

## Próximo passo

Capivara corrige B1 com os testes de regressão acima. Os itens N1 a N5 pedem só documentação e podem entrar no mesmo ciclo. Depois, uma reauditoria curta do novo SHA antes da missão GT-FRAMEWORK-003-RELEASE.
