# Publication checks in the Civis Media control room

The existing hub dashboard now reads an edition-level snapshot. Sign in as a hub editor or administrator, open Dashboard and find Paper health. Start with Needs review only. Open a paper name to inspect the public links, timezone, link checks, subscribers and newsletter date. The outreach filter finds missing share or advertising links and native papers with no recorded social confirmation in seven days.

## Operation

- Use the normal merged release and VPS upgrade procedure. There is no schema migration or new dependency. Keep the existing five-minute hub watch entry. Check it with `PP_SITE=civismedia php cron/run.php watch` on the server. The existing watch may email its configured operations recipient about infrastructure problems.
- Each run checks up to five of the oldest editions with a 45-second batch budget. The first pass over 45 editions takes at least nine runs. No new outbound calls happen during a dashboard request. Public checks only read same-host HTTPS URLs using the existing pinned transport, no redirects, bounded response sizes and no sign-in. Register the final canonical hostname, including www when required. A slow endpoint, unsupported CDN or challenge page needs verification from another network.
- The hub setting `paper_watch` holds one latest observation per edition. There is no article body, cookie or history in the cache. Observations older than two hours are flagged. When the watch has never run, missing rows say Awaiting check. A missed publication appears on the dashboard separately from infrastructure alerts and does not trigger mail.
- The check compares the newest dated RSS item with the visible lead and, on native papers, the publication timestamp in the shared database. A scheduled or draft item does not count. The 24-hour RSS count is limited to the visible sample. Generic indexing checks read markup, robots.txt and sitemap XML. A noindex marker may be deliberate. Verify actual indexing in Search Console and cards on the relevant platform.
- The two complete seven-day session totals use existing site_metrics_daily rows and the network clock. Fewer than 14 daily observations produce no estimate. A zero baseline has no percentage. Social time is the newsroom's manual confirmation for an original story. It cannot verify a provider accepted the post. External papers have public checks only.

## Policy

The default deadline is 26 hours since the last publication. An editor's lead has priority for the first 24 hours after the story's publication. Once that time passes, a newer eligible story takes priority. The placement record stays intact. The following optional site configuration uses ISO weekdays, a local hour and calendar exceptions. Apply a lead policy on both the paper and hub. Set lead_hours to 0 for deliberate indefinite leads. Replace the example dates with actual editorial agreements.

```php
'paper_watch_policy' => [
    'kermode-chronicle' => [
        'days' => [1,2,3,4,5], 'hour' => 17, 'skip' => ['2027-01-01'], 'lead_hours' => 24,
    ],
    'weekly-example' => ['hours' => 174, 'lead_hours' => 0],
],
```

Native papers come from the sites and domains tables. Additional public editions use `paper_watch_external` in the hub configuration. It replaces the external list, with one stable key per edition and a value of [name, canonical hostname, IANA timezone, homepage path, RSS path]. Use [] for native only. No public endpoint can set a probe target.

## Private executive dashboard

To refresh the optional read-only portfolio view, run the export under the same protected server account as the hub. Write to a temporary file outside the web root. On success replace the private build input and rebuild the dashboard. The export has public observations and labels only. It makes no network calls.

```sh
umask 077
PP_SITE=civismedia php tools/export-paper-health.php > "$PRIVATE_BUILD/data/paper_health.json.next" &&
  mv "$PRIVATE_BUILD/data/paper_health.json.next" "$PRIVATE_BUILD/data/paper_health.json"
```

## Acceptance and rollback

1. Run `php tests/paper-health.test.php` and the existing PHP suite. Check a fresh lead, expired pin, future story, holiday, stale watch and two markets sharing one story.
2. On the hub verify one large, small and French title, both Suomi editions and a separate US title. Compare each public link and date to the row. Inspect the dashboard as an editor and verify the panel is absent on a paper.
3. Open a French and an English story on mobile. Inspect one share row, its encoded canonical URL and an advertising inquiry from the front page. Confirm the selected publication on the hub form. Avoid sending a real inquiry during smoke tests.
4. Restore the prior release using the normal rollout rollback procedure if needed. No placement or indexing record is changed by this release. The previous code ignores the extra snapshot.
