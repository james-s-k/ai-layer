# Discovery health checks

**Should we add “agent readiness” checks like AJ Agent Crawl Optimizer?**  
**Yes — but only for AI Layer’s own surfaces**, not a 34-check clone of Cloudflare / ora.ai.

AI Layer is not an AEO scanner for every post, Markdown page, or generic WP REST route. Checks should answer: **“Can agents reach *our* manifest, knowledge, llms.txt, well-known, search, and ask endpoints?”**

## Where checks live today

| Surface | What it does |
| --- | --- |
| **Tools → Site Health** | `/.well-known/search` ownership (probe + clash + plain permalinks) — see `SearchEndpointSiteHealth`. |
| **AI Layer → Overview** | `OverviewDiscoveryPanel`: HTTP checks from `DiscoveryEndpointVerifier` + `ConflictDetector` notices + compact “Also” for toggles not in the bundle. |
| **Setup progress** | Content readiness (profile, entities, discovery toggles) — not HTTP verification. |
| **Admin notices** | Agent search clash / misconfiguration warnings only. |
| **Cron** | Daily search probe (`wpail_daily_search_probe`). |

## What we added (scoped HTTP bundle)

**Site Health → “AI Layer discovery endpoints”** (`DiscoveryEndpointsSiteHealth` + `DiscoveryEndpointVerifier`):

When a feature is **enabled**, verify the URL returns **2xx** (or note skip if disabled):

- REST **manifest** (always)  
- REST **OpenAPI** (always)  
- **`llms.txt`** (if enabled) + config **conflicts** (physical file, plain permalinks)  
- **`/.well-known/ai-layer`** (if well-known mode)  
- **`/ai-layer/knowledge`** (if knowledge enabled)  
- **Agent search** (if enabled — uses stored probe result, same as the dedicated search Site Health test)

**Where users see it:** **AI Layer → Overview** (Agent discovery sidebar) and **Tools → Site Health** (bundled + detailed search test). Results cached ~15 minutes; “Re-run checks” on Overview or save AI Discovery settings refreshes.

This steals the *trust UX* (prove endpoints respond) without competing on post-level Markdown, JSON-LD, or bot matrices.

## What we are *not* building (by design)

- 0–100 scores, letter grades, or Level 0–5 ladders (different product; use hosted scanners if needed).  
- Site-wide Markdown negotiation checks on every theme page.  
- Per-post “summary for agents” lint (use **entities + Answers** instead).  
- Full WP REST OpenAPI crawl (our OpenAPI is **ai-layer/v1** only).  
- IndexNow, DNS-AID, commerce protocol bonuses.  
- Hosted ora.ai cross-check (optional marketing idea only).

## Future candidates (if needed)

- **Per-check re-run** button on Overview (like “Fix now + verify” for one URL).  
- **WP-CLI** `wp ai-layer discovery-verify` for CI.  
- **Hosting hints** when `.well-known` returns 403/404 with feature on (nginx dot-path) — copy from clash messaging.  
- **MCP initialize probe** when Adapter active (ARD already advertised).  

Log shipped check changes in [product-log.md](product-log.md).