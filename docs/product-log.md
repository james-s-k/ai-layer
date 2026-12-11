# AI Layer product log

Chronological record of **what changed and why**—for release notes, Help/Docs, Setup Wizard copy, and the **AI Layer marketing website**.  

`readme.txt` lists user-facing bullets per version; this file adds rationale, removals, and positioning. **Newest entries at the top.**

**Tags:** `Added` · `Changed` · `Removed` · `Fixed` · `Internal` (admin/dev only)

---

## Unreleased (in development)

*Target: post-1.8.x — update version when shipped and move section below.*

### Setup progress checklist

- **`Changed` — Recommended discovery items**  
  MCP rows count only when MCP Adapter is active (no longer auto-complete when absent). Added well-known routing, knowledge noindex (when knowledge on), and agent search meta (when search on). **Why:** 25/25 could disagree with Overview and Settings.


### Overview page layout

- **`Changed` — Overview information architecture**  
  Merged the duplicate **AI discovery** toggle grid and **live endpoint checks** into one sidebar card (`OverviewDiscoveryPanel`: HTTP checks + conflicts + compact “Also” line). Main column is **setup → slim AI discovery strip (status + link to Settings) → content cards → collapsed REST reference**. Removed “How it works”; schema is one line. **Why:** the dashboard was long and repeated the same story twice.

### Discovery admin: shared UI and simpler Setup Wizard

- **`Changed` — Shared discovery settings view**  
  Settings → AI Discovery and Setup Wizard → Discovery now render from `DiscoverySettingsView` (one partial for fields, save helpers, cache flush). **Why:** the two screens had drifted (field names, section order, agent search); marketing and support should describe one discovery story.

- **`Added` — Discovery guidance badges**  
  Green / orange / red badges plus amber caveats on discovery toggles (`DiscoveryGuidance`). **Why:** many toggles default on; owners need at-a-glance “recommended vs optional vs caution” without reading every paragraph.

- **`Changed` — Setup Wizard discovery step (minimal)**  
  Wizard now focuses on **llms.txt** and **knowledge export** (+ noindex) in two side-by-side cards, with a compact “already on” defaults box and one Settings link. Endpoint mode, AI.txt, site-wide signal toggles, and per-agent toggles are **read-only summaries** with links to Settings. MCP rows hidden unless MCP Adapter is active (no disabled checkboxes). **Why:** first-run setup was overwhelming; safe defaults stay on; power users tune in Settings.

- **`Changed` — Setup Wizard “Add content” finish step**  
  Replaced milestone wall of text, file-status grid, and icon-heavy choice cards with two path cards (AI Import / manual), a compact link checklist when manual, and collapsed optional file tuning. **Why:** step 6 duplicated progress stats and buried the real next action.

- **`Changed` — Agent search admin notices**  
  Success banners for “search is serving” removed; **warnings only** (clash, misconfiguration). Not shown on the wizard. **Why:** noisy green notices duplicated information already in discovery UI / Site Health.

- **`Fixed` — Site Health search probe on local MAMP**  
  Loopback HTTP to `/.well-known/search` could time out (cURL 28); probe short-circuits and falls back. **Why:** local dev false failures blocked trust in Site Health.

- **`Fixed` — Agent search Markdown formatting**  
  Manual answers use the **search query** as the result heading; body omits a duplicate line when title and content match. **Why:** short answers like “Yes we do!” rendered twice in Markdown.

- **`Internal` — Discovery section order (Settings)**  
  Aligned order: routing → files (readme links) → published pages → signals → agent surfaces → experimental. **Why:** match mental model “URL → broadcast → agents.”

- **`Added` — Discovery endpoint Site Health bundle**  
  New test **AI Layer discovery endpoints** (manifest, llms.txt, well-known, knowledge when enabled + llms config conflicts). **Why:** lightweight “prove it over HTTP” for *our* URLs only—not a full-site scanner. See [discovery-health-checks.md](discovery-health-checks.md).

- **`Added` — docs/discovery-health-checks.md**  
  Policy for what we check vs what we deliberately skip (post Markdown, bot matrix, third-party readiness scores). **Why:** website and future features stay scoped to structured-knowledge product.

---

## 1.8.0 — Agent search (Cloudflare-compatible)

*See also [well-known-search.md](well-known-search.md).*

