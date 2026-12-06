=== AI Layer ===
Contributors:      JamesKoussertari, strivewp
Tags:              ai, structured data, rest api, llms.txt, ai discovery
Requires at least: 6.0
Tested up to:      7.1
Requires PHP:      8.1
Stable tag:        1.8.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Structured business knowledge for WordPress: REST API, answer engine, AI discovery, MCP tools, and AI Import for agents and integrations.

== Description ==

AI Layer turns your WordPress site from a loose collection of pages into a structured, queryable business knowledge system.

Websites are built for humans to browse. AI can read them — but it has to interpret unstructured content, guess at relationships, and piece together answers across multiple pages. That is slow, unreliable, and wrong more often than it should be.

AI Layer fixes this by giving your site a parallel data layer: clean, typed, connected, and queryable. Humans browse your site. AI queries it.

**What it does**

AI Layer creates a single source of truth for your business inside WordPress. You enter your services, locations, FAQs, trust signals, and calls-to-action once — with proper structure, relationships, and metadata. Everything connects: a service knows its related FAQs, which locations it applies to, what proof supports it, and what a visitor should do next.

That structured data is exposed through simple REST endpoints at `/wp-json/ai-layer/v1/`. Any AI system, agent, or integration can query it directly and get back exactly what it needs — no scraping, no parsing, no guesswork.

AI Layer does not modify your front-end. It operates as a pure data and API layer alongside your existing theme, content, and SEO setup.

**REST API endpoints (base: /wp-json/ai-layer/v1/)**

Read endpoints are public for published content. Write endpoints (POST, PATCH, DELETE) require WordPress Application Passwords and the `wpail_manage_content` capability (Administrators have it by default).

* `/profile` — Canonical business profile: name, contact, address, opening hours, social links
* `/services` — All services; `/services/{slug}` for full detail with relationships
* `/locations` — Service areas and locations; `/locations/{slug}` for full detail
* `/faqs` — FAQs, filterable by service or location; `/faqs/{id}` for single item
* `/proof` — Testimonials, case studies, accreditations, and other trust signals; `/proof/{id}` for single item
* `/actions` — Calls-to-action; booking links, phone numbers, contact forms; `/actions/{id}` for single item
* `/answers` — List all manually-authored Answers; `/answers?query=...` runs the rules-based answer engine; `/answers/{id}` for single item; POST/PATCH/DELETE for full CRUD management
* `/ask` — POST natural-language questions; returns NLWeb-shaped JSON (`mode=list`) from the same answer engine (toggle **NLWeb POST /ask** in Settings → AI Discovery). Site root `/ask` is also available when enabled.
* `/mcp-server-card` — MCP server card JSON for ARD/Lighthouse-style discovery when MCP Adapter is active
* `/products` — Live WooCommerce product catalogue (requires WooCommerce + setting enabled)

**MCP integration (WordPress 6.9+ with WordPress MCP Adapter plugin)**

AI Layer registers 33 WordPress Abilities that the MCP Adapter plugin automatically exposes as MCP tools. Connect any MCP-compatible AI client to your site and manage all AI Layer content without touching the admin UI.

Tools cover: read and update for the business profile; full CRUD (list, get, create, update, delete) for Services, Locations, FAQs, Proof & Trust, Actions, and Answers; and natural-language answer engine tools (`query-answers` and the NLWeb-friendly `ask-site` alias). Write and delete tools always require the `wpail_manage_content` capability (same as REST writes).

When **Expose public MCP tools** is enabled in Settings → AI Discovery, read-only tools are available to unauthenticated MCP clients. This defaults **on** only after WordPress 6.9+ and the MCP Adapter plugin are active; otherwise it stays off. Write and delete tools never expose publicly.

