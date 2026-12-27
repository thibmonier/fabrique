# fabrique - Symfony Project

`docs/05-architecture.md` is the source of truth for the stack and the
module layout. Where this file disagrees with the specification, the
specification wins: report the contradiction instead of choosing silently.

**Stack**: Symfony 8.2, PHP 8.6 (fall back to 8.5 if a dependency blocks it),
FrankenPHP with Caddy, API Platform 5, PostgreSQL (also queues and cache),
Doctrine ORM, Messenger and Scheduler, Twig with Stimulus and Live Components

**Tests**: PHPUnit, plus browser tests on the main user journeys

**Quality**: PHPStan at its maximum level with no baseline, PER-CS 3.0 style,
module dependency check, 90% branch coverage on calculation code, 85% on access control and 90% line
coverage elsewhere. The three coverage thresholds are measured on `main` and once a
day, never on a pull request: a pull request runs the suite bare. Product owner's
decision of 27/12/2026, and what it exposes, in `docs/05-architecture.md`.

These versions date from December 2026. Check them before freezing
`composer.json`.

## Modules

Projet, Temps, Suivi, Finance, Pilotage, Intégration, Assistance, Accès,
plus deux couches techniques sans règle de gestion : Partagé (`Shared`) et Web. A module
never writes into another module's tables. Calculation code is plain PHP,
with no database and no framework, and a calculation rule lives in exactly
one place: screens, API and exports all call it.

## Quick Reference

See `@.claude/INDEX.md` for condensed checklists and patterns.

## Full Documentation

For detailed rules and examples: `@.claude/references/<topic>.md`. These
reference files ship with bear-craft and were written for another project:
read them as generic guidance, never as this project's stack.

## Available Commands

- `/bear-symfony:check <architecture|code-quality|security|testing|all>` - Audit by axis (all = scored aggregate)

## Docker Requirement

Always use Docker for commands to abstract from local environment.