- **`Added` — `GET /.well-known/search`**  
  Markdown-first ranked search over approved entities + answer engine; REST `/search` mirror; rate limits and analytics. **Why:** agents built for [Cloudflare Search for Agents](https://developers.cloudflare.com/ai-search/how-to/search-for-agents/) should work without custom integration—while answers stay **deterministic and owner-approved**, not crawled page index.

- **`Added` — `agent:*` meta tags and Markdown front matter**  
  HTML `<head>` and YAML on `/ai-layer.md` / knowledge Markdown. **Why:** browser agents discover search URL without parsing manifest. Suppressed when another handler owns `/.well-known/search`.

- **`Added` — Clash detection and honest advertising**  
  Self-probe on save + cron; Site Health; admin notices; manifest/llms advertise REST mirror when well-known is taken or permalinks are plain. **Why:** Cloudflare and static hosts often claim the path first—silent failure hurts trust.

- **`Added` — Settings**  
  Agent search toggle (default on), meta tags, result limit, optional WP post/page append **off by default**. **Why:** append mixes unstructured site content with structured scores; default off keeps positioning “structured facts first.”

---

## 1.7.0 — Agent discovery stack

- **`Added` — NLWeb `POST /ask` + `rel="nlweb"`**  
  Root `/ask` and REST alias; same rules-based engine as `/answers?query=`, not an external LLM. **Why:** NLWeb-aware clients get a standard entry point without exposing API keys on the site.

- **`Added` — MCP public read tools + `ask-site` alias**  
  Read/ask tools can expose to unauthenticated MCP when Adapter is active; create/update/delete never public. Defaults **on only when MCP Adapter is available**. **Why:** agents can query the business without WordPress credentials; writes stay gated.

- **`Added` — ARD + MCP server card**  
  `/.well-known/ard.json`, catalog, REST card. **Why:** Lighthouse / MCP ecosystem discovery.

- **`Added` — Agent skills index**  
  `/.well-known/agent-skills/index.json` + generated `ask-this-business` skill. **Why:** skill-based clients (Cursor-style) can load a standard skill doc.

- **`Added` — Markdown negotiation**  
  `Accept: text/markdown` on `/ai-layer` and `/ai-layer/knowledge` HTML URLs. **Why:** one URL for humans and LLM ingestion.

- **`Added` — WebMCP + Content-Usage (experimental)**  
  Optional form hints and experimental header toggle. **Why:** track emerging standards without committing product story.

- **`Changed` — Wizard + checklist**  
  Discovery step gained agent toggles; setup progress tracks them. *(Subsequently simplified in unreleased work above.)*

---

## 1.6.0 — AI Import, knowledge page, hardening

- **`Added` — AI Import**  
  Extract entities from published pages into drafts; relationship pass; multi-provider keys. **Why:** lower time-to-value vs manual CPT entry.

- **`Added` — Knowledge page**  
  `/ai-layer/knowledge` HTML + `.md` full export; **noindex default on**. **Why:** crawlers that read pages not APIs; noindex avoids SEO duplicate content while staying available to AI.

- **`Changed` — Security and caching**  
  Public reads exclude drafts; rate limits; query patterns private on Answers; endpoint cache TTL wired to discovery responses. **Why:** production-ready public surfaces.

---

## 1.5.0 — Manifest, OpenAPI, discovery expansion

- **`Added` — Manifest + OpenAPI 3.1**  
  Machine-readable contract for agents and API clients. **Why:** “hit manifest first” integration path.

- **`Added` — robots.txt, HTTP headers, `/ai-layer` page, XML sitemap**  
  Multiple independent discovery channels, all toggles default on. **Why:** agents discover via robots, headers, or HTML—not only well-known.

- **`Added` — Write audit log + field caps + `wpail_manage_content`**  
  Operational safety for write API and MCP.

---

## 1.4.0 — Analytics

- **`Added` — Analytics dashboard**  
  Top questions, missing intents, endpoint hits, retention. **Why:** show owners what agents ask and where content gaps are—feeds FAQ authoring and sales story (“see demand”).

---

## 1.3.0 — Answer Console shortcode

- **`Added` — `[wpail_answer_console]`**  
  Public-facing query UI sharing admin renderer. **Why:** demo and onsite “ask us” without building a custom front end.

---

## 1.2.0 — MCP + REST writes

- **`Added` — MCP (33 abilities) + full REST CRUD**  
  Agents manage content; Answer engine shared with MCP. **Why:** WordPress as agent-operable CMS for structured business data.

---

## 1.1.0 — Setup Wizard, well-known, AI.txt, products

- **`Added` — Setup Wizard + discovery mode**  
  `/.well-known/ai-layer` vs llms.txt-only; head link tags; llms.txt + AI.txt in wizard. **Why:** onboarding without reading all of Settings.

- **`Added` — Products endpoint (WooCommerce)**  
  Live catalogue proxy, no duplication.

- **`Changed` — Answers to free tier**  
  Core answer engine story not paywalled at CPT level.

---

## 1.0.0 — Initial release

- **`Added` — Core platform**  
  Six CPTs, REST read API, rules-based `/answers`, llms.txt, schema.org (careful with SEO plugins), Overview checklist. **Why:** structured business knowledge layer beside normal WordPress content—not a replacement CMS.

---

## Decisions we explicitly did *not* take (useful for website FAQ)

| Topic | Choice | Why |
| --- | --- | --- |
| Agent search vs Cloudflare AI Search | Structured entity search, not site crawl index | Truth = owner-approved facts; avoids hallucinated page snippets |
| Knowledge page indexing | noindex **default on** | Prevent duplicate SEO; AI crawlers still reach via llms/manifest/links |
| WP pages in search results | Append **off** by default | Keep scores meaningful; optional for “also see our blog post” |
| Public MCP writes | Never | Same bar as REST writes (`wpail_manage_content`) |
| Wizard AI.txt | Removed from minimal wizard | Policy file optional; clutters first-run |
| llms.txt-only discovery mode | Hidden in wizard, stays in Settings | Advanced; breaks tools expecting `/.well-known/ai-layer` |