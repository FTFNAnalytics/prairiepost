# CivisMedia control room and Canadian network

Read the [shared master plan](https://github.com/FTFNAnalytics/masterplan), [builder instructions](https://github.com/FTFNAnalytics/masterplan/blob/main/AGENTS.md) and [acceptance checks](https://github.com/FTFNAnalytics/masterplan/blob/main/CHECKS.md) first. AugurWell owns regulatory collection coordination, record history and the [evidence exchange contract](https://github.com/FTFNAnalytics/augurwell/tree/main/contracts/evidence-packet). Preserve local decisions and release controls.

Planning baseline · 2026-12-11 · Proposed work unless marked existing. This file coordinates work across tools. Read CLAUDE.md, applicable AGENTS.md, accepted decisions and the code on the target branch first. Keep deployment runbooks and credentials out of this file.

## How to coordinate changes

- Check open PRs and recent changes before taking a slice. Claim it in the issue or PR with the slice ID, tool, touched paths, dependencies and tests. Use small branches. Never overwrite another tool's work.
- Update only the owning plan in the implementing PR. Record evidence, migration compatibility, rollout flag and rollback. Distinguish merged, deployed and verified. Reconcile conflicting plans with the owner before changing contracts.
- The Canadian repo owns the control room plan until a dedicated CivisMedia repo exists. USMedia owns its publishing adapter. Pantheon owns private monitoring and briefs. Link across repos instead of duplicating plans. No cross-database writes. Client information must never flow into editorial suggestions, public pages or social posts.
- Start read-only. Version shared interfaces, test against fixtures and run old and new paths side by side before switching. Leave existing publishing available during rollback.

## Existing surfaces to preserve

Read PLAN-CIVIS.md, PLAN.md, admin/_layout.php, admin/index.php, admin/network-posts.php, admin/analytics.php, cron/analytics.php, app/google.php and admin/social.php. The hub already has bulk mapping, nightly Google imports, story gaps, AI drafts and browser-rendered brand cards. Check live configuration separately. Keep per-paper publishing and the hub's authorization checks intact.

## C1 · Registry and measurement first

Inventory each publication's stable ID, country, market, language, timezone, domains, canonical rules, GA4 and Search Console properties, consent settings, FollowR company and connected accounts. Report missing, stale, denied and partial separately from zero. Test one large paper, one small paper and one French paper before expanding.

Fix daily users being summed as period users. Query users for the chosen interval and label limits on network deduplication. Paginate the existing 5,000-row pulls, record source limits and replay late dates idempotently. Import query plus landing page separately from property totals. Retain channel, source/medium, campaign, landing sessions, engagement and newsletter conversions. Separate visits, pageviews, search clicks and first-party reads. Adopt US bot separation and count shared-story consumption at the serving paper. Verify against provider reports using matching periods and zones.

## C2 · One control room

Build a separate admin surface behind a flag, initially read-only. Suggested stack is Next.js, TypeScript, PostgreSQL and durable background workers. Keep existing editors accessible. Persist paper/group, region, language, topic, period and comparison across Overview, Audience, Opportunities, Newsroom, Social, Revenue and Operations. Default to seven complete local days against the previous seven. Show last sync and coverage on every panel.

Overview should surface changes, leading stories, exceptions and next actions. Drill from a sortable paper row into acquisition, engagement, individual articles and newsletter conversions without resetting filters. Link every generated claim to supporting rows. Provide accessible tables, keyboard controls and narrow-screen layouts.

## C3 · Reporting contract v1

Define a read-only, scoped, cursor-paginated export with schema version, stable network and paper IDs, UTC update time, local reporting day, source, completeness and tombstones. Require stable story ID, origin paper, serving paper, edition URL, canonical URL, language, published time, revision and topic IDs on story placements. Store daily metrics at their native grain. Keep source totals separate from dimensional rows. Test replay, corrections, unpublishing, syndicated URLs and two tenants with colliding local IDs.

Classify topics, entities, region, format and original versus syndicated coverage. Retain model version, confidence and editor overrides. Compare median views per article at equal article age, sample size, engagement and conversion against each paper's own baseline.

## C4 · Social desk

Use Calgary Dispatch for an initial FollowR connectivity test if authorized. Verify server-side MCP credentials, scopes, network support and quotas. Start draft-only. Map each paper explicitly to a company and allowed accounts. Reuse branded crops and headline cards, check image rights and alt text. Generate editable factual variants for each connected platform in the paper's language. Preview account, copy, media, local time and destination URL before explicit approval.

Queue approved variants with a unique key per placement, revision, account and scheduled slot. Save FollowR IDs, reconcile ambiguous timeouts before retry, surface failed targets and block outdated or withdrawn stories. One publisher per account. Add consistent UTM tags and join remote results to engaged sessions. Calendar filters include paper, platform, owner and delivery state. Test cancellation, duplicate jobs, clock changes and wrong-account rejection without posting live.

## C5 · Opportunities

Combine query growth, high impressions with weak CTR, near rankings, local gaps, seasonal demand, wire, government records and comparable papers. Search Console reflects observed visibility only. Group duplicates and check for existing coverage first. Start with weights of 25 demand, 20 local relevance, 15 growth, 15 search potential, 10 historical results, 10 gap and 5 source availability. Show missing inputs. Keep public-interest stories visible independently.

Each card needs links, dates, evidence, local angle, suggested update or new story, confidence, owner and actions to assign, dismiss or revisit. Measure accepted briefs and subsequent results. AugurWell delivers regulatory evidence independently to Pantheon. Only cleared public links may supplement research. Exclude newsroom drafts, reader records, client context and private analytics.

### AugurWell desk intake

Follow [NEWS](https://github.com/FTFNAnalytics/augurwell/blob/main/docs/ecosystem/08-civispress.md). Validate destination, public routing scope, eligibility and allowed access. Map delivery key to external_id. Enforce draft-only intake on the server even on wire desks and image upload. Reconcile returned draft IDs. Retries must yield the same receipt. Link corrections to assignments and flag affected editions. Never forward private receipts or auto-publish. Keep search demand separate from government evidence.

## C6 · Expansion and release

Add the [US adapter](https://github.com/FTFNAnalytics/USMedia/pull/234), government leads, launch checks, origin canonical controls, advertising yield, subscriber conversions and per-paper costs. Reconcile with verified revenue statements. Test off-switches and permissions before expanding. See [Pantheon brief requirements](https://github.com/FTFNAnalytics/pantheon/blob/main/codex.md). Do not migrate live papers as a prerequisite.
