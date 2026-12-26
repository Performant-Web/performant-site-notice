# SPEC: Performant Site Notice

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-site-notice` (free on WordPress.org: yes, checked 2026-12-25; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-25 |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-site-notice.md` |
| Prefix | `perfnotice_` (options, hooks); namespace `Performant\SiteNotice`; REST `performant-notice/v1` |

## 1. One-liner
One dismissible banner across your site for holiday hours or a shipping delay. No popup, timer, email capture or outside requests.

## 2. The problem and who has it
A shop or site needs to tell every visitor one thing for a while: closed over the holidays, shipping is late, a price change. They want it up in a minute, gone on its date, and not to slow the site, shift the page or break behind a cache.

| User | Job | How they judge it |
| --- | --- | --- |
| Site owner | Put one message on every page, with an end date | Visible on the real site in a minute; gone by itself after the date |
| Store owner | The same, but not on cart and checkout | The checkout stays clean |
| Developer or agency | A banner that works behind page caches and on any theme | No flash, no layout jump, no console errors |

## 3. Evidence: the pains we fix

Titles of first-page 1★ reviews for two plugins, read 2026-12-25 (bodies not read).

| # | Pain | Source | Our answer |
| --- | --- | --- | --- |
| P1 | "Not working anymore", "doesn't work", "Don't waste your time- doesn't show" | [WPFront reviews](https://wordpress.org/support/plugin/wpfront-notification-bar/reviews/?filter=1), [Simple Banner reviews](https://wordpress.org/support/plugin/simple-banner/reviews/?filter=1) | Printed in the page HTML on every theme, with a fallback when the theme lacks `wp_body_open` (F5); a "What visitors see" check is **later** (§7) |
| P2 | "Breaks AJAX" | [WPFront reviews](https://wordpress.org/support/plugin/wpfront-notification-bar/reviews/?filter=1) | Never touches AJAX, REST or admin requests (§6.6) |
| P3 | "Terrible for top-of-page promo bars" | same | The banner is in the page flow and its space is in the HTML, so nothing jumps (F4) |
| P4 | "Abandoned" | same | Small code, no outside service, so cheap to keep up (§10, §13) |
| P5 | "Security Concern: suspicious files found inside plugin folder" (claim not checked) | same | One small plugin, no bundled libraries or minified third-party files (§6.7) |
| P6 | "Only Works With Premium" (title only) | [Simple Banner reviews](https://wordpress.org/support/plugin/simple-banner/reviews/?filter=1) | The one banner, its dates and its rules are all free (§7) |

## 4. Competitors and our angle

Installs, dates and ratings from the WordPress.org API, 2026-12-25 (installs are lower bounds).

| Plugin | Active installs | Last updated | Rating | Falls short |
| --- | --- | --- | --- | --- |
| [My Sticky Bar](https://wordpress.org/plugins/mystickymenu/) | 100,000+ | 2026-12-23 | 4.9 (1,200) | Mainly a sticky-header and widget plugin with a bar; not read in detail |
| [Simple Banner](https://wordpress.org/plugins/simple-banner/) | 50,000+ | 2026-12-12 | 4.8 (45) | One review titled "Only Works With Premium"; not read in detail |
| [WPFront Notification Bar](https://wordpress.org/plugins/wpfront-notification-bar/) | 40,000+ | 2026-12-06 | 4.5 (131) | 17 of 131 ratings are 1–2★, with "not working anymore" and "abandoned" titles |
| [NotificationX](https://wordpress.org/plugins/notificationx/) | 30,000+ | 2026-12-23 | 4.8 (231) | A social-proof popup suite |
| [Announcer](https://wordpress.org/plugins/announcer/) | 10,000+ | 2026-12-06 | 4.8 (41) | Not read in detail |

**Our angle in one sentence:** one banner that costs almost nothing, never moves the page and works behind a cache.

**Parity with the closest competitor's free version.** The free features of WPFront Notification Bar and Simple Banner were **not read** (no network in this run). The rows below are what a bar needs. Their free versions are read before the WordPress.org submission, and any free feature missing from this table then becomes a row marked **decide** (§15.1). The v0.1 rows are already in §7 and do not wait for that reading.

| Their free version | Ours (v0.1 / later / not doing) | Where |
| --- | --- | --- |
| Message text with a link | v0.1 | F1 |
| Start and end dates | v0.1 | F2 |
| Dismiss button, remembered | v0.1 | F3 |
| Hide on cart and checkout (not checked) | v0.1 | F6 |
| Colours | v0.1: the theme's colours; own colours **later** | F7 |
| Several banners, rules per page or role | later (§7) | §7 |
| Popups, timers, email forms, sales notifications | not doing | §6.1 |

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head phrase (in the name) | site notice |
| Tags | notification bar, announcement bar, banner, site notice, top bar |
| Other phrases | holiday hours banner, shipping notice, announcement banner |

People type "notification bar" and "announcement bar"; the name was fixed by factory#889. Volumes not measured.

## 6. Must never
1. **Show an overlay, popup, timer or email form,** or anything that covers page content.
2. **Contact another site.** The front end makes no outside request; no third-party script, font or image host.
3. **Track views or clicks,** or store anything about a visitor on the server.
4. **Add admin notices,** menus beyond one submenu, or adverts (STANDARDS N1 to N3).
5. **Print unfiltered HTML.** The message allows only `a` (with `href`), `strong`, `em`.
6. **Touch AJAX, REST, cron, feeds, login, or any admin request.** The banner is added to front-end HTML pages only.
7. **Bundle other code.** No library, no minified third-party file in the plugin.
8. **Leave a stale banner** to a cache without a client-side guard: dates are checked in the visitor's browser too (F2).
9. **Do work on a page load with no active banner,** beyond reading one autoloaded option.

## 7. Scope
All free, one banner:

| Capability | In v0.1 |
| --- | --- |
| F1 One message with an optional link | yes |
| F2 Start and end dates | yes |
| F3 Dismiss, remembered until the message changes | yes |
| F4 No layout shift, cache-safe, no flash | yes |
| F5 Placement on `wp_body_open`, with a fallback | yes |
| F6 Hide on cart and checkout (WooCommerce), and on chosen pages | cart and checkout yes; chosen pages later |
| F7 Looks: theme colours, light and dark | yes |
| F8 Preview on the settings screen | yes |
| F9 Copy diagnostics (CORE C8) | yes |

- **F1:** a text box (plain text with bold, italic and links) and, optionally, a link address with its own label; the label is the whole banner's link. Maximum 300 characters.
- **F2:** start and end, each optional, in the site's time zone. Before start and after end, nothing shows. Rendered with the dates as UTC timestamps in the HTML so a cached page still hides itself (§9).
- **F3:** a close button on the banner. Dismissal is remembered by the visitor's browser for the banner's **version**, a short hash of message, link, start and end; a changed notice shows again. The storage choice is in §13 and §15.2.
- **F4:** the banner is an in-flow element at the top of `<body>`, not fixed and not positioned over content. A script in `<head>` runs before first paint and hides the banner if it is dismissed or outside its dates, so there is no flash and no jump.
- **F5:** printed on `wp_body_open`. If a theme never fires it, the banner is printed once at `wp_footer`, fixed to the bottom edge so it covers nothing at the top and moves nothing; the screen says so.
- **F6:** when WooCommerce is active, "Hide on cart and checkout" (default on) uses `is_cart()` and `is_checkout()`, which also work for the block cart and checkout.
- **F7:** background and text use the theme's colours through CSS variables with fallbacks (`--wp--preset--color--contrast` and `--base`), links inherit, and focus is visible. A visitor's dark mode needs nothing extra.
- **F9:** at the bottom of the settings screen, a read-only plain-text block (works without JavaScript; a Copy button appears when the clipboard is available) and the same facts in Site Health → Info: versions, the notice's state, message length (never its text), whether there is a link (never its address), placement, active plugins, and each detected problem (theme without `wp_body_open`; `WP_CACHE` on with a scheduled notice) with cause, fix and a Learn more link. Nothing is sent from the site.

**Not doing (v1), and why:** several banners, rules per page, role or date pattern (later; more than the basic job); own colours and fonts (later; the theme's are right by default); animation and sticky-while-scrolling (pushes the page or hides content); countdowns, popups and email capture (§6.1); view or click counts (§6.3); a block or shortcode (one site-wide banner is the product).

## 8. User flows and acceptance criteria
1. **Put up a notice**
   - [ ] Given no notice, when an administrator enters a message and saves, then a signed-out request for `/` and for any post contains the banner once, inside `<body>` before the page content.
   - [ ] Given an empty message, then nothing is printed and no style or script is added.
2. **Dates**
   - [ ] Given an end date in the past, then the banner is not in the HTML. Given an end date in the future, then it is.
   - [ ] Given a page cached before the end date and loaded after it, then the script hides the banner before first paint (a Playwright test with the clock set).
   - [ ] Given a start date in the future, then the banner is not shown (hidden by the script on a cached page).
   - [ ] Given a start after the end, then the screen refuses to save and says which field to change.
3. **Dismiss**
   - [ ] Given a banner, when a visitor closes it, then it is gone and stays gone on the next page of the visit.
   - [ ] Given a dismissed banner, when the owner edits the message, then it shows again.
   - [ ] Given a dismissed banner and a reload, then no frame shows the banner (screenshot of the first paint, or a layout-shift of 0).
4. **No layout shift**
   - [ ] Given a banner, then Cumulative Layout Shift attributable to it is 0 on the test page, with a dismissed and a not-dismissed visitor.
5. **Placement**
   - [ ] Given a classic theme without `wp_body_open`, then the banner is printed once at `wp_footer`, fixed to the bottom, and the settings screen says why.
   - [ ] Given a block theme and a classic theme with the hook, then it is printed once, at the top.
6. **WooCommerce**
   - [ ] Given WooCommerce and the default, then the cart and checkout (classic and block) have no banner and the shop does.
   - [ ] Given the option off, then the cart and checkout show it.
7. **Message safety**
   - [ ] Given `<script>`, `<img onerror>` or `javascript:` in the message or link, then the saved and the printed result contain none of them.
   - [ ] Given a link address without `http`, `https` or a site-relative path, then it is refused.
8. **Never touch other requests**
   - [ ] Given an admin page, a REST request, an AJAX request, a feed and `wp-login.php`, then none contains the banner.
9. **Not allowed, empty, multisite**
   - [ ] Without `manage_options`: no menu and the REST route answers 403.
   - [ ] On multisite, each site has its own notice and no network screen.

## 9. Design
- **Components** (CORE C2, C3, C4, C8 and `Lifecycle` excluded): `Notice` (the values and the version hash), `Message` (kses and length), `Schedule` (dates, in the site's zone and as UTC), `Rules` (where it shows: cart, checkout, request type), `Placement` (`wp_body_open` and the fallback), `Renderer` (the HTML), `Styles` (the CSS block), `EarlyScript` (the `<head>` script that hides it), `DismissScript` (the close button), `Settings` (the one option), `Admin\SettingsScreen`, `Admin\Preview`, `Rest`.
- **The HTML:** `<div class="perfnotice" role="region" aria-label="Notice" data-version="…" data-start="…" data-end="…">` with the message, an optional link and a `<button>` with an accessible name. The `EarlyScript`, inline in `<head>` at priority 1, reads the browser's storage and the two timestamps and sets a class on `<html>`; the CSS hides `.perfnotice` under that class. Both pieces are printed only when a banner is active, together under 1 KB of script and 1 KB of CSS.
- **Why print it always and hide it:** a page cache keeps whatever HTML it saw. Printing the banner and letting the browser hide it by date and by dismissal is the only way a cached page is right for every visitor. The server still leaves it out when the end date has passed at render time.
- **Known edge:** a cached page rendered *before* the start date has no banner (the server leaves it out) until the cache refreshes. Clearing known caches on save is **later**; the screen says "a page cache may keep the old page for a while".

| Stored | Where | Default | Removed on uninstall |
| --- | --- | --- | --- |
| Message, link, link label, start, end, hide-on-cart-checkout | one option `perfnotice_settings`, autoloaded, under 2 KB | no message | yes, unless "keep data" |
| The visitor's dismissal | the visitor's browser only (§13) | none | not on our side |

- **REST:** `GET/POST /settings`; `manage_options` with the REST nonce.
- **Hooks:** filter `perfnotice_show( $show )` (a developer can hide it on any request); filter `perfnotice_message( $html )` runs before kses; filter `perfnotice_allowed_html( $tags )` is not offered (the list is fixed).
- **Admin:** Settings → Site Notice. Fields in the order of F1, F2, F6, a preview, and a line saying whether the theme fires `wp_body_open`. States: saved, save failed (nothing changed), date error.

| Component | Flows (§8) | Roles |
| --- | --- | --- |
| `Notice`, `Message`, `Renderer`, `Styles` | 1, 7 | administrator, signed out |
| `Schedule`, `EarlyScript` | 2, 3, 4 | signed out |
| `DismissScript` | 3, 4 | signed out |
| `Placement`, `Rules` | 5, 6, 8 | signed out, administrator |
| `Settings`, `SettingsScreen`, `Preview`, `Rest` | 1, 2, 7, 9 | administrator, editor |

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front end, no active banner | +0 queries, 0 bytes of our code (PR gate) | QUALITY.md §5 |
| Front end, banner active | +0 queries beyond the one autoloaded option, at most 1 KB of script and 1 KB of CSS (inline, no extra request), layout shift 0 | PHPUnit and Playwright |
| Our admin screen | at most 5 queries of our own | PHPUnit |
| Background work | none | none |

## 11. Compatibility
- Versions: factory `research/PRODUCTION_PROFILE.md` floors and matrix; single and multisite (per site).
- Alongside: WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed Cache and WP Fastest Cache (page caches, flow 2); a consent-bar plugin and a sticky-header theme (the banner is in flow, so it never covers them; the test page checks both); Elementor installed.
- Classic and block themes, with and without `wp_body_open`. No block, shortcode or widget.
- WooCommerce: HPOS irrelevant; classic and block cart and checkout (F6).

## 12. Tests that prove it

| Pain or flow | Test | Passes when |
| --- | --- | --- |
| Flows 1, 2 | `tests/phpunit/RendererTest.php`, `tests/e2e/notice.spec.ts` | HTML as in §8 |
| P1, flow 2 | `tests/e2e/cached-page.spec.ts` | A saved copy of the page, loaded after the end date, shows no banner at first paint |
| Flow 3 | `tests/e2e/dismiss.spec.ts` | Gone, stays gone, returns when the message changes |
| P3, flow 4 | `tests/e2e/layout-shift.spec.ts` | Shift attributable to the banner is 0 |
| P1, flow 5 | `tests/phpunit/PlacementTest.php` | Printed once, at the right hook, with and without `wp_body_open` |
| Flow 6 | `tests/e2e/woocommerce.spec.ts` | Absent on classic and block cart and checkout |
| §6.5, flow 7 | `tests/phpunit/MessageTest.php` | The payload list yields none of the removed markup |
| P2, §6.6, flow 8 | `tests/phpunit/RequestTypesTest.php` | Absent on each request type |
| §6.2, §6.3 | `tests/e2e/no-third-party.spec.ts` | Every request goes to the site itself; no storage write on view, only on dismiss |
| §6.4, §6.7 | `tests/phpunit/NoAdvertsTest.php` | One submenu, no notice outside our screen; the plugin folder has no third-party files |
| §6.9, §10 | the front-end query budget in `bin/check` | +0 |
| Flow 9 | `tests/phpunit/CapabilityTest.php` | 403 and no menu |

Edge cases: a message of 300 characters and one of 301; a right-to-left site; a link with a query string and a fragment; the site's time zone on the day of daylight-saving change; dates at the exact minute; a visitor with storage turned off (the banner shows every page and the close button still hides it for that page); keyboard only and axe in light and dark.

## 13. Privacy, security and outside connections
- **Outside connections: none.**
- **No personal data is stored by us,** no exporter or eraser. The dismissal is one value in the visitor's own browser, holding only the banner's version. It is written only when the visitor presses close, so it is something the visitor asked for.
- **Storage choice (pending a legal check, §15.2):** v0.1 writes to `sessionStorage` (gone when the tab closes), which sets no cookie and keeps nothing beyond the visit. Moving to `localStorage` (remembered for return visits) is a one-line change in one component and waits for the legal answer. The readme says which is in use.
- Capability `manage_options` and a nonce on the screen and REST. The message goes through `wp_kses` with `a[href]`, `strong`, `em`, on save and again on output. Link addresses go through `esc_url` with the protocols `http` and `https`. The inline script carries only escaped numbers and strings.

## 14. Install, upgrade, deactivate, uninstall
Activation changes nothing for visitors. Deactivation removes the banner at once; settings kept. Uninstall removes the option unless "keep data" is ticked. Upgrade: the option has a version; a changed storage choice changes the dismissal key's name, so visitors see the banner once more, which the changelog says.

## 15. Open questions
1. **Parity (resolved, lead, 2026-12-25):** the free versions of WPFront and Simple Banner are read before the WordPress.org submission, not before the build issues. Any free feature not in §4 becomes a row marked **decide**, each with a recommendation, and gets its own `needs-human` issue. §4's first column is filled then, with the date read and source URL in §16. The table stands for v0.1 until then.
2. **Dismissal storage:** whether `localStorage` dismissal needs a notice in the EU is not answered; a legal check decides. (Before release; v0.1 ships session-only until answered.)
3. **Cache clear on save:** the documented clear-cache function of each cache in §11 and its first version. (The developer, in that issue; a cache without one is dropped.)
4. **Fallback at the bottom:** whether a bottom bar on themes without `wp_body_open` collides with common consent bars. (The developer, on the test page.)

## 16. Sources
- Installs, ratings, dates: https://api.wordpress.org/plugins/info/1.2/ (searches "site notice bar", "announcement bar", "notification bar"), 2026-12-25.
- Review titles: https://wordpress.org/support/plugin/wpfront-notification-bar/reviews/?filter=1 and https://wordpress.org/support/plugin/simple-banner/reviews/?filter=1, 2026-12-25.
- `wp_body_open`: https://developer.wordpress.org/reference/hooks/wp_body_open/
