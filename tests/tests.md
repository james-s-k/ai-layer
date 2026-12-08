0. One-time setup before testing
Settings → Permalinks → Save (flushes rewrites for /ask, /.well-known/*, /ai-layer, etc.).
Minimal content: business profile + at least one Service, FAQ, and Action (Setup Wizard / Overview checklist tracks this).
Pick a query you know matches (e.g. a Service keyword or FAQ title) — reuse it across answer, search, and /ask.
1. Fast regression (≈1 min)
From the plugin directory:

composer install && composer test
Covers formatter/meta/MCP meta/llms/WP page append logic — not live HTTP.

2. Admin smoke (≈5 min)
Where	What to confirm
AI Layer → Overview
**Agent discovery** sidebar: HTTP table matches enabled features (6 rows when all on); Yoast/llms conflicts once only; **Re-run checks** refreshes; **Also:** line matches optional toggles (AI.txt, /ask, skills, noindex). REST reference collapsed by default; manifest/API docs links work.
Setup Wizard → Manual checklist
Discovery items (MCP, NLWeb, skills, etc.) show complete when enabled
Tools → Site Health → Status
“AI Layer agent search endpoint” — good / REST mirror / clash messaging. If HTTP self-check times out on MAMP, re-run after plugin update (inline probe) or open `/.well-known/search?q=ai-layer-check` in the browser.
“AI Layer discovery endpoints” — manifest, llms.txt (if on), well-known (if mode), knowledge (if on); llms physical-file / plain-permalink conflicts show as critical when llms enabled.
AI Layer → Answer Engine Test
Same query returns a real answer (core engine)
AI Layer → Help
Open each linked URL (manifest, /ai-layer, search, ARD, skills)
If ConflictDetector shows conflicts on Overview, fix those before trusting well-known URLs.

3. HTTP checklist (≈20–30 min)
Set BASE to your site root (e.g. http://localhost:8888/local-2026).

Single source of truth

curl -sS "$BASE/wp-json/ai-layer/v1/manifest" | jq .
Enabled features should appear in the manifest (search URL, ask, skills, MCP card, etc.).

Core API (unchanged but worth one ping)

curl -sS "$BASE/wp-json/ai-layer/v1/profile" | jq .
curl -sS "$BASE/wp-json/ai-layer/v1/answers?query=YOUR_QUERY" | jq .
Agent search (1.8)

# Use advertised URL from Overview or manifest (well-known vs REST mirror)
curl -sS "$BASE/.well-known/search?q=YOUR_QUERY" -D -
curl -sS -H "Accept: application/json" "$BASE/.well-known/search?q=YOUR_QUERY" | jq .
curl -sS "$BASE/wp-json/ai-layer/v1/search?q=YOUR_QUERY" | jq .
Expect structured hits (services/FAQs/answers), 200, and sensible scores. With WP pages append off, no type: post|page unless you turn that setting on and re-test.

agent:* meta — view source on /ai-layer and /ai-layer/knowledge for agent:search (and related) when meta is enabled and there’s no well-known clash.

NLWeb /ask (1.7)

curl -sS -X POST "$BASE/ask" \
  -H "Content-Type: application/json" \
  -d '{"query":"YOUR_QUERY"}' | jq .
curl -sS -X POST "$BASE/wp-json/ai-layer/v1/ask" \
  -H "Content-Type: application/json" \
  -d '{"query":"YOUR_QUERY"}' | jq .
Responses should resemble the answer engine (same query as Answer Test).

Agent skills

curl -sS "$BASE/.well-known/agent-skills/index.json" | jq .
curl -sS "$BASE/.well-known/agent-skills/ask-this-business/SKILL.md" | head
MCP (only with Adapter active + settings on)

curl -sS "$BASE/.well-known/ard.json" | jq .
curl -sS "$BASE/wp-json/ai-layer/v1/mcp-server-card" | jq .
# Adapter endpoint (from Help page):
curl -sS "$BASE/wp-json/mcp/mcp-adapter-default-server" | head
Discovery plumbing

curl -sS "$BASE/ai-layer" and $BASE/ai-layer.md (or Accept: text/markdown on HTML URL).
curl -sS "$BASE/llms.txt" — search + knowledge links when enabled.
Frontend home: View source — rel="service", rel="nlweb", discovery links if toggles are on.
Response headers: Link, X-AI-Layer (if HTTP discovery headers enabled).
Optional toggles (separate pass)

Turn WebMCP on + set Action ID → inspect that form’s HTML for hints.
Turn Content-Usage on → check response headers on a frontend request.
Turn include WP posts/pages on → search again and confirm lower-scored post/page rows after structured results.
4. What I would not rely on alone
Unit tests — no full REST/rewrite integration.
Clicking “View” on /ask in browser — POST endpoint; use curl or a REST client.
MCP host clients — validate with curl + Site Health first; then one real MCP client if you ship MCP.
5. If you want this repeatable
Reasonable next steps (say if you want them built in-repo):

A bin/smoke.sh that reads WP_HOME from env and runs the curl suite with pass/fail.
A PHPUnit integration bootstrap against your MAMP URL (slower, closer to CI).