# Pré-commit

O projeto utiliza um hook de pré-commit para garantir a qualidade do código antes de cada commit.

## O que é validado?

- Execução automática do Pint para padronização do código
- Verificação de erros de sintaxe
- (Opcional) Execução dos testes

## Instalação

Se não estiver instalado, rode:

```bash
cp scripts/pre-commit .git/hooks/pre-commit
chmod +x .git/hooks/pre-commit
```

## Funcionamento

Ao tentar realizar um commit, o Pint será executado automaticamente. Se houver problemas de formatação, o commit será bloqueado até que sejam corrigidos.

## Personalização

O script pode ser ajustado em `scripts/pre-commit` para incluir outras validações conforme a necessidade do projeto.

