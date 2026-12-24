# Bear-Craft Rules Index - Symfony

> Condensed reference for Symfony 8.2, PHP 8.6, API Platform 5, PostgreSQL, Doctrine ORM,
> Messenger and Scheduler. Stack of record: `docs/05-architecture.md`.

## Architecture Quick Reference

```
src/
├── Domain/           # Business logic, entities
│   ├── Entity/       # Domain entities (Doctrine)
│   ├── ValueObject/  # Immutable value types
│   ├── Event/        # Domain events
│   └── Repository/   # Repository interfaces only
├── Application/      # Use cases, handlers
│   ├── Command/      # Write operations (CQRS)
│   ├── Query/        # Read operations (CQRS)
│   └── Service/      # Application services
├── Infrastructure/   # Technical implementations
│   ├── Persistence/  # Doctrine repositories
│   ├── Messenger/    # Message handlers
│   └── Api/          # API Platform resources
└── UI/               # User interface layer
    ├── Controller/   # HTTP controllers
    └── Console/      # CLI commands
```

**Dependency Rule**: UI/Infrastructure -> Application -> Domain (INWARD ONLY)

## Coding Standards

| Element | Convention | Example |
|---------|-----------|---------|
| Classes | PascalCase | `UserService` |
| Methods | camelCase | `getUserById()` |
| Constants | UPPER_SNAKE | `MAX_RETRIES` |
| Properties | camelCase | `\$firstName` |

**Always**: PHP 8.6 attributes, strict types, final classes, PER-CS 3.0 style.

## Testing Quick Reference

**TDD Cycle**: RED → GREEN → REFACTOR

**Test stack**: PHPUnit, plus browser tests on the main user journeys

**Quality gate**: PHPStan at its maximum level, no baseline | module dependency check

**Coverage target**: 90% of branches on calculation code and 85% on access control (Xdebug, `pathCoverage="true"`; the lower figure is the mechanical ceiling of exhaustive `match`, see docs/05),
90% of lines elsewhere (PCOV). Every calculation rule and every permission is covered,
whatever the percentage says.

## Security Essentials

- **Input Validation**: ALWAYS validate at boundaries
- **No Secrets in Code**: Use environment variables
- **Parameterized Queries**: Never concatenate SQL
- **OWASP Top 10**: Be aware of common vulnerabilities

## Universal Principles

| Principle | Key Points |
|-----------|------------|
| **SOLID** | Single responsibility, Open/closed, Liskov, Interface segregation, Dependency inversion |
| **KISS** | Keep it simple, avoid over-engineering |
| **DRY** | Don't repeat yourself, extract common logic |
| **YAGNI** | Don't add functionality until needed |

## Full Reference Documentation

### Base (Universal)
- `base/solid-principles.md` - SOLID principles in depth
- `base/kiss-dry-yagni.md` - Simplicity principles
- `base/workflow-analysis.md` - Development workflow
- `base/git-workflow.md` - Git best practices
- `base/documentation.md` - Documentation standards

### Symfony Specific
- `symfony/architecture.md` - Clean Architecture + DDD
- `symfony/coding-standards.md` - PHP coding standards (generic; this project uses PER-CS 3.0)
- `symfony/testing.md` - PHPUnit patterns (generic)
- `symfony/quality-tools.md` - PHPStan, Psalm, PHP-CS-Fixer
- `symfony/security.md` - Symfony security, OWASP
- `symfony/ddd-patterns.md` - DDD tactical patterns
- `symfony/cqrs.md` - CQRS with Messenger
- `symfony/docker.md` - Docker & Hadolint
