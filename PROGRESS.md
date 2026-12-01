# Progress — Cokama Health Check

| Step | Status | Notes |
|------|--------|-------|
| 1 Repo setup | done | Composer, Strauss, symlink into www.iworks.new |
| 2 Plugin bootstrap | done | Main file, Plugin, uninstall, init boot |
| 3 Checks | done | 19 checks across server/WP/DB/disk |
| 4 Screens | done | Overview, Disk, Report, Tools + Site Health + WP-CLI |
| 5 readme.txt | done | wordpress.org format; contributor `littlegreenman` |
| 6 Tests | done | Unit 11 OK; Integration 5 OK; Plugin Check via CI |
| 7 Build and CI | done | Public core; PHP 8.3 quality + PHP 7.4 `php -l` on build |
| 8 GitHub | done | tag v1.0.0 |
| 9 Core 1.0.1 | done | DiskSummary lean scan; bump 1.0.1 |
| 10 Review 1.0.2 | done | DiskSummary tests, server-side results, PHP 7.4 lint job |
| 11 Release 1.0.3 | done | Contributor `littlegreenman`; tag v1.0.3 |
| 12 Release 1.1.0 | done | Core 1.1.0 assets/design; Playwright e2e; real screenshots |
| 13 Release 1.1.1 | done | Notices, disk UX, backup list, score colours, real screenshots; e2e green |
| 14 Release 1.1.2 | done | Backup false positives: ignore WP upgrade folders; exports Recommended |

## v1.1.2 notes (2026-11-26 Europe/Dublin)

- Requires tools-core 1.1.2 (`iworks_tools_backup_ignore_paths`, empty backup dirs skipped).
- `DeadWeightWebRootCheck`: Critical only for dumps/archives; Recommended for other backup-named files (e.g. Elementor JSON); never flag `upgrade` / `upgrade-temp-backup` or empty folders.

## v1.1.1 notes (2026-11-26 Europe/Dublin)

- Requires tools-core 1.1.1 (`wp-header-end`, Site Health badge, score bands, match lists).
- Disk toolbar: Scan again / Resume / Cancel by job mode; relative paths; Outside wp-content bar segment.
- Backup web-root check lists matches; 7-day stale disk scan falls back to shallow scan.
- Test-email failure copy no longer doubles the full stop.
- E2E cleans fixture data; screenshot pass runs a real full scan with examples deactivated.

## v1.1.0 notes (2026-11-26 Europe/Dublin)

- Consumes `iworksie/tools-core` 1.1.0 (symlink-safe `plugins_url` assets + polished UI).
- Screens adapted: empty state, accordion results, disk stat tiles + bar chart, monospace report, tools card.
- Tagline matches readme: "Read-only: never changes your site's settings, content or files."
- Playwright e2e in `tests/e2e/` with WP-CLI auth cookies; real screenshots in `.wordpress-org/` and `~/Downloads/iworks-health-check-screens/`.

## v1.2.19 notes (2026-11-29 Europe/Dublin)

- Requires tools-core 1.2.19 for the refreshed shared footer actions.
- Release version aligned to 1.2.19 across header, constant, Stable tag and changelog.

## 1.2.19 footer

- Pass site_page_url + service_line into shared core footer.

## 1.2.19 phpcs (2026-11-30 Europe/Dublin)

- PHP 8.3 quality: aligned Core::boot array arrows after site_page_url was added.

## v1.2.20 Cokama rename (2026-12-01 Europe/Dublin)

- Renamed to Cokama Health Check (`cokama-health-check`, `COKAMA_HC_`, `cokama_hc_`).
- Disk helpers use `WP_CONTENT_DIR`, `wp_upload_dir()`, `WP_PLUGIN_DIR`, `WPMU_PLUGIN_DIR`, `get_theme_root()`.
- Admin HTML echoed through `wp_kses()` with `UI::allowed_html()`.
- Custom-layout unit test for dirs outside the default content layout.
- Shared core 1.3.0 (`cokama/tools-core`).

## 2026-12-01 (Prompt 15 follow-up)

- Require tagged `cokama/tools-core` ^1.3 so CI can resolve the renamed core on GitHub main.
