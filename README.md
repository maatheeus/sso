<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# Centraliza - Inforgeneses

Este projeto é o Centraliza, sistema de autenticação centralizada (SSO) desenvolvido em Laravel 13+ e PHP 8+, seguindo boas práticas de SOLID, Clean Code e arquitetura moderna. Ele provê autenticação, gerenciamento de usuários, integração com outros sistemas, e utiliza TailwindCSS para o frontend.

## Principais Tecnologias

- **PHP 8.4+**
- **Laravel 13+**
- **MySQL** (banco principal)
- **Redis** (cache e sessões)
- **TailwindCSS** (estilização)
- **Pint** (padronização de código)
- **Docker** (ambiente de desenvolvimento)

## Como subir o projeto

1. **Pré-requisitos:**
   - Docker e Docker Compose
   - Make (opcional, mas recomendado)

2. **Clone o repositório:**

```bash
git clone <repo-url>
cd sso
```

3. **Configuração do ambiente:**

- Copie o arquivo `.env.example` para `.env` e ajuste as variáveis se necessário.
- O arquivo `.env.example` já está pronto para uso local com Docker.

```bash
cp .env.example .env
```

4. **Suba os containers:**

```bash
make up
```

Ou diretamente:

```bash
docker-compose up -d
```

5. **Instale as dependências:**

```bash
docker-compose exec app composer install
```

6. **Gere a chave da aplicação:**

```bash
docker-compose exec app php artisan key:generate
```

7. **Execute as migrations:**

```bash
docker-compose exec app php artisan migrate
```

8. **Importe o dump do banco:**

```bash
docker-compose exec db mysql -u<user> -p<password> sso < inforgeneses44_dump.sql
```

9. **Acesse o sistema:**

- O sistema estará disponível em [http://localhost:8000](http://localhost:8000)

## Funcionalidades

- Login centralizado por nome de usuário e senha (criptografia compatível com sistemas legados)
- CRUD de usuários com validação, geração automática de senha, confirmação e cópia
- Gerenciamento de grupos (GroupInforgeneses)
- Painéis responsivos e navegação moderna
- Cache otimizado para dados de grupos
- Sessões e cache em Redis
- Padronização automática de código com Pint
- Pré-commit hook para garantir qualidade do código

## Estrutura de Documentação

- [docs/password.md](docs/password.md): Detalhes sobre a geração de senha
- [docs/pint.md](docs/pint.md): Uso e configuração do Pint
- [docs/pre-commit.md](docs/pre-commit.md): Como funciona o pré-commit
- [docs/cache.md](docs/cache.md): Estratégias de cache
- [docs/groups.md](docs/groups.md): Gerenciamento de grupos

## Scripts Úteis

- `make up` - Sobe os containers
- `make down` - Para os containers
- `make pint` - Executa o Pint
- `make test` - Executa os testes

## Contato

Dúvidas ou sugestões: matheushenrique@inforgeneses.com.br
