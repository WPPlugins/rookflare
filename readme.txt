=== Rookflare ===
Contributors: rookflare
Tags: monitoring, visual regression, updates, screenshots, uptime
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Checks your site with Rookflare after WordPress updates core, plugins or themes, so a broken page is caught right away.

== Description ==

Updates are the moment a working site is most likely to break: a plugin update moves a button, a theme update hides the cart, a core update breaks a form.

Rookflare monitors your pages: it takes desktop and mobile screenshots, compares them with the version you approved, checks for errors and alerts you when something breaks. This plugin starts a Rookflare check when WordPress finishes an update, instead of waiting for the next scheduled check.

* Starts a check after core, plugin and theme updates, from the admin, auto-updates or WP-CLI.
* Updates that finish close together start one check, about 15 minutes after the last one (at most an hour after the first).
* Shows the last check, its result (for example "No problems on 12 pages" or "1 page has problems · 2 pages need review"), today's checks and a link to the results in Rookflare.
* "Test connection" checks your token without using a check.

The plugin only starts checks. Screenshots, comparisons and alerts happen in your Rookflare account. In Rookflare a check is called a scan; they are the same thing.

= Requirements =

* A Rookflare account and a website added in it. Every plan and the free trial include deploy hooks; checks started by updates count toward the same daily allowance as "Scan now" in Rookflare.
* WP-Cron. If your site sets DISABLE_WP_CRON, run wp-cron.php from a system cron job, or checks are sent late.

== Installation ==

1. Install and activate the plugin.
2. In Rookflare, open your website, then the Settings tab, and create a deploy hook under Scan after deploy. Copy the token.
3. In WordPress, open Settings → Rookflare, paste the token and save.
4. Click "Test connection". The card shows the website name when the token works.

The token is saved in this site's options (never autoloaded). To keep it out of the database, set it in wp-config.php instead: `define( 'ROOKFLARE_DEPLOY_TOKEN', 'pgd_…' );`

== Frequently Asked Questions ==

= What is the token for? =

It only starts checks of one website in your Rookflare account and reads a short summary of that website's latest check (the newest one, or the one a check request just started): its status and how many pages have problems, need review or could not be checked. It cannot read the rest of your account, change settings or read pages or screenshots. You can rotate or revoke it in Rookflare at any time; "Disconnect" removes it from WordPress.

= Does it slow down my site? =

No. Nothing runs for visitors. After an update, the plugin saves a short note and sends one request from WP-Cron later.

= What if my daily checks are used up? =

Rookflare answers that the limit is reached. The plugin tries once more after the limit resets and then waits for the next update. A network error or a busy server gets the same single retry; it never loops.

= Does it work on multisite? =

Yes. Each site connects on its own, with the token of its own website in Rookflare. Updates run from Network Admin are recorded for the main site.

== External services ==

This plugin connects to the Rookflare service (https://rookflare.com/), operated by Rookflare, to start website checks and show their result. Nothing is sent until you save a token.

* When: after WordPress finishes an update of a kind you chose (sent from WP-Cron about 15 minutes later, with at most one retry), when you save a new token or click "Test connection" or "Check now", and when you open Settings → Rookflare: at most every 5 minutes, every minute while a check runs.
* Where: https://app.rookflare.com/api/webhooks/deploy
* What: your deploy token in the Authorization header; the header `X-Rookflare-Source: wordpress_plugin`, so Rookflare shows that the check came from this plugin; for checks a short reference of what was updated, made of the slugs and new version numbers of the updated plugins, themes or core (for example `wp:woocommerce@9.4.1+core@6.7.1`), or `wp:manual-` and the time for "Check now"; the plugin and WordPress version in the User-Agent. "Test connection" and opening the settings screen send no reference and start no check.
* What comes back: the website's name and address in Rookflare, a link to its results, today's checks and a count-only summary of the website's latest check (when testing, the newest one; when starting a check, that check): its status, when it started and finished, and how many pages were checked, have problems, need review or could not be checked. No page addresses, content or screenshots.
* Not sent: page content, posts, users, emails or visitor data. Like any web request, it shows Rookflare your server's IP address.

Terms of service: https://rookflare.com/terms-of-service/
Privacy policy: https://rookflare.com/privacy-policy/

== Screenshots ==

1. The Rookflare settings page: your deploy token, which updates start a check, and the status card with the latest result and the checks left today.

== Changelog ==

= 1.0.0 =
* First release.
