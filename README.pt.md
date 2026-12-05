[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# App

Uma pequena base de aplicação PHP 8.3 para hospedagem compartilhada.

A aplicação roda em Apache com PHP-FPM ou mod_php e segue o layout de
hospedagem compartilhada: o código da aplicação fica fora do diretório público,
enquanto [public](public) contém apenas o front controller, `.htaccess` e assets
públicos.

É construída sobre `stougeiro/base`, `stougeiro/base-contract`,
`stougeiro/router`, `stougeiro/http`, `stougeiro/view`, `stougeiro/cache`,
`stougeiro/session`, `stougeiro/event` e `stougeiro/pdo-database`.

O objetivo é uma aplicação explícita e inspecionável, sem descoberta oculta de
módulos, sem etapa de build obrigatória em runtime e com comportamento
previsível em servidores compartilhados comuns.

## Referência

- [Arquitetura](docs/ARCHITECTURE.pt.md): fronteiras, direção de dependências e
  onde cada tipo de código deve ficar.
- [AGENTS](AGENTS.md): regras operacionais para agentes e contribuidores.

## Recursos

- **Layout shared hosting**: aplicação em `application/`, raiz web em `public/`.
- **Wiring explícito**: providers e módulos são registrados em
  [application/config/app.php](application/config/app.php).
- **Módulo de exemplo**: controller, view e middlewares HelloWorld.
- **Tratamento de erros**: páginas de erro separadas para desenvolvimento e
  produção.
- **Separação de logs**: erros da aplicação, eventos de segurança e erros de PHP
  são gravados em arquivos diferentes.
- **Logs diários**: logs da aplicação usam sufixo `YYYYMMDD`.
- **Serviços**: cache, view, sessão, eventos, roteamento, banco e logging são
  registrados explicitamente.
- **Primitivas de segurança**: CSRF, rate limit e security headers opcionais em
  `application/core/Security`.
- **Desenvolvimento Docker**: PHP 8.3 + Apache com o diretório vendor dentro da
  imagem.
- **Ferramentas de qualidade**: PHPStan nível 9 e suíte Pest.

## Requisitos

- PHP 8.3 ou superior.
- `ext-json`.
- `ext-pdo_sqlite` para a configuração de banco padrão.
- Apache com `mod_rewrite` para o front controller.
- Diretório [application/storage](application/storage) gravável.

## Instalação

```bash
git clone https://github.com/stougeiro/app.git
cd app

composer install
cp application/env-example.json application/env.json
```

Para dependências de produção, gere o vendor externamente:

```bash
composer install --no-dev --optimize-autoloader
```

## Layout

```text
.
├── application/
│   ├── bootstrap/    bootstrap do runtime
│   ├── config/       configuração da aplicação
│   ├── core/         fundações da aplicação
│   ├── database/     código voltado a banco
│   ├── module/       módulos da aplicação
│   ├── provider/     service providers
│   └── storage/      cache, logs, sessões, uploads e temporários
├── docs/             referência de arquitetura
├── public/           front controller e assets públicos
├── tests/            testes Pest
└── vendor/           dependências Composer
```

Nada em `application/` deve ser exposto pelo servidor web.

## Configuração

O arquivo de ambiente fica em `application/env.json` e não é versionado. Use
[application/env-example.json](application/env-example.json) como ponto de
partida.

A configuração da aplicação fica em `application/config/*.php`. Providers e
módulos são listados explicitamente em `application/config/app.php`.

## Desenvolvimento

Docker é ambiente de desenvolvimento, não requisito de produção.

```bash
composer install
docker compose up -d --build
curl -i http://localhost/
curl -i http://localhost/missing
```

O container de desenvolvimento usa PHP 8.3 + Apache, serve `public/` como
document root e mantém `vendor/` dentro da imagem.

## Produção

Gere as dependências fora do servidor:

```bash
composer install --no-dev --optimize-autoloader
```

Depois envie:

```text
application/   → diretório da aplicação fora da raiz web
public/        → raiz web
vendor/        → dependências Composer fora da raiz web
```

O servidor compartilhado não precisa de Composer em runtime. Mantenha
`application/env.json`, `application/storage/` e segredos fora do versionamento.

## Testes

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
- CSRF e rate limit;
- entrypoint e manutenção;
- fallback quando aplicável.

Não teste detalhes privados de implementação nem ordem interna de chamadas,
exceto quando essa ordem for o comportamento protegido.

## Licença

MIT.
