# ADR 001: Layered Architecture and Data Access

## Status

Accepted

## Context

The Inference Service Manager (ISM) control panel requires a maintainable architecture that supports IaM integration, raw SQL data access, and clear separation of concerns.

## Decisions

### 1. Layer separation

- `src/Controllers/` — HTTP only, no business logic
- `src/Application/{Domain}/` — use cases and orchestration
- `src/Domain/{Domain}/` — entities, value objects, repository interfaces
- `src/Domain/{Domain}/Infrastructure/` — domain-specific SQL repositories
- `src/Infrastructure/` — shared database, logging, OpenTelemetry

### 2. Shallow controllers

Controllers delegate immediately to Application services. Target maximum ~15 lines per action method.

### 3. No ORM for queries

All reads and writes use raw SQL through DBAL in Infrastructure repositories. Doctrine Migrations is used for schema versioning only.

### 4. Error logging

Every `catch (\Throwable $e)` block must call `LoggerInterface::error()` before rethrowing or redirecting.

### 5. OpenTelemetry

Enabled when `OPENTEL=true` **or** `APP_ENV !== 'dev'`. Disabled in local dev by default.

### 6. IaM-ready nullable fields

`password_hash`, `first_name`, `last_name`, and `email` are nullable to support IaM-backed identities. Local login remains a supported authentication path alongside IaM; IaM is the advised best practice, not a hard requirement.

## Consequences

- Repository interfaces live in Domain; SQL implementations live in Infrastructure
- Schema is IaM-ready while local login and admin management remain fully supported
- Tests can mock repository interfaces at the Application layer
