# Pint - Padronização de Código

O projeto utiliza o [Laravel Pint](https://laravel.com/docs/13.x/pint) para garantir a padronização e qualidade do código PHP.

## Execução

Para rodar o Pint manualmente:

```bash
docker-compose exec app ./vendor/bin/pint
```

Ou utilize o comando:

```bash
make pint
```

## Configuração

O arquivo `pint.json` está configurado para:
- Alinhar todos os itens possíveis
- Remover imports não utilizados
- Ordenar imports automaticamente
- Aplicar as melhores práticas recomendadas para Laravel 13+
- Gerar warning se não estiver alinhado

## Pré-commit

O Pint é executado automaticamente antes de cada commit para garantir que o código esteja sempre padronizado.

## Personalização

Você pode ajustar as regras no arquivo `pint.json` conforme a necessidade do projeto.

