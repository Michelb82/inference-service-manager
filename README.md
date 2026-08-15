# Inference Service Manager

Control Plane for the management of inference services.

## Security notice

**Do not expose this service to the public internet.** Host it inside your private network until an IaM Adapter is available.

## Authentication

**IaM integration is the advised best practice** for authentication and profile management in production. However, **local login (username + password) will continue to be supported** — it is not deprecated and will not be removed when an IaM Adapter becomes available.

Use cases for local login include:

- Bootstrap admin accounts
- Break-glass access
- Environments where IaM is not yet deployed

## IaM readiness

Identity and Customer are separate entities:

- **Identity** — username, roles, optional local credentials (`password_hash`), optional email
- **Customer** — optional profile data (`first_name`, `last_name`)

`password_hash`, `first_name`, `last_name`, and `email` are intentionally nullable:

| Phase | Behavior |
|-------|----------|
| Before IaM | ISM stores local credentials and profile data |
| With IaM | Identities can authenticate via IaM (fields null locally) **or** continue using local login (fields populated) |

ISM always maintains a local identity row for roles and authorization regardless of auth method.

## Password reset

- **Self-service:** request a reset link by email → set new password (applies to locally-authenticated users)
- **Admin:** reset any user's password from the user edit page
- IaM-managed users reset credentials through IaM

## Quick start

### Include in another project

```yaml
# docker-compose.yaml
include:
  - path: ./path/to/inference-service-manager/docker-compose.ism.yaml
```

Override ports or credentials via environment variables in your parent compose file.

### Run locally

```bash
docker compose -f docker-compose.ism.yaml up -d --build
docker compose -f docker-compose.ism.yaml exec ism-app php bin/console doctrine:migrations:migrate --no-interaction
docker compose -f docker-compose.ism.yaml exec ism-app php bin/console ism:user:create-admin \
  --username=admin \
  --password=secret \
  --email=admin@example.local \
  --first-name=Admin \
  --last-name=User
```

Open http://localhost:8080 (Mailpit UI at http://localhost:8025).

### Tests and static analysis

```bash
docker compose -f docker-compose.ism.yaml exec -T -e APP_ENV=test -e MAILER_DSN=null://null ism-app vendor/bin/phpunit
docker compose -f docker-compose.ism.yaml exec -T ism-app vendor/bin/phpstan analyse --memory-limit=512M
```

## Environment variables

| Variable | Description |
|----------|-------------|
| `DATABASE_URL` | PostgreSQL connection string |
| `MAILER_DSN` | Mailer DSN (Mailpit in dev: `smtp://ism-mailpit:1025`) |
| `APP_ENV` | Application environment (`dev`, `test`, `prod`) |
| `OPENTEL` | Enable OpenTelemetry when `true` (also auto-enabled when `APP_ENV` is not `dev`) |
| `ISM_HTTP_PORT` | Host port for nginx (default `8080`) |
| `ISM_MAILPIT_UI_PORT` | Host port for Mailpit UI (default `8025`) |

## License

Apache 2.0 — see [LICENSE](LICENSE).
