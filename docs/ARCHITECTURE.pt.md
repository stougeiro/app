[English](ARCHITECTURE.md) | [Português](ARCHITECTURE.pt.md)

# Arquitetura do App

Este documento descreve as fronteiras da aplicação, a direção das dependências
e onde cada tipo de código deve ficar.

Ele é voltado a aplicações pequenas e médias em PHP 8.3 rodando em hospedagem
compartilhada com Apache/FPM ou mod_php. Não é um desenho para runtimes
long-running como Swoole e não define como módulos instaláveis de terceiros são
autorais ou empacotados.

## Direção das dependências

```text
public
    ↓
bootstrap / config
    ↓
provider
    ↓
application/module → application/core
    ↓
stougeiro/base → stougeiro/base-contract
```

As regras são:

- `public` contém apenas o entrypoint e assets públicos;
- `application/core` contém fundações e comportamento transversal da aplicação;
- `application/module` contém módulos locais da aplicação;
- `application/core` não pode depender de `application/module`;
- `application/module` pode depender de `application/core`;
- `provider` liga serviços externos e pode usar `application/core`;
- contratos reutilizáveis pertencem a `stougeiro/base-contract`, não a este app;
- o runtime FPM pertence a `stougeiro/base`, não a este app.

## Layout da aplicação

```text
application/
├── module/       módulos locais da aplicação
├── bootstrap/    bootstrap do runtime
├── config/       configuração da aplicação
├── core/         fundações (HTTP, segurança, logging, erros)
├── database/     código voltado a banco ou fixtures
├── provider/     service providers
└── storage/      cache, logs, sessões, uploads e temporários

tests/            testes Pest
vendor/           dependências Composer

public/
├── assets/       CSS e outros assets públicos
├── .htaccess
└── index.php
```

Nada dentro de `application/` deve ser exposto pelo servidor web.

## Onde o código deve ficar

| Código | Local |
|---|---|
| Contrato ou base abstrata reutilizável por qualquer runtime | `stougeiro/base-contract` |
| Implementação do runtime FPM | `stougeiro/base` |
| Fundação ou comportamento transversal do app | `application/core` |
| Serviço ou middleware de segurança | `application/core/Security` |
| Construção de serviços e bindings do container | `application/provider` |
| Feature local da aplicação | `application/module/<Module>` |
| Política global de middleware | `application/config/middlewares.php` |
| Middleware de módulo/controller | `application/module/<Module>/Config/middlewares.php` |
| Rotas do módulo | `application/module/<Module>/Config/routes.php` |
| Controller do módulo | `application/module/<Module>/Controller` |
| View do módulo | `application/module/<Module>/View` |
| CSS/assets públicos | `public/assets` |
| Configuração da aplicação | `application/config` |
| Testes | `tests` |

Prefira o menor local que corresponda à responsabilidade. Não coloque regras de
negócio em providers e não coloque serviços de runtime em `public`.

## Módulos locais da aplicação

Um módulo local pertence a esta aplicação e pode usar `App\Core`.

```text
application/module/HelloWorld/
├── Config/
│   ├── middlewares.php
│   └── routes.php
├── Controller/
│   └── HelloWorldController.php
├── HelloWorldModuleProvider.php
├── Middleware/
└── View/
```

O provider estende:

```php
App\Core\Module\ModuleProviderAbstract
```

O controller estende:

```php
App\Core\Http\ControllerAbstract
```

O provider do módulo é o único entrypoint. Ele declara a superfície do módulo:

```php
final class HelloWorldModuleProvider extends ModuleProviderAbstract
{
    public function configure(): void
    {
        $this->middlewares(__DIR__ . '/Config/middlewares.php');
        $this->routes(__DIR__ . '/Config/routes.php');
        $this->views('hello', __DIR__ . '/View');
    }
}
```

Um módulo local é listado em `application/config/app.php`:

```php
'modules' => [
    HelloWorldModuleProvider::class,
],
```

Módulos locais não são descobertos automaticamente.

## Módulos instalados

Um módulo instalado é um pacote Composer separado. O app o consome, mas não
define como ele é autorado ou empacotado.

O app só precisa saber:

1. instalar via Composer;
2. registrar o provider do módulo em `application/config/app.php`.

```php
'modules' => [
    Vendor\Module\ModuleProvider::class,
],
```

Um módulo instalado deve depender apenas de `stougeiro/base-contract` e não pode
depender de `App\Core`, `stougeiro/base` ou desta aplicação.

Autoria, publicação, versionamento e scaffolding de módulos instaláveis
pertencem ao pacote do módulo ou a um futuro skeleton de módulos, não a este app.

## Providers

Providers servem para wiring e ciclo de vida, não para regras de negócio.

Use um provider quando a aplicação precisar:

- ligar uma interface a uma implementação;
- construir um serviço de fornecedor a partir de configuração;
- registrar um singleton usado pelo app;
- inicializar ou encerrar um serviço.

Não use provider para rotas, controllers, views ou regras de domínio.

Providers estendem `STDW\Contract\Container\ServiceProviderAbstract` e são
listados explicitamente em `application/config/app.php`.

## Controllers e HTTP

Controllers locais estendem `App\Core\Http\ControllerAbstract`. Módulos
instalados devem estender `Sourcerer\Contract\Http\ControllerAbstract` através
do próprio pacote.

Controllers têm escopo de requisição. Não compartilhe instâncias de controller
entre requisições.

Controllers declaram os verbos que atendem com valores de
`HttpMethodInterface`:

