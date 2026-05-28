# Integração com Sistemas Legados

O SSO foi projetado para ser compatível com sistemas legados da Inforgeneses, especialmente no formato de autenticação e estrutura de banco de dados.

- O campo `senha` utiliza o mesmo algoritmo de criptografia dos sistemas antigos
- O campo `login` pode ser string ou número, conforme padrão legado
- O campo `acessarSistemas` define se o usuário pode acessar todos os sistemas integrados
- O campo `grupo_id` referencia o grupo do usuário

## Observações

- Não é necessário criar migrations para tabelas já existentes
- O sistema aceita integração via banco de dados compartilhado
- O valor do SALT deve ser igual em todos os sistemas para garantir autenticação cruzada

