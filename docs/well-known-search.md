# Agent search — `/.well-known/search`

**Status:** Shipped in **1.8.0** — endpoint, REST mirror, `agent:*` meta tags + Markdown front matter, manifest/llms/OpenAPI/well-known URLs, clash probe, Site Health, admin notices. Optional **WordPress page append** (setting off by default).

**Product goal:** A [Cloudflare Search for Agents](https://developers.cloudflare.com/ai-search/how-to/search-for-agents/)-compatible endpoint so agents written for Cloudflare work on AI Layer sites without code changes. Answers come from the **existing deterministic answer engine** — approved business entities only, no crawl, vectors, LLM, or API keys.

**Positioning vs Cloudflare:** Cloudflare searches indexed **pages**. AI Layer returns **owner-approved structured facts** (services, FAQs, locations, proof, actions).

---

## For site owners

### What you get

- **`GET /.well-known/search?q=…`** — agents ask natural-language questions and receive **Markdown** results (default).
- **REST mirror** — `GET /wp-json/ai-layer/v1/search?q=…` (and `QUERY` / `POST` on both paths) when `.well-known` is blocked or statically served.
- **`agent:*` meta tags** on every public HTML page (and YAML front matter on Markdown discovery pages) pointing agents at the endpoint.
- **Clash detection** — if Cloudflare Search for Agents or static `.well-known` already answers the URL, AI Layer warns you in Site Health and admin notices instead of failing silently.

### Settings (AI Layer → Settings → AI Discovery)

| Setting | Default |
| --- | --- |
| Enable agent search endpoint | On |
| Add `agent:*` meta tags | On |
| Include matching WordPress pages below structured results | Off |
| Default number of results | 5 (max 10) |

When a clash is detected, AI Layer stops emitting `agent:*` tags and advertises the **REST mirror** in manifest, OpenAPI, and llms.txt.

### Coexistence with other AI Layer ask surfaces

| Surface | Convention | Typical client |
| --- | --- | --- |
| `GET /answers?query=` | REST envelope | Integrations |
| `POST /ask` | NLWeb JSON | NLWeb-aware agents |
| `/.well-known/search` | Cloudflare Search for Agents | Browser agents, Cloudflare tooling |
| MCP `ask-site` / `query-answers` | MCP tools | Claude, Cursor, etc. |

All query surfaces share the **same matcher**; only request/response shapes differ.

---

## API reference

### URLs

| URL | Use when |
| --- | --- |
| `https://{site}/.well-known/search` | Pretty permalinks; primary discovery URL in `agent:endpoint` |
| `https://{site}/wp-json/ai-layer/v1/search` | Plain permalinks, `.well-known` clash, or host blocks well-known |

### Methods and parameters

| Item | Behaviour |
| --- | --- |
| **GET** | Question in `q` (URL-encoded) |
| **QUERY** | Body `text/plain` or JSON `{"q":"..."}` with `Content-Type: application/json` |
| **POST** | Same bodies as QUERY (for hosts that reject unknown methods) |
| **`limit`** (optional) | Result count; default **5**, maximum **10** |

WordPress does not route **QUERY**; read `$_SERVER['REQUEST_METHOD']` in the well-known handler and mirror logic in REST.

### Responses

**Default:** `Content-Type: text/markdown; charset=utf-8`, `Vary: Accept`, `Cache-Control: public, max-age=300`, `X-AI-Layer: search`.

**`Accept: application/json`:**

```json
{
  "query": "Do you cover Hertford?",
  "results": [
    {
      "title": "Service areas",
      "content": "We cover Hertford, Ware and Cheshunt…",
      "source": "https://example.com/ai-layer/locations/hertford",
      "score": 0.94,
      "type": "location"
    }
  ]
}
```

**Markdown (default):**

```markdown
# Results for "Do you cover Hertford?"

## Service areas
We cover Hertford, Ware and Cheshunt, with no call-out charge within 10 miles.

Source: https://example.com/ai-layer/locations/hertford
Score: 0.94
Type: location
```

Before release, compare a **live Cloudflare** response and align headings, score formatting, and source lines if their public docs differ.

### Errors

| Case | Status | Body |
| --- | --- | --- |
| Missing or empty `q` | `400` | Short Markdown note on how to call the endpoint |
| No match | `200` | Empty `results` + pointer to manifest |
| Rate limit (60/min/IP) | `429` | `Retry-After` header |
| Site private or feature disabled | `404` | — |

### CORS

`Access-Control-Allow-Origin: *` for **GET** (browser-based agents).

### Optional WordPress page results

When **Include matching pages** is enabled, append `WP_Query` search results **below** structured AI Layer hits, each scored **lower** than any structured result.

---

## Ranking and content rules

1. Pass `q` through the existing **AnswerEngine** / entity matchers (same pipeline as `/answers?query=`).
2. Build up to `limit` results from FAQs, services, locations, proof, and actions — **one published entity per result**.
3. Map internal confidence to a **0–1** `score` for consistent `Score:` lines.
4. **Title** = entity heading; **content** = approved short text (no generated wording).
5. **Source** = public `linked_page` URL when set; otherwise stable anchor on `/ai-layer` (or knowledge page section).
6. **Only published** CPT rows; drafts and pending AI Import drafts never appear.
7. Deterministic: same `q` + same data ⇒ same ordering.

---

## Discovery wiring

### `agent:*` meta tags (every front-end HTML page)

```html
<meta name="agent:instructions" content="Ask questions about this business. Answers come from facts approved by the owner.">
<meta name="agent:endpoint" content="https://example.com/.well-known/search?q={query}">
<meta name="agent:method" content="GET">
<meta name="agent:documentation" content="https://example.com/ai-layer.md">
```

When HTML is served as Markdown via `Accept: text/markdown`, emit the same four keys as **YAML front matter**.

### Existing signals (when enabled)

Add `well_known_search` / `search` URLs to:

- `GET /wp-json/ai-layer/v1/manifest` → `discovery`
- `GET /wp-json/ai-layer/v1/openapi`
- `/.well-known/ai-layer`
- `/llms.txt` (endpoints section)
- `/ai-layer.md`

**Do not** add to `/.well-known/ard.json` until ARD defines a suitable entry type.

On **clash**, point manifest, OpenAPI, and llms.txt at **`/wp-json/ai-layer/v1/search`** only.

---

## Clash detection

1. Every AI Layer search response includes **`X-AI-Layer: search`**.
2. On **settings save** and **daily WP-Cron**, `wp_remote_get( home_url( '/.well-known/search?q=ai-layer-check' ) )`.
3. If `X-AI-Layer: search` is absent → another handler owns the path; if `cf-ray` is present → likely **Cloudflare Search for Agents**.
4. Surface in **Site Health** (`direct` test) + **admin notice** on AI Layer screens.
5. When clashing: suppress `agent:*` tags; advertise REST mirror; explain that Cloudflare indexes **pages** while `/ai-layer` and knowledge Markdown remain accurate structured sources.

**Plain permalinks:** show admin notice; advertise **mirror only** (no well-known rewrite).

---

## Analytics, caching, security

| Concern | Approach |
| --- | --- |
| **Analytics** | Reuse query tracking; tag `source: well-known-search` (endpoint name + metadata); log `q`, result count, top entry, user agent; **exclude** clash-check `q=ai-layer-check` |
| **Cache** | `max-age=300`, `Vary: Accept`; flush on entity publish/update/delete (same hooks as knowledge page cache) |
| **Rate limit** | 60 requests/minute/IP via transients; logged-in users with `wpail_manage_content` exempt (match `/ask` policy) |
| **Input** | `q` max 500 chars, `sanitize_text_field`, no raw SQL |
| **Access** | 404 when agent search disabled, site not public, or global “public endpoints off” policy applies |

---

## Implementation plan

### Phase 1 — Core endpoint (MVP)

| Task | Detail |
| --- | --- |
| Module | `includes/Discovery/Search/` — `WellKnownSearchController`, `SearchRequestHandler`, `SearchResponseFormatter` (Markdown + JSON), `SearchResultBuilder` (entity → result DTO) |
| Rewrite | `^\.well-known/search/?$` → `wpail_well_known_search=1`; register in `Activator.php`; upgrade flush option in `Plugin.php` |
| REST | `SearchRestController` — `GET`/`POST` `/search`; emulate QUERY on REST if needed |
| Engine | Delegate matching to `AnswerEngine::query()` + supplemental entity ranking for multi-result `limit` |
| Headers | `X-AI-Layer: search`, CORS, `Cache-Control`, `Vary` |
| Rate limit | Shared helper or extend `RestRateLimiter` pattern for non-REST route |
| Settings | Four keys under AI Discovery; defaults per brief |
| Register | Wire in `Plugin.php` |

**Reuse:** `NlwebAskController` / `ArdController` (rewrite + `template_redirect`), `EndpointCache` transients optional for identical `q`+`Accept`.

### Phase 2 — Discovery and admin UX

| Task | Detail |
| --- | --- |
| Meta tags | New `AgentSearchMetaInjector` on `wp_head`; respect clash + setting toggles |
| Markdown FM | Hook knowledge / `AiLayerPage` Markdown output via `ContentNegotiation` |
| Manifest / well-known / llms / OpenAPI | Extend builders; use `AgentDiscoveryExtras`-style URL helper |
| Help & Overview | Health row + link to live search URL |
| Help page | Section “Search for Agents (Cloudflare-compatible)” |

### Phase 3 — Clash detection and Site Health

| Task | Detail |
| --- | --- |
| `SearchEndpointProbe` | Remote self-check + store option `wpail_search_endpoint_clash` |
| Cron | `wpail_daily_search_probe` |
| Site Health | `WPAIL\Health\SearchEndpointHealthTest` |
| Admin notice | On `wpail_*` screens when clash |

### Phase 4 — Optional pages + polish

| Task | Detail |
| --- | --- |
| WP page append | Setting-gated `WP_Query` with capped scores |
| Cloudflare parity | Live diff against Cloudflare response format |
| Tests | PHPUnit for formatter + builder; integration checklist from acceptance list |

### Files likely touched

```
includes/Discovery/Search/*
includes/Rest/SearchRestController.php
includes/Admin/SettingsPage.php
includes/Admin/HelpPage.php
includes/Admin/OverviewPage.php
includes/Discovery/AgentDiscoveryExtras.php
includes/Rest/ManifestController.php
includes/OpenAPI/* (generator)
includes/LLMsTxt/Generator.php
includes/WellKnown/AiLayerGenerator.php
includes/Analytics/AnalyticsLogger.php (or dedicated logger for non-REST)
includes/Health/SearchEndpointHealthTest.php
includes/Core/Activator.php
includes/Core/Plugin.php
readme.txt, README.md (on ship)
tests/Unit/SearchResponseFormatterTest.php
```

### Explicitly out of scope (v1)

- LLM summaries or paraphrasing  
- Crawling, chunking, vector search  
- New MCP tool or changes to NLWeb `/ask` (may wrap same matcher later)  
- Changes to entity approval workflows  

---

## Acceptance checks

- [ ] `curl --get "https://site/.well-known/search" --data-urlencode "q=what services do you offer"` → Markdown with ≥1 service  
- [ ] `curl -X QUERY` with JSON body → same results  
- [ ] `Accept: application/json` → JSON shape  
- [ ] Empty `q` → `400`; no match → `200` empty list + manifest pointer  
- [ ] Draft / unapproved entities never in results  
- [ ] Four `agent:*` tags on homepage and single post  
- [ ] REST mirror returns identical results  
- [ ] Plain permalinks → notice + mirror-only advertising  
- [ ] Cloudflare Search for Agents active → Site Health clash; meta tags off  
- [ ] Searches in analytics; clash checks excluded  
- [ ] 61st request/minute/IP → `429` with `Retry-After`  

---

## Documentation checklist (on release)

- [ ] `readme.txt` — description, FAQ, changelog  
- [ ] `README.md` — API section + discovery table  
- [ ] In-plugin Help & Setup progress item  
- [ ] This file — update **Status** to shipped and remove duplicate plan detail if moved to changelog  