```php
/** @var list<HttpMethodInterface> */
protected array $allowed = [HttpMethod::Get];
```

`OPTIONS` é sempre respondido pela base do controller com `204 No Content` e um
header `Allow`.

Views usam o alias registrado pelo provider do módulo. Estilos públicos são
ligados a partir de `public/assets`.

## Middleware

### Middleware global

Middleware global roda em toda requisição e é listado em:

```text
application/config/middlewares.php
```

Use para política ampla da aplicação:

- security headers;
- request IDs;
- rate limiting global;
- autenticação/seleção de tenant global.

### Middleware de módulo/controller

Middleware de módulo é declarado em:

```text
application/module/<Module>/Config/middlewares.php
```

É carregado pelo provider do módulo e se aplica ao wildcard do módulo (`*`) ou
a controllers específicos.

Use para comportamento pertencente a um único módulo.

## Erros

O comportamento de erro é dividido intencionalmente:

- `application/core/Error/ViewErrorRenderer.php`: política de renderização;
- `application/module/Error/ErrorModuleProvider.php`: registro do alias de view;
- `application/module/Error/View`: páginas de erro de desenvolvimento e produção;
- `application/config/error.php`: renderer, mensagens e configuração de snippet.

Páginas de desenvolvimento podem mostrar detalhes de diagnóstico. Páginas de
produção expõem apenas o status e uma mensagem segura.

`Fallback` pertence ao runtime e é intencionalmente independente. Ele usa
HTML/CSS inline e não é controlado pelo middleware da aplicação.

## Logging

O logging da aplicação é classificado por status:

- `application/storage/log/error-YYYYMMDD.log`: 5xx;
- `application/storage/log/security-YYYYMMDD.log`: 4xx;
- `application/storage/log/php-error-YYYYMMDD.log`: falhas de PHP e fallback.

`ClassifiedLog` é dono da classificação. `PhpErrorLog` configura o log de erros
do PHP em melhor esforço.

Retenção de logs é responsabilidade operacional. A aplicação não apaga nem
rotaciona logs antigos.

## Segurança

Primitivas de segurança vivem em `application/core/Security`:

- `Csrf`: geração e validação de token baseada em sessão;
- `RateLimit`: limitação de requisições baseada em cache;
- `Middleware/CsrfMiddleware`;
- `Middleware/RateLimitMiddleware`;
- `Middleware/SecurityHeadersMiddleware`.

CSRF e rate limiting são opt-in por módulo/controller através do mapa de
middleware do módulo. Security headers são opt-in globalmente em
`application/config/middlewares.php`. Os padrões de CSRF e rate limit ficam em
`application/config/security.php`.

`App\Core\Security\Middleware\SecurityHeadersMiddleware` é opcional e é listado
em `application/config/middlewares.php` quando habilitado.

Ele aplica:

- `X-Frame-Options`;
- `X-Content-Type-Options`;
- `Referrer-Policy`;
- `Permissions-Policy`;
- `Content-Security-Policy`.

A CSP usa `style-src 'self'`. Estilos inline são proibidos em respostas da
aplicação. Páginas de erro e a página HelloWorld carregam CSS de
`public/assets`.

O middleware é anexado antes e depois do restante da cadeia para que os headers
estejam presentes mesmo quando uma resposta interna é substituída. Erros que
ocorrem antes do pipeline ou no `Fallback` ficam fora dessa proteção.

HSTS não é definido pela aplicação. Ele pertence à borda HTTPS ou à configuração
da hospedagem.

## Testes

Os testes vivem em `tests` e usam Pest.

Na raiz do repositório:

```bash
composer validate --strict
composer stan
composer test
composer test:cover
composer test:perf
```

Os testes devem verificar comportamento observável:

- status, headers e body HTTP;
- renderização de módulo;
- páginas de erro;
- classificação de logs;
- security headers;
- CSRF e rate limiting;
- entrypoint e comportamento de manutenção;
- fallback quando aplicável.

Não teste detalhes privados de implementação nem ordem interna de chamadas,
exceto quando essa ordem for o comportamento protegido.

## Hospedagem compartilhada e Docker

Docker é ambiente de desenvolvimento. Não é requisito de produção.

Para produção:

```bash
composer install --no-dev --optimize-autoloader
```

Depois envie:

```text
application/   → diretório da aplicação fora da raiz web
public/        → raiz web
vendor/        → dependências Composer fora da raiz web
```

`vendor/` é gerado fora do servidor e copiado junto com a aplicação. O servidor
compartilhado não precisa de Composer em runtime.

## Anti-patterns

- Colocar serviços de fornecedor em `public`.
- Colocar regra de negócio em providers.
- Fazer `application/core` depender de `application/module`.
- Fazer um módulo instalável depender de `App\Core`.
- Adicionar descoberta implícita de módulos.
- Adicionar `<style>` inline ou scripts inline sob `style-src 'self'`.
- Logar a mesma preocupação em dois canais diferentes.
- Tratar Docker como runtime de produção.
- Adicionar abstrações antes de existir uma segunda implementação real.
- Esconder erros ou suprimir logs sem motivo operacional.

## Limites atuais

- O runtime é orientado a FPM; runtimes long-running não são suportados.
- Empacotamento de módulos instaláveis não está implementado neste repositório.
- Retenção de logs é externa à aplicação.
- Security headers são opt-in via `config/middlewares.php`.
- Erros de boot e `Fallback` ficam fora do middleware da aplicação.
