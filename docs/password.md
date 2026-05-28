# Geração de Senha

O sistema utiliza um algoritmo de geração de senha compatível com sistemas legados. A senha é gerada utilizando o seguinte padrão:

```
md5(login . SALT . senha)
```

- **login**: Nome de usuário informado no cadastro
- **SALT**: Valor definido na variável de ambiente `LEGACY_PASSWORD_SALT` no `.env`
- **senha**: Senha informada pelo usuário

Exemplo de geração:

```php
$senhaCriptografada = md5($login . env('LEGACY_PASSWORD_SALT') . $senha);
```

> **Importante:**
> - O campo `senha` na tabela `usuarios` deve ser do tipo `VARCHAR(255)` para suportar diferentes algoritmos.
> - O sistema aceita apenas este padrão para autenticação.

## Geração automática

No cadastro de usuário, é possível gerar uma senha aleatória e copiar para a área de transferência.

## Alteração do SALT

O valor do SALT pode ser alterado no arquivo `.env` na variável `LEGACY_PASSWORD_SALT`. Todos os sistemas integrados devem utilizar o mesmo valor para garantir compatibilidade.

