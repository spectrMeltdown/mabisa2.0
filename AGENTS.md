# AGENTS.md

Project-level rules for agents working in this repository.

## Commit workflow

- **Commit after every complete plan implementation.** When a plan has been
  built and verified, commit the result. Do not wait to be asked. Unfinished,
  broken, or unverified work stays uncommitted.
- This is a standing user instruction and supersedes any default
  "only commit when the user explicitly asks" rule.
- **Conventional Commits only:** `type(scope): summary` — imperative mood,
  subject about 72 characters max, no trailing period.
  - Types: `feat`, `fix`, `docs`, `refactor`, `chore`, `test`, `style`,
    `perf`, `ci`
  - Scopes used in this repo: `db`, `dev`, `security`, `api`, `ui`
- **Grouped, relevance-ordered commits.** Split the plan's work into one
  commit per coherent change, ordered by dependency/relevance (for example:
  schema → DB/config → backend → UI → docs). Each commit should stand on its
  own; never ship one mixed dump.
- Unrelated drive-by changes get their own commit instead of riding along with
  a plan's commits.

## Scope note

Rules that already apply globally (secrets handling, Python/ruff conventions,
Conventional Commits format) are not duplicated here. This file only adds the
repo-specific commit trigger and commit ordering policy.
