# Gerenciamento de Grupos (GroupInforgeneses)

O gerenciamento de grupos é realizado através do repositório `GroupInforgenesesRepository` e do model `GroupInforgeneses`.

## Funcionalidades

- Listagem de grupos ordenada por nome
- Seleção de grupo no cadastro/edição de usuários
- Cache otimizado para performance

## Estrutura

- **Model:** `App\Models\GroupInforgeneses`
- **Repository:** `App\Repositories\GroupInforgenesesRepository`

## Como funciona

- O repositório centraliza toda a lógica de acesso e cache dos grupos.
- Sempre que um grupo é criado, editado ou removido, o cache é invalidado automaticamente.
- O select de grupos no cadastro de usuários é alimentado por este repositório.

## Observações

- Não é necessário criar migrations para grupos, pois a tabela já existe.
- O nome do grupo é exibido corretamente no select e na listagem de usuários.

