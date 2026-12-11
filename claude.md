Product strategy and planning notes live in ideas/ (git-ignored, never commit). Read ideas/README.md before suggesting features or architecture changes.

## Repo conventions

- Shipped plugin: root PHP/assets + `readme.txt`. `docs/` is not in the distribution ZIP.
- After material UX or feature work: append to `docs/product-log.md` (see `docs/README.md`).
- WordPress implementation: follow `.cursor/skills/wordpress-plugin-standards/SKILL.md`.
- Scope: structured knowledge + agent discovery for AI Layer URLs—not site-wide scraping scanners (`docs/discovery-health-checks.md` for health/check UX).
- Manual smoke: `tests/tests.md` when changing admin or discovery flows.
- Do not commit `ideas/` or `.claude/`. Commit only when James asks.