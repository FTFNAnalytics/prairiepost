# Taking reginarecord.ca live — deployment runbook (brand-complete launch)

Regina Record (slug `regina-record`, template `regina`) launches as
Regina's independent capital-city paper under the Living Skies Ledger
umbrella with **six inaugural service stories** (slugs prefixed `regina-`,
zero invented news).

Identity: Wascana Slate `#1A2B3C`, Queen City Crimson `#8C2332`, Tyndall
Stone `#C8B898`, Wascana Teal `#236B73`, Limestone Paper `#FAF8F4`, and
Stone Wash `#EFECE4`; the Wascana Dome & Civic Seal; Playfair Display +
Inter + Newsreader + IBM Plex Mono. ECCC weather block: Regina (`sk-32`).

## Owner gates BEFORE launch
1. Confirm registered domains: `reginarecord.ca` and/or `reginarecord.com`.
2. DNS apex and `www` A/AAAA records → `168.231.74.70`.

## Launch sequence
1. Ensure release tree contains `assets/sites/regina-record/`, `assets/css/regina.css`, and `app/views/front-regina.php`.
2. Generate nginx block:
   `bash "$REL/tools/vps/make-vhost.sh" "$REL" "$SOCKET" reginarecord.ca www.reginarecord.ca`
3. Run certbot for TLS across both address families.
4. Seed idempotently:
   `cd "$REL" && PP_SITE=regina-record php tools/seed-launch.php`
5. Verify HTTP 200, `<title>` contains "Regina Record", body class `t-regina`, `/assets/css/regina.css`, six inaugural stories, `/desk/politics` 200, `noindex` present, `/admin/` branded login, and two sister papers intact.
