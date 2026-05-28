# User CRUD

O CRUD de usuários permite criar, visualizar, editar e excluir usuários do sistema.

## Campos obrigatórios

- Nome
- Login
- Celular
- Acessar Sistemas (Sim/Não)
- Senha (com confirmação)
- Grupo

## Funcionalidades

- Geração automática de senha com opção de cópia
- Máscara para telefone
- Seleção de grupo (GroupInforgeneses)
- Validação de campos obrigatórios
- Mensagens de erro exibidas na view
- Alerta de sucesso ao criar/editar/excluir
- Paginação e filtros na listagem
- Visualização detalhada do usuário
- Exclusão com confirmação (SweetAlert)

## Observações

- Toda a lógica de persistência está centralizada no repositório `UserRepository`
- O DTO `UserDTO` é utilizado para transferência de dados entre camada de request e repositório
- O campo `created` é preenchido automaticamente
- O campo `celular` corresponde ao telefone do usuário
- O campo `login` é utilizado para autenticação

## Mensagens de erro

As mensagens de erro são gerenciadas nos arquivos de request e exibidas automaticamente nas views.

## Exemplo de uso

- Para criar um usuário, acesse `/users/create`
- Para editar, acesse `/users/{id}/edit`
- Para visualizar, acesse `/users/{id}`
- Para excluir, utilize o botão de lixeira na listagem

