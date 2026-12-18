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

## Backlog upkeep

- `docs/backlog.md` holds **only open work**; finished items move to
  `docs/backlog-archive.md`.
- **Close an item in the same commit that finishes the work.** Move it to the
  archive with its id, type, the date, the commit that closed it and the
  outcome in one or two lines.
- Ids (`BL-0xx`) are never reused. New items get the next free number.
- When starting a work block, review the backlog: refresh the `Last reviewed`
  date, fix stale notes and close items that are no longer relevant
  (`won't do`).

## Scope note

Rules that already apply globally (secrets handling, Python/ruff conventions,
Conventional Commits format) are not duplicated here. This file only adds the
repo-specific commit trigger, commit ordering and backlog policy.
