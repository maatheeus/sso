# CLAUDE.md

This file provides guidance to Claude Code when working with this repository.

# Project

Centraliza is an internal platform developed by Inforgeneses using Laravel 13 and PHP 8.4.

The project is modular and under continuous development. New domains, modules and business capabilities are expected to be added over time. Never assume the application is limited to the features currently implemented.

When generating code, prioritize extending the existing architecture instead of introducing new patterns. Consistency across the codebase is more important than creating new abstractions.

---

# Environment

The entire development environment runs inside Docker containers.

Do **not** assume PHP, Composer, Node.js, MySQL or Redis are installed on the host machine.

Main containers:

| Container | Purpose |
|-----------|----------|
| `sso_app` | Laravel application (PHP 8.4) |
| `sso_webserver` | Nginx |
| `sso_db` | Percona/MySQL |
| `sso_redis` | Redis |
| `sso_vite` | Vite |

Whenever running PHP-related commands, always execute them inside the `sso_app` container or use the Makefile commands.

---

# Common Commands

## Containers

```bash
make up
make down
make restart
make shell
```

## Artisan

```bash
make artisan CMD="migrate"
make artisan CMD="optimize:clear"
make artisan CMD="cache:clear"
```

## Composer

```bash
make composer CMD="install"
make composer CMD="update"
make composer CMD="require package/name"
```

## Testing

```bash
make test
make test-coverage
```

Composer equivalents (inside the container):

```bash
composer test
composer test:coverage
```

Run a specific test:

```bash
docker exec sso_app php artisan test --filter=TestName
```

or

```bash
docker exec sso_app php artisan test tests/Feature/ExampleTest.php
```

## Code Style

```bash
make pint
```

---

# Git Hooks

The repository uses Husky pre-commit hooks.

During every commit:

1. Pint formats staged PHP files.
2. Formatted files are automatically re-added to the commit.
3. The complete test suite is executed.
4. The commit is blocked if any test fails.

The hook automatically detects whether it should execute inside Docker or directly on the host.

---

# Architecture

The project follows a layered architecture with clear separation of responsibilities.

Typical request flow:

```
HTTP Request
      ↓
Form Request
      ↓
DTO
      ↓
Action (writes)
or
Repository (reads)
      ↓
Model
```

Controllers should remain thin.

Business rules should never be implemented directly inside controllers.

---

# Directory Responsibilities

## Controllers

`app/Http/Controllers`

Responsibilities:

- Receive HTTP requests
- Authorize requests
- Delegate execution
- Return responses

Controllers should contain little or no business logic.

---

## Requests

`app/Http/Requests`

Responsibilities:

- Validation
- Authorization
- Input normalization
- Request helper methods

Validation belongs here.

---

## DTOs

`app/Data/Dto`

DTOs transport validated data between layers.

DTOs should:

- be immutable
- expose named constructors when appropriate
- avoid business logic

---

## Actions

`app/Actions`

Actions represent write operations.

Each Action should represent one business use case.

Example:

```
CreateUserAction
UpdateUserAction
DeleteClientAction
```

Actions should:

- be `final`
- preferably be `readonly`
- expose a single `handle()` method

---

## Repositories

`app/Repositories`

Repositories are responsible for data access.

Typical responsibilities:

- queries
- pagination
- filtering
- eager loading
- persistence
- cache integration

Avoid placing business rules inside repositories unless directly related to persistence.

---

## Models

Models represent the database.

Avoid implementing complex business logic inside models.

Keep models focused on:

- relationships
- casts
- scopes
- accessors
- mutators

---

## Policies

`app/Policies`

Authorization must be implemented through Policies.

Controllers should use:

```php
$this->authorize(...)
```

or

```php
$this->authorizeResource(...)
```

Never duplicate authorization logic inside controllers.

---

# Authentication

The project uses a custom authentication provider for compatibility with legacy systems.

Current implementation:

