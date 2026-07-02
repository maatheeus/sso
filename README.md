<p align="center"><img src="public/images/centraliza-logo.png" width="250" alt="Centraliza Logo"></p>

# Centraliza - Inforgeneses

O Centraliza **não é** um sistema de autenticação para os demais sistemas da Inforgeneses — o login existente é apenas o acesso interno ao próprio painel administrativo. Seu propósito é centralizar dados e regras globais (usuários, clientes, permissões, informativos, FAQs) que os demais sistemas da empresa devem consumir/respeitar.

Desenvolvido em Laravel 13+ e PHP 8+, seguindo boas práticas de SOLID, Clean Code e arquitetura moderna. Utiliza TailwindCSS para o frontend.

## Principais Tecnologias

- **PHP 8.4+**
- **Laravel 13+**
- **MySQL** (banco principal)
- **Redis** (cache e sessões)
- **TailwindCSS** (estilização)
- **Pint** (padronização de código)
- **Docker** (ambiente de desenvolvimento)

## Como subir o projeto

Todo o ambiente roda em containers Docker. Use os comandos do `Makefile` — eles já encapsulam o `docker compose exec/up/build` correto, então **não é necessário chamar o Docker diretamente**. Rode `make help` para ver todos os comandos disponíveis.

1. **Pré-requisitos:**
   - Docker e Docker Compose
   - Make

2. **Clone o repositório:**

```bash
git clone <repo-url>
cd sso
```

3. **Configuração do ambiente:**

- Copie o arquivo `.env.example` para `.env` e ajuste as variáveis se necessário.
- O arquivo `.env.example` já está pronto para uso local com Docker.
- **Importante:** altere `LEGACY_PASSWORD_SALT` para um valor válido — o valor de exemplo não deve ser usado.

```bash
cp .env.example .env
```

4. **Suba os containers:**

```bash
make up
```

5. **Instale as dependências:**

```bash
make composer CMD="install"
```

6. **Gere a chave da aplicação:**

```bash
make artisan CMD="key:generate"
```

7. **Execute as migrations:**

```bash
make artisan CMD="migrate"
```

8. **Importe o dump do banco:**

Não há um alvo no `Makefile` para essa etapa pontual, então é o único passo que ainda usa o Docker diretamente:

```bash
docker exec -i sso_db mysql -u<user> -p<password> sso < inforgeneses44_dump.sql
```

9. **Acesse o sistema:**

- O sistema estará disponível em [http://localhost:8000](http://localhost:8000)

## Estrutura de Documentação

- [docs/pint.md](docs/pint.md): Uso e configuração do Pint
- [docs/pre-commit.md](docs/pre-commit.md): Como funciona o pré-commit
- [docs/cache.md](docs/cache.md): Estratégias de cache
- [docs/groups.md](docs/groups.md): Gerenciamento de grupos

## Scripts Úteis

- `make up` - Sobe os containers
- `make down` - Para os containers
- `make pint` - Executa o Pint
- `make test` - Executa os testes

