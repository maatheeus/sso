# Estrutura de Diretórios

- `app/`
  - `Data/Dto/` - Data Transfer Objects (ex: UserDTO)
  - `Http/Controllers/` - Controllers HTTP
  - `Http/Requests/` - Requests de validação
  - `Models/` - Models Eloquent
  - `Repositories/` - Repositórios de acesso a dados
  - `Services/` - Serviços de domínio
- `resources/views/` - Blades das telas
- `routes/` - Rotas web e console
- `database/` - Migrations, seeders e factories
- `public/` - Arquivos públicos (index.php, assets)
- `docs/` - Documentação detalhada

# Convenções

- Métodos, variáveis e nomes de arquivos em inglês
- Labels e mensagens em português
- Requests separados por operação (ex: UserStoreRequest, UserUpdateRequest)
- Lógica de negócio centralizada em repositórios e serviços
- Uso de DTOs para transferência de dados
- Sem comentários no código, apenas código limpo e expressivo

