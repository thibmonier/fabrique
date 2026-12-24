# fabrique - Symfony Project

**Stack**: Symfony 8.2, PHP 8.4+, Doctrine ORM, API Platform, Messenger

**Tests**: PHPUnit (or Pest) + Behat + Infection (mutation testing)

## Quick Reference

See `@.claude/INDEX.md` for condensed checklists and patterns.

## Full Documentation

For detailed rules and examples: `@.claude/references/<topic>.md`

## Available Commands

- `/bear-symfony:check <architecture|code-quality|security|testing|all>` - Audit by axis (all = scored aggregate)

## Docker Requirement

Always use Docker for commands to abstract from local environment.
