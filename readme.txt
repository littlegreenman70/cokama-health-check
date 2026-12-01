=== Cokama Health Check ===
Contributors: littlegreenman
Tags: health check, site health, diagnostics, disk space, performance
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.20
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only site health checks with plain-English fixes, disk/dead-weight finder and a shareable report.

== Description ==

Cokama Health Check is the safe, read-only alternative to heavy troubleshooting plugins.

**Read-only: this plugin never changes your site's settings, content or files.** (It only stores its own check results, which are removed when you delete the plugin.) There is no troubleshooting mode, no file deletion, and no settings that alter behaviour.

It checks your server, WordPress, database and disk space, then explains each finding in plain English with:

* Why it matters
* How to fix it

Status language matches WordPress Site Health: Good, Recommended, and Critical.

Extra capabilities beyond core Site Health:

* Disk usage and dead-weight finder (old backups, caches, `.git`, `node_modules`, logs, archives)
* Database and autoload sizes
* Cron health
* PHP limits explained
* Copy / download a Markdown report for your developer

Privacy: this plugin makes no external requests and collects no data. It only reads local WordPress, PHP and filesystem information.

Need a custom plugin? iWorks Ireland builds them: https://cokama.com/contact-us

== Installation ==

1. Upload the `cokama-health-check` folder to `/wp-content/plugins/`, or install the zip via Plugins → Add New.
2. Activate the plugin through the Plugins screen.
3. Open **Cokama Tools → Health Check**.

== Frequently Asked Questions ==

= Can it break my site? =

No. It is strictly read-only. It never switches themes, disables plugins, deletes files, or changes settings.

= Does it delete files or database rows? =

No. The disk scan only lists candidates. Cleaning is always left to you and your developer after a backup.

= How is this different from WordPress Site Health? =

It adds disk/dead-weight scanning, autoload and table size detail, cron overdue detection, plain-English fixes on every finding, and a shareable report, while staying read-only.

= Does it send data anywhere? =

No. It makes no external HTTP requests and collects no analytics.

== Screenshots ==

1. Overview with score summary and grouped results.
2. Disk & dead weight scan with progress and findings.
3. Shareable Markdown report (copy / download).
4. Tools tab with test email.
5. Checks also appear under Tools → Site Health.

== Changelog ==

= 1.2.20 =
* Renamed to Cokama Health Check. Improved file path handling and output escaping.
* Plugin links now point to cokama.com.

= 1.2.19 =
* Version set to 1.2.19 for wordpress.org submission.
* Updated shared core to 1.2.19 for the refreshed footer actions.
* Backup warning no longer flags WordPress's own upgrade folder; exports are Recommended, real dumps stay Critical.

= 1.1.2 =
* Backup warning no longer flags WordPress's own upgrade folder; exports are Recommended, real dumps stay Critical.

= 1.1.1 =
* Admin notices no longer break the header; clearer disk results; backup warning lists the files.

= 1.1.0 =
* Fixed styles not loading on some installs; refreshed design.

= 1.0.3 =
* Readme contributor updated.

= 1.0.2 =
* Disk summary updated for the lighter scanner; results are now recorded server-side.

= 1.0.1 =
* Updated shared core to 1.0.1: faster, lighter disk scan.

= 1.0.0 =
* Initial release: server, WordPress, database and disk checks, report, test email, Site Health bridge, WP-CLI.

== Upgrade Notice ==

= 1.2.20 =
Renamed to Cokama Health Check. Improved file path handling and output escaping. Plugin links now point to cokama.com.

= 1.2.19 =
Updated shared core footer actions and kept the backup false-positive fix.

= 1.1.1 =
Admin notices no longer break the header; clearer disk results; backup warning lists the files.

= 1.1.0 =
Fixed styles not loading on some installs; refreshed design.

= 1.0.3 =
Readme contributor updated.

= 1.0.2 =
Disk summary and server-side result caching improvements.

= 1.0.1 =
Updated shared core to 1.0.1 for a faster, lighter disk scan.

= 1.0.0 =
Initial release.

Cokama plugins are made by iWorks Ireland: https://cokama.com/tools/