- `App\Auth\LegacyUserProvider`
- `App\Services\LegacyPasswordService`

The legacy password format must remain compatible with integrated systems.

Do not change password hashing behavior unless explicitly requested.

---

# Legacy Database

Some database tables already exist in production and are intentionally not managed by Laravel migrations.

For these tables:

- do not create new migrations
- update the testing traits instead

Testing schema is recreated using:

- `Tests\Concerns\CreatesLegacyTables`
- `Tests\Concerns\CreatesDomainTables`

When adding columns to legacy tables, update those traits accordingly.

---

# Permissions

The project uses its own ACL implementation.

Permission checks are performed through:

```php
$user->hasPermission(...)
```

Route authorization commonly uses:

```php
can:resource.action
```

Do not replace this implementation with Laravel's default role packages unless explicitly requested.

---

# Development Guidelines

When implementing new features:

- Reuse existing patterns.
- Follow Laravel conventions.
- Keep changes small and focused.
- Prefer composition over duplication.
- Use dependency injection.
- Favor readability over clever code.
- Keep methods short.
- Keep classes focused on a single responsibility.
- Avoid unnecessary abstractions.
- Avoid premature optimization.
- Prefer explicit code over magic.
- Keep naming consistent with the project.
- Extend the current architecture instead of creating parallel solutions.

---

# Before Creating New Code

Before creating:

- a Service
- a Repository
- an Action
- a DTO
- a Trait
- a Helper
- a Middleware

Always verify whether an equivalent implementation already exists.

Prefer extending existing code over introducing new structures.

Consistency is preferred over innovation.

---

# Laravel Best Practices

Prefer:

- Route Model Binding
- Form Requests
- Dependency Injection
- Constructor Property Promotion
- Enums when applicable
- Native Laravel features before external packages

Avoid:

- Facades when dependency injection is more appropriate
- Static helper classes
- Global helper functions for business logic
- Business logic inside routes
- Business logic inside controllers

---

# PHP Guidelines

Target version:

PHP 8.4

Always use:

```php
declare(strict_types=1);
```

Prefer modern PHP features whenever they improve readability:

- readonly classes
- readonly properties
- constructor promotion
- enums
- match
- nullsafe operator
- typed properties
- return types
- parameter types

---

# Code Style

Follow the project's Pint configuration.

General rules:

- English for code identifiers.
- Portuguese for user-facing messages.
- Avoid comments unless explaining *why* something exists.
- Self-documenting code is preferred.
- Keep imports organized.
- Keep methods short.
- Keep files focused.

---

# Testing

Every new feature should include tests whenever appropriate.

Prefer:

- Feature tests for HTTP behavior
- Unit tests for isolated business rules

Do not remove existing tests unless explicitly requested.

When fixing bugs, consider adding a regression test.

---

# Performance

Prefer:

- eager loading
- pagination
- chunking for large datasets
- query scopes
- repository reuse

Avoid:

- N+1 queries
- duplicated queries
- unnecessary loops
- loading entire collections when unnecessary

---

# Documentation

Relevant documentation is available under:

```
docs/
```

Examples include:

- cache.md
- legacy.md
- password.md
- pint.md
- pre-commit.md
- structure.md
- users.md

Documentation may evolve over time.

Always prefer the current implementation over outdated documentation if discrepancies exist.

---

# AI Guidelines

When generating code for this project:

- Respect the existing architecture.
- Keep controllers thin.
- Do not introduce new architectural patterns without necessity.
- Prefer modifying existing classes over creating new ones.
- Follow Laravel 13 conventions.
- Generate production-ready code.
- Do not generate placeholder implementations.
- Do not generate TODO comments.
- Do not assume future requirements.
- Do not over-engineer solutions.
- If multiple existing patterns are available, follow the one already used in the surrounding code.
- Preserve backward compatibility whenever possible.
- Minimize the scope of changes.
- Keep code simple, readable and maintainable.