See the [WordPress MCP Adapter](https://github.com/wordpress/mcp-adapter) documentation for connection instructions.

**The answer engine**

The standout feature is the built-in answer engine. Send it a natural language question — "Do you offer SEO in London?", "How much does web design cost?", "What happens after I place an order?" — and it returns a structured response with an answer, supporting proof, and next actions. All from your content. No external AI call required.

The engine checks manually-authored Answers first (so you can guarantee specific responses to predictable questions), then scores your FAQs, services, and locations to assemble the best possible answer. Every response includes a confidence level and source field.

**Example: one request, one structured response**

`GET /wp-json/ai-layer/v1/answers?query=Do+you+offer+SEO+in+London`

Returns the matched service, location, a direct answer, supporting testimonial, and a booking link — in one hop, from your own data.

**Knowledge page (crawlable HTML export)**

A single page with your **complete** business knowledge — profile, services, locations, FAQs, proof, actions, authored answers, and all entity relationships — rendered as normal HTML and Markdown for crawlers that read page content rather than REST APIs:

* `/ai-layer/knowledge` — full HTML export with table of contents, FAQPage JSON-LD, and semantic sections
* `/ai-layer/knowledge.md` — same content as Markdown for LLM ingestion

Enabled by default in **Settings → AI Discovery → Knowledge page**. Linked prominently from llms.txt, the manifest, robots.txt (`AI-Layer-Knowledge:`), and the AI Layer sitemap. **Discourage search indexing (noindex)** is on by default to prevent duplicate content with your existing marketing pages while keeping the export available for AI crawlers — uncheck in Settings if you want search engines to index the URL.

**AI discovery features**

AI Layer broadcasts your structured data endpoints across multiple independent discovery channels — all enabled by default, all independently toggleable:

* `GET /wp-json/ai-layer/v1/manifest` — Semantic manifest listing all active entity endpoint URLs, discovery channel URLs, relationship capabilities, query capabilities, and authentication details. The recommended first request for any agent integrating with your site.
* `GET /wp-json/ai-layer/v1/openapi` — Full OpenAPI 3.1.0 specification generated dynamically from live plugin state. Import into Postman, Insomnia, or any AI coding assistant.
* `/.well-known/ai-layer` — Machine-readable JSON discovery document listing REST endpoints, manifest, OpenAPI, and the knowledge export when enabled. The canonical source of truth for agents.
* `llms.txt` — Dynamically generated at `/llms.txt` following the emerging llms.txt standard. In well-known mode it links to the JSON document; in llms.txt-only mode it lists endpoints directly.
* `AI.txt` *(Beta)* — `/ai.txt` file declaring your crawling, training, and attribution preferences to AI systems.
* `/ai-layer/knowledge` and `/ai-layer/knowledge.md` — Complete business knowledge export (see above); toggle and noindex in Settings → AI Discovery
* `/ai-layer` — Human-readable HTML discovery page listing all endpoints, discovery links, and a live query example. `/ai-layer.md` serves the same content as Markdown.
* `/ai-layer-sitemap.xml` — XML sitemap listing all AI Layer endpoints and the knowledge page (when indexable). Automatically injected into Yoast SEO's sitemap index when Yoast is active.
* `GET /.well-known/search` — Cloudflare Search for Agents-compatible query surface (`q` parameter); Markdown results from approved entities; REST mirror at `/wp-json/ai-layer/v1/search`
* `POST /ask` — NLWeb-compatible natural-language ask surface at your site root (plus `POST /wp-json/ai-layer/v1/ask`); same rules-based engine as `/answers?query=` — not an external LLM
* `/.well-known/ard.json` and `/.well-known/ai-catalog.json` — MCP Agentic Resource Directory (ARD) catalog when MCP Adapter is active
* `GET /wp-json/ai-layer/v1/mcp-server-card` — MCP server card describing public read tools and the Adapter connection URL
* `/.well-known/agent-skills/index.json` — Agent skills index with a generated `ask-this-business` SKILL.md for skill-based clients
* Markdown negotiation — send `Accept: text/markdown` on `/ai-layer` or `/ai-layer/knowledge` HTML URLs to receive Markdown without changing the path
* `robots.txt` injection — `AI-Layer:`, `AI-Layer-Manifest:`, `AI-Layer-OpenAPI:`, and `AI-Layer-Knowledge:` directives appended to the WordPress-generated `robots.txt`.
* HTTP headers — `Link: rel="service"`, `Link: rel="service-desc"`, optional `rel="nlweb"` and `rel="ard"`, and `X-AI-Layer` on frontend responses when the matching discovery toggles are on.
* `<head>` link tags — `rel="ai-layer"`, `rel="llms-txt"`, `rel="nlweb"`, `rel="ard"`, `rel="alternate"` (manifest), `rel="service-desc"` (OpenAPI), knowledge alternate link, plus a DataCatalog JSON-LD block on every page `<head>` (each tag only when its feature is enabled).
* **WebMCP** *(experimental)* — optional declarative hints on a primary Action form; **Content-Usage** header toggle for future IETF drafts

**Entity types (custom post types)**

* **Services** — Structured service records with pricing, keywords, synonyms, service modes, and relationships to FAQs, proof, actions, and locations
* **Locations** — Physical or virtual locations with region, postcode prefixes, and service radius
* **FAQs** — Questions and answers with intent tags for the answer engine
* **Proof & Trust** — Testimonials, accreditations, statistics, awards, case studies, and media mentions
* **Actions** — Calls-to-action: call, email, book, quote, visit, download, chat
* **Answers** — Manually authored answers that take guaranteed priority in the answer engine

**Bidirectional relationships**

When you link a Service to a Location, the relationship is automatically written back — the Location also knows about the Service. No manual double-entry.

**Setup Wizard**

A revisitable wizard at AI Layer → Setup Wizard auto-populates your Business Profile from WordPress settings, Yoast SEO, Rank Math, and WooCommerce. The Discovery step configures endpoint mode, llms.txt, AI.txt, and agent discovery toggles (public MCP tools, ARD, `/ask`, agent skills). Every suggestion requires your explicit approval before anything is saved.

**AI Import**

Point the AI Import tool at your existing published pages and let AI do the initial data entry for you. Select one or more pages (for example your Services, About, and Areas pages), tick the entity types you want to extract (Services, FAQs, Locations, Proof & Trust, Actions), and click Start AI Extraction. The AI reads the page content and creates draft items for each entity it identifies. A final pass automatically links relationships between all extracted entities. You review and publish the drafts you want to keep — nothing goes live until you say so.

Supports OpenAI (GPT-4o Mini recommended, plus GPT-4.1 Mini, GPT-4o, GPT-4.1), Anthropic (Claude Haiku 4.5, Claude Sonnet 4.6, Claude Opus 4.7), and Google (Gemini 2.5 Flash, Gemini 2.5 Pro). Bring your own API key from any supported provider. Running an import on a typical business site costs a few cents.

All extracted items are saved as drafts. AI can make mistakes — review titles, content, and relationships manually before publishing.

**Relationship Management**

Three tools for building and maintaining the relationship graph between your entities, available at AI Layer → AI Import → Relationships:

* **Resync All Relationships** — repairs any missing inverse links using the relationship data already saved on your entities. Safe, additive only, and requires no API key. Run this any time you suspect a link is missing.
* **Find New Relationships** — uses AI to discover relationships not yet set. Adds new links without removing existing ones. Useful after publishing new content or enabling new entity types.
* **Rebuild All Relationships** — uses AI to set the complete, authoritative set of relationships for every entity. Replaces all existing relationship data. Any links not confirmed by the AI are removed. Use with care and review the results manually.

**Relationship rules applied by the AI:**

* FAQ → Service: the FAQ is clearly about that specific service
* Proof → Service: the testimonial, stat, or award is clearly about a specific service (not general company-wide proof)
* Proof → Location: a specific city or area is explicitly named in the proof text — never inferred
* Action → Service: the action is the primary way to enquire about or book that service
* Location → Service: the service is offered at or from that location

**Test Answer Engine**

A built-in test console at AI Layer → Test Answer Engine. Enter any natural language question and see exactly what the engine returns — confidence level, matched source, detected service and location, matched FAQ, suggested actions, supporting proof, and the raw JSON response. Useful for verifying keyword matching, FAQ linking, and manual Answer priority without making external API calls.

**Answer Console shortcode**

Use `[wpail_answer_console]` to embed the query console on any page or post. Visitors can type a natural language question and see the full structured response — including confidence, source, matched FAQ, suggested actions, supporting proof, and the raw JSON — without accessing the admin.

**Analytics dashboard**

AI Layer → Analytics tracks every request to your `ai-layer/v1` endpoints automatically. The dashboard shows total endpoint hits, answer engine query volume, answered vs unanswered counts, and answer rate. Two tables highlight the most frequent questions AI systems are asking and — crucially — the questions that could not be answered, so you know exactly which FAQs or Authored Answers to add next. Configurable data retention (default 365 days) with automatic daily cleanup.

**Schema.org JSON-LD**

Optional Organization, LocalBusiness, and FAQPage structured data output in `<head>`. Works alongside Yoast SEO and Rank Math with conflict detection.

**What this plugin is not**

* Not a chatbot or AI content generator
* Not a page builder or front-end plugin
* Not a replacement for Yoast SEO or Rank Math
* Not a generic schema plugin
* Not an external AI service — the answer engine runs entirely on your server

**Admin interface**

All features are managed under **AI Layer** in the WordPress admin:

* **Overview** — entity counts, REST endpoint table, setup progress, and discovery health checks
* **Business Profile** — canonical business name, contact, address, hours, and social links
* **Setup Wizard** — revisitable onboarding; imports suggestions from WordPress, Yoast SEO, Rank Math, and WooCommerce
* **AI Import** — extract entities from existing pages; configure AI provider keys and models; relationship management tools
* **Services, Locations, FAQs, Proof & Trust, Actions, Answers** — custom post types with structured meta boxes
* **Settings** — schema.org output, endpoint cache TTL, AI discovery mode, knowledge page and noindex, post-type front-end visibility, WooCommerce products endpoint, analytics retention, uninstall behaviour
* **llms.txt** — page picker, custom intro, live preview, SEO plugin conflict detection
* **ai.txt (Beta)** — crawling, training, and attribution preferences with agent-specific rules
* **Test Answer Engine** — internal query console for debugging the answer engine
* **Analytics** — endpoint hits, top questions, missing intents, and write audit log
* **Help & Docs** — answer engine pipeline, MCP tools (including public read exposure and ARD), agent discovery URLs, and troubleshooting

**Security & privacy**

* Public REST and MCP read tools return **published content only** — draft and private entity posts are excluded
* Internal fields (marked in field definitions) are never included in API responses
* Anonymous REST traffic is rate-limited (120 reads/minute; 30 answer queries/minute); authenticated users with `wpail_manage_content` are exempt
* AI Import provider API keys are encrypted before storage in the WordPress database
* Analytics logs query strings and endpoint paths only — no IP addresses or personal data
* Answer engine query patterns on authored Answers are omitted from public REST responses

**Built for**

* Local service businesses
* Agencies and consultancies
* Brochure and lead-generation websites
* Any business with services, locations, FAQs, and clear next steps

== External services ==

This plugin can connect to third-party AI providers **only when you explicitly use AI Import or the AI relationship tools**, and only if you enter your own API key.

* **OpenAI** — https://openai.com/ — page content is sent for entity extraction and relationship linking when you run AI Import
* **Anthropic** — https://anthropic.com/ — same as above, when Anthropic is your selected provider
* **Google (Gemini)** — https://ai.google/ — same as above, when Google is your selected provider

No data is sent to these services unless you configure a key and start an import or relationship operation. The rules-based answer engine, REST API, discovery files, and analytics do **not** call external AI services.

Terms and privacy policies for each provider apply to data you send through AI Import.

== Installation ==

1. Upload the `ai-layer` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**
3. Run the **Setup Wizard** at **AI Layer → Setup Wizard** to auto-populate your Business Profile from existing plugins — or skip it and fill in **AI Layer → Business Profile** manually
4. Add Services, Locations, FAQs, Proof & Trust signals, and Actions via the admin menu
5. Optionally enable schema.org JSON-LD output at **AI Layer → Settings**
6. Optionally enable llms.txt at **AI Layer → llms.txt**
7. If WooCommerce is active, optionally enable the `/products` endpoint at **AI Layer → Settings**
8. Visit `/.well-known/ai-layer` to verify your discovery document is live
9. Visit `/ai-layer/knowledge` to verify your crawlable business knowledge export (enabled by default; noindex on by default)
10. For MCP agent access, install the [WordPress MCP Adapter](https://github.com/wordpress/mcp-adapter) plugin (requires WordPress 6.9+)
11. After upgrading to 1.7.0+, save **Settings → Permalinks** once so `/ask` and `/.well-known/*` routes resolve

== Frequently Asked Questions ==

= How do I authenticate REST write requests? =

Create an Application Password under **Users → Profile → Application Passwords**, then send HTTP Basic Auth with a user account that has the `wpail_manage_content` capability. Administrators receive this capability automatically on activation. Grant it to other roles with a role editor plugin if needed.

= Does AI Import send my content to OpenAI or other providers? =

Only when you run AI Import or an AI-powered relationship tool, and only to the provider whose API key you configured. Page text from your selected published pages is included in the API request. Nothing is sent automatically on plugin activation or during normal REST/answer engine operation.

= Are public REST endpoints rate-limited? =

Yes. Unauthenticated GET requests to `/wp-json/ai-layer/v1/` are limited to 120 requests per minute per IP, and answer engine queries (`/answers?query=...`) to 30 per minute. Logged-in users with `wpail_manage_content` are not throttled.

= What do I need for MCP integration? =

WordPress 6.9 or later (for the core Abilities API), the [WordPress MCP Adapter](https://github.com/wordpress/mcp-adapter) plugin installed and active, and a user with `wpail_manage_content` for write/delete tools. AI Layer registers 33 abilities automatically — no extra configuration required.

= What does AI Import actually do? =

It reads the text content of selected published pages using an AI model and extracts structured entities: Services, FAQs, Locations, Proof & Trust items, and Actions. Each entity is saved as a draft post. After all entity types are extracted a final automatic step links relationships between them. You then review and publish the ones you want to keep.

= Will AI Import duplicate items I already have? =

It can. The tool does not check for existing entries before creating drafts — it creates what the AI finds on the page. Run the import selectively (tick only the entity types you need), and review the drafts before publishing. If you already have Services entered manually, untick Services from the extraction list.

= Which AI providers and models are supported? =

OpenAI (GPT-4o Mini, GPT-4.1 Mini, GPT-4o, GPT-4.1), Anthropic (Claude Haiku 4.5, Claude Sonnet 4.6, Claude Opus 4.7), and Google (Gemini 2.5 Flash, Gemini 2.5 Pro). GPT-4o Mini is the recommended default — fast, accurate, and low cost for most imports. For the relationship-linking step, a stronger model such as GPT-4.1, Claude Sonnet 4.6, or Gemini 2.5 Pro will produce more accurate results.

= What is the difference between the three relationship tools? =

**Resync All Relationships** — non-AI, repairs missing inverse links from data already saved. Safe and additive. **Find New Relationships** — AI-powered, discovers and adds relationships not yet set without removing existing ones. **Rebuild All Relationships** — AI-powered and destructive; replaces all relationship data with what the AI decides is correct. Review the results manually after any AI relationship operation.

= Does this replace Yoast SEO or Rank Math? =

No. AI Layer is a structured data layer for API consumers and AI systems. Yoast and Rank Math manage on-page SEO signals. They serve different purposes and can coexist. Schema.org output in AI Layer is disabled by default when Yoast or Rank Math is detected, and the settings page warns you if there is a conflict.

= Isn't this just the WordPress REST API? =

WordPress already gives you REST endpoints for posts, users, and blocks. Those are general-purpose data access. AI Layer adds purpose-built surfaces: a single business profile, typed entities with explicit relationships, and a natural-language answer engine — not whatever JSON happened to land in a page.

= Does it work without adding any content? =

Yes. Empty endpoints return empty arrays. The plugin is fully functional with partial data. Start with your Business Profile and add entities over time.

= Is the data public? =

All REST read endpoints are public for **published** entity posts. Draft and private items return 404 on public GET requests. Fields marked as internal in the field definitions are always excluded from API responses. Write operations always require authentication.

= What is the /ask endpoint? =

AI Layer can publish an NLWeb-style natural-language ask surface at `/ask` (and `POST /wp-json/ai-layer/v1/ask`). It runs the same rules-based answer engine as `GET /answers?query=` — not an external LLM. Responses use NLWeb `mode=list` JSON (query, query_id, results array). Advertised via `rel="nlweb"` when enabled in **Settings → AI Discovery**. Rate limits apply to anonymous traffic. This is a working ask API; Yoast Schema Aggregation provides schema feeds only, not conversational answers.

= What are ARD and the MCP server card? =

When the WordPress MCP Adapter is active and **MCP ARD catalog** is enabled, AI Layer serves `/.well-known/ard.json` (and the legacy alias `/.well-known/ai-catalog.json`) pointing at an MCP server card. The card lists public read-only tool names and the Adapter stream URL. Lighthouse-style agentic browsing clients use this to discover how to connect — AI Layer does not run a separate MCP server; the Adapter handles transport.

= Are public MCP tools safe? =

Only read operations are exposed publicly when **Expose public MCP tools** is on (and MCP Adapter is active): profile read, entity list/get, and answer queries (`query-answers` / `ask-site`). Create, update, and delete abilities are never public. Published content only — drafts and private posts are excluded from responses.

= What is the /ai-layer/knowledge page? =

A single HTML page (and matching Markdown file) containing your full structured business data — every service, FAQ, location, proof item, action, authored answer, and the relationships between them. It is generated automatically from your AI Layer entities so crawlers and AI systems can read your business knowledge as normal page content without calling the REST API. Enable or disable it under **Settings → AI Discovery → Knowledge page**. **Discourage search indexing** is on by default to avoid duplicate content with your marketing pages; the page remains linked from llms.txt and discovery files for AI ingest.

= What is the difference between /.well-known/ai-layer and llms.txt? =

`/.well-known/ai-layer` is a machine-readable JSON document listing all active REST endpoints plus discovery URLs (manifest, OpenAPI, and the /ai-layer/knowledge export when enabled) — designed for agents and tools to query programmatically. `llms.txt` is a human-readable text file following the emerging llms.txt standard — designed as a signpost for AI systems reading your site. In the recommended setup, llms.txt links to the well-known document as a pointer; agents use the JSON as their source of truth.

= Will this conflict with Yoast SEO's own llms.txt? =

The AI Layer llms.txt settings page detects active SEO plugins and warns you. You can disable AI Layer's llms.txt if you prefer to manage it through another plugin, or disable the other plugin's llms.txt if it has that option.

= What is AI.txt and does it actually do anything? =

AI.txt is an emerging standard (similar in concept to robots.txt) that signals to AI systems how they may interact with your content — crawling, training, and attribution. It is experimental. Major AI providers are not yet required to honour it, but publishing it is low-risk and may influence compliant systems. The AI Layer settings page flags this clearly.

= Can I use this as a headless CMS? =

It is not designed as a headless CMS, but if you enable public post type visibility in Settings, your Services, Locations, FAQs, and Proof & Trust items get front-end archive and single-post URLs that your theme can template. The same data powering the API is available in templates via the repository classes or raw post meta.

= Does the WooCommerce endpoint duplicate product data? =

No. The `/products` endpoint reads live from WooCommerce on every request via `wc_get_products()`. No data is copied, stored separately, or written to extra database tables. It is always in sync with your catalogue.

= What are the server requirements? =

WordPress 6.0 or later, PHP 8.1 or later. No additional server software or external services required. The answer engine runs entirely on your server.

= Is it compatible with multisite? =

Single-site only in the current version. Multisite support is not explicitly blocked but has not been tested.

== Screenshots ==

1. Overview dashboard with entity counts, REST endpoints, setup progress, and discovery health
2. Business Profile admin page
3. Setup Wizard — Detect step showing available data sources
4. AI Import — page picker, entity type selection, and extraction progress
5. llms.txt settings page with live preview and conflict detection
6. AI.txt settings page with global rules, agent-specific repeater, and live preview
7. Service edit screen with structured meta box field groups
8. Analytics dashboard — top questions, missing intents, and endpoint breakdown

== Changelog ==

= 1.8.0 =
* **Agent search** — Cloudflare Search for Agents-compatible `GET /.well-known/search` (Markdown default, JSON via `Accept`) and REST `/wp-json/ai-layer/v1/search`; ranked results from approved AI Layer entities and the answer engine; `X-AI-Layer: search` header; rate limits and analytics
* **agent:* discovery** — Four meta tags on front-end HTML and YAML front matter on `/ai-layer.md` and knowledge Markdown; suppressed when another handler owns `/.well-known/search`
* **Clash detection** — Self-probe on settings save and daily cron; Site Health test; admin notices on AI Layer screens; discovery advertises REST mirror when permalinks are plain or well-known is taken (e.g. Cloudflare Search for Agents)
* **Settings** — Enable agent search, default result limit (5), agent meta tags; optional WP post/page append below structured results (off by default)
* **Discovery** — manifest, llms.txt, OpenAPI, and well-known documents include search URLs when enabled

= 1.7.0 =
* **Agent discovery stack** — NLWeb-compatible `POST /ask` at `/ask` (plus REST `POST /wp-json/ai-layer/v1/ask`), `rel="nlweb"` discovery, MCP `ask-site` ability alias, hardened public MCP tools (read/ask only)
* **MCP ARD** — `/.well-known/ard.json`, `/.well-known/ai-catalog.json`, and `GET /wp-json/ai-layer/v1/mcp-server-card` for Lighthouse-style MCP discovery (requires WordPress 6.9+ Abilities API and MCP Adapter)
* **Agent skills** — `/.well-known/agent-skills/index.json` with generated `ask-this-business` SKILL.md
* **Content negotiation** — `Accept: text/markdown` on `/ai-layer` and `/ai-layer/knowledge` HTML URLs
* **llms.txt hygiene** — stronger defaults (H1, summary, links) for agent-readiness checks
* **WebMCP** — optional declarative form hints for a primary Action; experimental Content-Usage header toggle
* **Discovery** — manifest, well-known, robots, HTTP headers, and llms.txt updated with ask/ARD/skills URLs
* **Onboarding** — Setup Wizard Discovery step adds agent discovery checkboxes; Setup progress checklist tracks the new toggles; Help & Docs expanded in the admin

= 1.6.0 =
* **AI Import** — new admin page at AI Layer → AI Import; point the tool at any published page and AI extracts Services, FAQs, Locations, Proof & Trust, and Actions as drafts; step-by-step extraction with a live progress bar; persistent import jobs (24-hour retention); duplicate detection with skip counts in the UI; final automatic relationship-linking pass after all entity types are processed
* **Multi-provider AI support** — OpenAI (GPT-4o Mini, GPT-4.1 Mini, GPT-4o, GPT-4.1), Anthropic (Claude Haiku 4.5, Claude Sonnet 4.6, Claude Opus 4.7), and Google (Gemini 2.5 Flash, Gemini 2.5 Pro); configure API keys per provider in AI Import settings; GPT-4o Mini is the recommended default; API keys encrypted at rest in the database
* **Selective entity extraction** — choose which entity types to extract per import run; run again with only the types you want to top up; 20,000-character content limit per page for extraction requests
* **Relationship management tools** — three dedicated tools in the Relationships section: Resync All Relationships (non-AI, repairs missing inverse links, additive), Find New Relationships (AI-powered, additive), Rebuild All Relationships (AI-powered, authoritative — replaces all relationship data)
* **Relationship rules** — AI is instructed to link FAQs to services, proof to services and explicitly-named locations only, actions to services, and locations to services; strict prompt constraints prevent the AI from inventing location links when no place name appears in the proof text
* **Confirmation dialogs** — all three relationship management buttons require confirmation before proceeding; the Rebuild button includes a destructive-action warning
* **Onboarding** — activation redirect to Setup Wizard for first-time installs; improved admin menu order; discovery health panel on Overview
* **Security** — public REST and MCP reads exclude draft/private entities; REST rate limiting for anonymous traffic; authored Answer query patterns omitted from public REST responses; MCP write tools unified under `wpail_manage_content`
* **Settings** — endpoint cache TTL wired to discovery and REST response caching
* **Help & Docs** — in-plugin documentation for the answer engine pipeline and MCP tool names
* **Knowledge page** — `/ai-layer/knowledge` (HTML) and `/ai-layer/knowledge.md` (Markdown) publish your complete entity graph as crawlable page content; linked from llms.txt, `/.well-known/ai-layer`, manifest, robots.txt, and sitemap; optional noindex (on by default) prevents duplicate content in search results while keeping the export available for AI crawlers; toggle in Settings → AI Discovery

= 1.5.0 =
* **Manifest endpoint** — `GET /wp-json/ai-layer/v1/manifest` returns a semantic manifest: site info, all active entity endpoint URLs, discovery channel URLs, relationship capabilities, query capabilities, and authentication details
* **OpenAPI 3.1.0 specification** — `GET /wp-json/ai-layer/v1/openapi` generates a complete OpenAPI spec dynamically; covers all routes, parameters, and response schemas; import into any API client or AI coding assistant
* **robots.txt injection** — `AI-Layer:`, `AI-Layer-Manifest:`, and `AI-Layer-OpenAPI:` directives appended to the WordPress-generated `robots.txt` (toggle in Settings → AI Discovery)
* **HTTP discovery headers** — `Link: rel="service"`, `Link: rel="service-desc"`, and `X-AI-Layer` headers injected on every frontend response (toggle in Settings → AI Discovery)
* **`<head>` link tags expanded** — `rel="alternate"` pointing to the manifest and `rel="service-desc"` pointing to the OpenAPI spec added alongside existing tags; DataCatalog JSON-LD block added to `<head>`
* **`/ai-layer` HTML discovery page** — human-readable endpoint listing at `/ai-layer`; Markdown version at `/ai-layer.md` (toggle in Settings → AI Discovery)
* **`/ai-layer-sitemap.xml` XML sitemap** — XML sitemap listing all AI Layer endpoints; injected into Yoast SEO's sitemap index automatically when Yoast is active (toggle in Settings → AI Discovery)
* **llms.txt updated** — manifest and OpenAPI URLs added to the AI Layer Structured Endpoints section
* **Well-known document updated** — `manifest` and `openapi` keys added to `/.well-known/ai-layer`
* **Settings** — four new toggles in AI Discovery: robots.txt injection, HTTP discovery headers, /ai-layer page, AI Layer sitemap; all enabled by default
* **Setup Wizard** — four new checkboxes in the Discovery step for the same settings
* **`modified_at` on all entity endpoints** — Services, Locations, FAQs, Proof & Trust, Actions, and Answers now include a `modified_at` ISO 8601 UTC timestamp in every REST response; `null` for engine-assembled answers
* **Write audit log** — every create, update, and delete is recorded in `{prefix}wpail_audit_log`; recent entries visible on the Analytics page
* **Field length caps** — `text` capped at 2,000 chars, `textarea` at 50,000, analytics query text at 500, llms.txt custom intro at 1,000
* **Custom write capability** — all write endpoints now require `wpail_manage_content`; Administrators have it by default; grant to other roles via User Role Editor
* **Content policy signals** — `content_policy` key added to manifest and `.well-known/ai-layer` to guide agent consumers
* **`x-content-trust` OpenAPI extension** — user-authored string fields annotated in the OpenAPI spec

= 1.4.0 =
* **Analytics dashboard** — new AI Layer → Analytics admin page; tracks every GET request to `ai-layer/v1/*` endpoints automatically; no configuration required
* **Top questions** — ranked table of the most frequent query strings sent to the answer engine; shows ask count and per-query answer rate so you can see what AI systems are most interested in
* **Missing intents** — unanswered queries ranked by frequency with direct "Add FAQ" shortcut links; shows exactly where the answer engine is failing and what content to add next
* **Endpoint hit breakdown** — per-endpoint hit counts and relative share across all active endpoints (`answers`, `services`, `locations`, `faqs`, `proof`, `actions`, `profile`, `products`)
* **Period filtering** — all stats and tables switch between Last 7 days, Last 30 days, Last 90 days, and All time
* **Configurable data retention** — default 365 days; configurable in Settings → Data Management → Analytics retention; leave blank for unlimited; old records pruned automatically by WP-Cron each day; no IP addresses or personal data stored

= 1.3.0 =
* **Answer Console shortcode** — `[wpail_answer_console]` embeds the full answer engine query console on any page or post; visitors can ask natural language questions and see the full structured response (confidence, source, matched FAQ, actions, proof, raw JSON); no login required
* **Shared rendering layer** — admin test page and frontend shortcode share a single rendering class, eliminating duplicated markup and JS

= 1.2.0 =
* **MCP integration** — 33 WordPress Abilities registered under the `ai-layer/` namespace; the WordPress MCP Adapter plugin exposes them as MCP tools automatically; any MCP-compatible AI client can connect and fully manage AI Layer content; requires WordPress 6.9+ (Abilities API is in core) and the WordPress MCP Adapter plugin
* **MCP tools** — full CRUD for Services, Locations, FAQs, Proof & Trust, Actions, and Answers; read and partial-update for Business Profile; natural-language query via `ai-layer-query-answers`
* **Answers CRUD** — `POST /answers`, `GET /answers/{id}`, `PATCH /answers/{id}`, `DELETE /answers/{id}` added; `GET /answers` (no `?query`) now lists all authored Answers for management; five new MCP tools (`ai-layer-list-answers`, `ai-layer-get-answer`, `ai-layer-create-answer`, `ai-layer-update-answer`, `ai-layer-delete-answer`)
* **Write endpoints** — POST, PATCH, and DELETE added for all six entity CPTs via the REST API; authenticated with WordPress Application Passwords
* **Single-item GET** — `GET /faqs/{id}`, `GET /proof/{id}`, `GET /actions/{id}`, and `GET /answers/{id}` added
* **Authentication** — write endpoints use WordPress Application Passwords (HTTP Basic Auth); `wpail_manage_content` required; 401 for missing credentials, 403 for insufficient permissions
* **Relationship sync on write** — POST and PATCH maintain bidirectional relationships; DELETE cleans up all inverse references before removing the post
* **Partial updates** — PATCH and MCP update tools only change fields present in the request; omitted fields are untouched
* **Answer engine extracted** — `AnswerEngine` class shared by the REST endpoint and MCP ability
* **Application Password fix** — filters ensure Application Passwords work on non-SSL localhost without `WP_ENVIRONMENT_TYPE=local`

= 1.1.0 =
* **Setup Wizard** — revisitable wizard at AI Layer → Setup Wizard; auto-populates Business Profile from WordPress core, Yoast SEO, Rank Math, and WooCommerce; source priority system ensures the most authoritative source wins; explicit approval required before any data is written; new Discovery step to configure endpoint mode, link tags, llms.txt, and AI.txt in one place
* **Discovery & AI files** — new Endpoint discovery mode setting: `/.well-known/ai-layer` (recommended, default) or `llms.txt only`; in well-known mode llms.txt outputs a single pointer line; in llms.txt-only mode the well-known URL returns 404; both caches invalidated automatically when settings change
* **`/.well-known/ai-layer`** — machine-readable JSON discovery document listing all active endpoints and accepted parameters; always registered, no rewrite flush required
* **Discovery link tags** — `rel="ai-layer"` and `rel="llms-txt"` injected into every page `<head>` by default; toggle in Settings → AI Discovery; each tag only appears when its corresponding feature is active
* **AI.txt (Beta)** — new admin page at AI Layer → AI.txt; dynamic `/ai.txt` file with global crawling, training, and attribution controls; agent-specific rules repeater; live preview; conflict detection for physical files and plain permalinks
* **Products endpoint** — `GET /products` and `GET /products/{slug}`: live read-only proxy over WooCommerce product data with pagination and category filtering; no data duplication; gated behind a Settings toggle and WooCommerce active check; conditionally included in llms.txt and well-known document
* **Post Type Visibility** — Settings controls to make Services, Locations, FAQs, and Proof & Trust publicly accessible on the front-end with a configurable rewrite slug; permalink rules flushed automatically after save
* **Bidirectional relationships** — saving a relationship on one CPT (e.g. Service → Location) automatically writes the reverse relationship; no manual double-entry
* **Key Pages picker (llms.txt)** — replaced textarea with a Yoast-style page picker: predefined slots for About, Contact, Privacy, Terms, Blog, each with a searchable dropdown; custom pages repeater with Add/Remove
* **Field UX** — placeholders and contextual help text added to all admin fields across Business Profile and all six CPTs
* **Answers moved to free** — Answers CPT and `/answers` endpoint are now free features; Pro gating preserved in `Features::answers_enabled()` for future tiers

= 1.0.0 =
* Initial release
* Business Profile settings page
* Overview dashboard with live entity counts, endpoint table, and getting-started checklist
* Six CPTs: Services, Locations, FAQs, Proof & Trust, Actions, Answers
* REST API: `/profile`, `/services`, `/locations`, `/faqs`, `/proof`, `/actions`
* `/answers` endpoint — rules-based answer engine with service and location detection, confidence scoring, and proof attachment
* Organization and FAQPage schema.org JSON-LD output
* llms.txt support — dynamic virtual route at `/llms.txt` with conflict detection for physical files, plain permalinks, Yoast SEO, and Rank Math
* Yoast SEO and Rank Math schema conflict detection
* Freemius licensing infrastructure

== Upgrade Notice ==

= 1.8.0 =
Agent search at /.well-known/search. Save permalinks once after upgrade so the well-known route resolves.

= 1.7.0 =
Agent discovery: NLWeb /ask, MCP ARD catalog, agent skills index, and safer public MCP tools. Save permalinks once after upgrade so /ask and /.well-known/* routes resolve.

= 1.6.0 =
AI Import, knowledge page export at /ai-layer/knowledge, multi-provider AI support, improved onboarding, encrypted local API keys, and MCP permission alignment. Flush permalinks after upgrading if discovery or knowledge URLs 404.

= 1.5.0 =
Discovery channels enabled by default. Flush permalinks after upgrading (Settings → Permalinks → Save) so `/ai-layer`, `/ai-layer.md`, and `/ai-layer-sitemap.xml` resolve.

= 1.4.0 =
A new `wpail_analytics` database table is created automatically on first load. No data migration required. Visit AI Layer → Analytics to see endpoint and query data. Set a data retention period in Settings → Data Management if needed.

= 1.3.0 =
No data migration required. Use `[wpail_answer_console]` on any page to embed the answer engine console for site visitors.

= 1.1.0 =
New features require no data migration. The Setup Wizard Discovery step will help you configure endpoint discovery mode, llms.txt, and AI.txt if you have not already done so in Settings.
