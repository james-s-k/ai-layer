# AI Layer documentation

Docs in this folder are **canonical for product and engineering context**—especially when updating the marketing site or writing release copy. They are not shipped inside the plugin ZIP; `readme.txt` remains the WordPress.org-facing source.

| Document | Purpose |
| --- | --- |
| [product-log.md](product-log.md) | **Start here for website updates.** What changed, why we added or removed it, and UX decisions (newest first). |
| [well-known-search.md](well-known-search.md) | Deep dive: agent search (`/.well-known/search`), API, settings, clash detection. |
| [discovery-health-checks.md](discovery-health-checks.md) | What we verify (Site Health vs Overview), scope vs full “agent readiness” scanners. |

## Keeping the log current

When you ship or materially change user-visible behavior:

1. Add a dated entry to the top of **product-log.md** (under *Unreleased* until the version ships).
2. Update **readme.txt** changelog and description when the release is cut.
3. Add or refresh a feature doc under `docs/` if the feature needs more than a paragraph (see `well-known-search.md`).

Cursor agents working in this repo should append to **product-log.md** whenever they complete feature, discovery, or admin UX work—not only `readme.txt`.