# Cache

O projeto utiliza o Redis para cache de dados e sessões, garantindo alta performance e escalabilidade.

## Onde é utilizado?

- **Sessões**: Todas as sessões de usuários são armazenadas no Redis.
- **Dados de grupos**: O repositório de grupos (`GroupInforgenesesRepository`) utiliza cache para otimizar a busca dos grupos, com tempo de expiração estendido.

## Configuração

No `.env`:

```
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_HOST=redis
REDIS_PORT=6379
```

## Expiração

- O cache de grupos tem expiração longa, pois raramente muda.
- Sempre que um grupo é criado, editado ou removido, o cache é invalidado automaticamente.

## Limpeza manual

Todo o ambiente roda em Docker — use o `Makefile`, não é necessário chamar o Docker diretamente:

```bash
make cache-clear
```

## Observações

- O Redis é configurado automaticamente pelo Docker Compose.
- Não é necessário instalar nada manualmente em ambiente local.

