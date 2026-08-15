# Inference Service Manager — Agent Instructions

## Documentation conventions

- Every **prompt** must have a corresponding file in `doc/prompt/ism-xxx.md`
- Every **plan** must have a corresponding file in `doc/plan/ism-xxx.md`
- Every **debug/fix** session must have a corresponding file in `doc/fix/ism-xxx.md`

## Planning

- Always read `doc/adr/*` before planning architectural changes
- Update `README.md` when setup or behavior changes

## Quality checks

After every agent request, run:

```bash
docker compose -f docker-compose.ism.yaml exec -T -e APP_ENV=test -e MAILER_DSN=null://null ism-app vendor/bin/phpunit
docker compose -f docker-compose.ism.yaml exec -T ism-app vendor/bin/phpstan analyse --memory-limit=512M
```

Or, if containers are not running:

```bash
docker compose -f docker-compose.ism.yaml run --rm -e APP_ENV=test -e MAILER_DSN=null://null ism-app vendor/bin/phpunit
docker compose -f docker-compose.ism.yaml run --rm ism-app vendor/bin/phpstan analyse --memory-limit=512M
```

## Architecture

See [doc/adr/001-layered-architecture-and-data-access.md](doc/adr/001-layered-architecture-and-data-access.md).
