# Taking livingskiesledger.ca live — deployment runbook (brand-complete launch)

Living Skies Ledger (slug `living-skies-ledger`, template `livingskies`)
launches as Saskatchewan's province-wide paper with **six inaugural
service stories** (slugs prefixed `lsl-`, zero invented news).

Identity: Cypress Green `#0A4A2E`, Harvest Gold `#D49B1A`, Big Sky Cobalt
`#1E568A`, Western Red Lily `#9E2A2B`, Linen Cloud `#F8F7F2`, and Wheat
Wash `#F2ECD9`; the Saskatchewan Horizon Seal (two-thirds sky, one-third
grid-road prairie); Source Serif 4 + Source Sans 3 + IBM Plex Mono.
ECCC weather block: Saskatoon (`sk-40`).

## Owner gates BEFORE launch
1. Confirm registered domains: `livingskiesledger.ca` and/or `livingskiesledger.com`.
2. DNS apex and `www` A/AAAA records → `168.231.74.70`.

## Launch sequence
1. Ensure release tree contains `assets/sites/living-skies-ledger/`, `assets/css/livingskies.css`, and `app/views/front-livingskies.php`.
2. Generate nginx block:
   `bash "$REL/tools/vps/make-vhost.sh" "$REL" "$SOCKET" livingskiesledger.ca www.livingskiesledger.ca`
3. Run certbot for TLS across both address families.
4. Seed idempotently:
   `cd "$REL" && PP_SITE=living-skies-ledger php tools/seed-launch.php`
5. Verify HTTP 200, `<title>` contains "Living Skies Ledger", body class `t-livingskies`, `/assets/css/livingskies.css`, six inaugural stories, `/desk/agriculture` 200, `noindex` present, `/admin/` branded login, and two sister papers intact.
