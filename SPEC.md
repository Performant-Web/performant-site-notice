# SPEC: Performant Site Notice

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-site-notice` (free on WordPress.org: yes, checked 2026-12-25; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-28 |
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
| P1 | "Not working anymore", "doesn't work", "Don't waste your time- doesn't show" | [WPFront reviews](https://wordpress.org/support/plugin/wpfront-notification-bar/reviews/?filter=1), [Simple Banner reviews](https://wordpress.org/support/plugin/simple-banner/reviews/?filter=1) | Printed in the page HTML on every theme, with a fallback when the theme lacks `wp_body_open` (F5); a "What visitors see" check is **v0.2** (F12, §7) |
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
| Own colours (the "later" in the Colours row) | **v0.2** | F11 |
| Rules per page, the "chosen pages" part (the "later" in the rules row) | **v0.2**: hide on chosen pages | F10 |
| "What visitors see" check (P1) | **v0.2** | F12 |
| Clearing known page caches on save (§9 known edge) | **v0.2** | F13 |
| Several banners, rules per role or date pattern | not in v0.2; see §15.5 | none |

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
| F10 Hide on chosen pages (**v0.2**) | v0.2 |
| F11 Own colours and a system font (**v0.2**) | v0.2 |
| F12 "What visitors see" check (**v0.2**) | v0.2 |
| F13 Clear known page caches on save (**v0.2**) | v0.2 |

- **F1:** a text box (plain text with bold, italic and links) and, optionally, a link address with its own label; the label is the whole banner's link. Maximum 300 characters.
- **F2:** start and end, each optional, in the site's time zone. Before start and after end, nothing shows. Rendered with the dates as UTC timestamps in the HTML so a cached page still hides itself (§9).
- **F3:** a close button on the banner. Dismissal is remembered by the visitor's browser for the banner's **version**, a short hash of message, link, start and end; a changed notice shows again. The storage choice is in §13 and §15.2.
- **F4:** the banner is an in-flow element at the top of `<body>`, not fixed and not positioned over content. A script in `<head>` runs before first paint and hides the banner if it is dismissed or outside its dates, so there is no flash and no jump.
- **F5:** printed on `wp_body_open`. If a theme never fires it, the banner is printed once at `wp_footer`, fixed to the bottom edge so it covers nothing at the top and moves nothing; the screen says so.
- **F6:** when WooCommerce is active, "Hide on cart and checkout" (default on) uses `is_cart()` and `is_checkout()`, which also work for the block cart and checkout.
- **F7:** background and text use the theme's colours through CSS variables with fallbacks (`--wp--preset--color--contrast` and `--base`), links inherit, and focus is visible. A visitor's dark mode needs nothing extra.
- **F9:** at the bottom of the settings screen, a read-only plain-text block (works without JavaScript; a Copy button appears when the clipboard is available) and the same facts in Site Health → Info: versions, the notice's state, message length (never its text), whether there is a link (never its address), placement, active plugins, and each detected problem (theme without `wp_body_open`; the `WP_CACHE` constant on with a scheduled notice; the block says "WP_CACHE constant", never that a cache is running) with cause, fix and a Learn more link. Nothing is sent from the site.

**v0.2 features.** Each is marked **v0.2**, free, and fits §6. The v0.1 text above is unchanged.
- **F10 (v0.2): hide on chosen pages.** Next to the cart and checkout switch, a list of up to 20 pages, posts or the front page where the banner never shows. Stored as post IDs (and a flag for the front page) in the one option. A hidden page prints no banner, no style and no script, as on a page with no active banner (§6.9). Chosen pages are matched with `get_queried_object_id()` and `is_front_page()`, which are already known on a front-end request, so no query is added. A deleted or trashed page is dropped from the list when the screen is next saved, and the list shows it as "missing" until then.
- **F11 (v0.2): own colours and a system font.** Optional background colour, text colour and font. Colours are hex values (`#rgb` or `#rrggbb`) chosen with the core colour picker; the font is one of "theme's font" (default) or a fixed list of system stacks (serif, sans-serif, monospace); no font file, no font host (§6.2). They are printed as the same CSS variables F7 uses, so the banner's CSS stays one block. Both colours are required together: one alone is refused, because a half-set pair can be unreadable. The screen shows the contrast ratio and warns below 4.5:1; it does not refuse a low ratio, as the owner may mean it. Own colours apply in light and dark alike. "Back to the theme's colours" clears both.
- **F12 (v0.2): "What visitors see" check.** A button on the settings screen. The administrator's own browser requests the site's home page (and, optionally, one path on the same site typed in a box; never saved), without cookies, and reports in plain words: banner present once or not, inside `<body>` or at the bottom, hidden by its dates or not, and, if the page lacks it, the likely cause from F9's list (page cache keeps an old copy; hidden by F10 or F6; theme without `wp_body_open`). It runs only when the button is pressed. It makes no request from the server and none to another site; if the home address has a different origin from the admin, the browser cannot read it, and the screen says "this check cannot read your home page from here" with the manual steps.
- **F13 (v0.2): clear known page caches on save.** After a successful save, the plugin asks each known page cache to clear (the list is the caches in §11 whose documented clear function is confirmed in the build issue, §15.3; a cache without one is dropped) and always fires the action `perfnotice_saved`, so a developer can clear anything else. A checkbox "Clear page caches when I save" (default on) turns it off. It runs only on save, never on a page load.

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
10. **Hide on chosen pages (v0.2, F10)**
   - [ ] Given a chosen page, then a signed-out request for it has no banner, no style and no script, and any other page has the banner.
   - [ ] Given the front page chosen, then `/` has none and a post has it.
   - [ ] Given no pages chosen (empty), then the banner shows everywhere F6 allows.
   - [ ] Given 21 pages, then the screen refuses to save and says the limit is 20.
   - [ ] Given a chosen page that is then trashed, then the screen shows it as "missing" and the next save drops it; the banner still shows on other pages.
   - [ ] Without `manage_options`, the REST route refuses the list (403).
11. **Own colours and a system font (v0.2, F11)**
   - [ ] Given two valid colours, then the printed CSS holds exactly those values and nothing else the owner typed.
   - [ ] Given `red`, `url(x)` or `#12` as a colour, then it is refused and the screen names the field.
   - [ ] Given only one of the two colours, then the screen refuses to save and says to set both or neither.
   - [ ] Given a pair below 4.5:1, then the screen warns and still saves.
   - [ ] Given "Back to the theme's colours", then the stored colours are empty and the output is as in v0.1.
   - [ ] Given the banner with own colours, then layout shift is 0 and no request leaves the site (no font file is requested).
12. **"What visitors see" check (v0.2, F12)**
   - [ ] Given an active banner, when the button is pressed, then the screen says it is present once, and the only request is to the site's own home page.
   - [ ] Given an end date in the past, then the check says "hidden by its dates".
   - [ ] Given a home address on another origin, then the screen says it cannot read it and gives the manual steps (error state).
   - [ ] Given the page request fails (offline, 5xx), then the screen says so and states nothing about the banner.
   - [ ] Given the button is never pressed, then the screen makes no request.
13. **Clear caches on save (v0.2, F13)**
   - [ ] Given a known cache is active, when a save succeeds, then its clear function is called once; and given the checkbox off, it is not.
   - [ ] Given no known cache is active (empty), then nothing is called and the screen says no page cache was found.
   - [ ] Given a cache's clear function throws, then the save still succeeds and the screen says to clear the cache by hand (error state).
   - [ ] Given a failed save, then no cache is cleared.
   - [ ] Given any page load, then no clear function runs and `perfnotice_saved` is not fired.

## 9. Design
- **Components** (CORE C2, C3, C4, C8 and `Lifecycle` excluded): `Notice` (the values and the version hash), `Message` (kses and length), `Schedule` (dates, in the site's zone and as UTC), `Rules` (where it shows: cart, checkout, request type), `Placement` (`wp_body_open` and the fallback), `Renderer` (the HTML), `Styles` (the CSS block), `EarlyScript` (the `<head>` script that hides it), `DismissScript` (the close button), `Settings` (the one option), `Admin\SettingsScreen`, `Admin\Preview`, `Rest`.
- **The HTML:** `<div class="perfnotice" role="region" aria-label="Notice" data-version="…" data-start="…" data-end="…">` with the message, an optional link and a `<button>` with an accessible name. The `EarlyScript`, inline in `<head>` at priority 1, reads the browser's storage and the two timestamps and sets a class on `<html>`; the CSS hides `.perfnotice` under that class. Both pieces are printed only when a banner is active, together under 1 KB of script and 1 KB of CSS.
- **Why print it always and hide it:** a page cache keeps whatever HTML it saw. Printing the banner and letting the browser hide it by date and by dismissal is the only way a cached page is right for every visitor. The server still leaves it out when the end date has passed at render time.
- **Known edge:** a cached page rendered *before* the start date has no banner (the server leaves it out) until the cache refreshes. Clearing known caches on save is **later**; the screen says "a page cache may keep the old page for a while".

| Stored | Where | Default | Removed on uninstall |
| --- | --- | --- | --- |
| Message, link, link label, start, end, hide-on-cart-checkout, keep-data, the schema number (`schema`) | one option `perfnotice_settings`, autoloaded, under 2 KB | no message | yes, unless "keep data" |
| The visitor's dismissal | the visitor's browser only (§13) | none | not on our side |

- **REST:** `GET/POST /settings`; `manage_options` with the REST nonce.
- **Hooks:** filter `perfnotice_show( $show, $chosen )` (v0.2 adds `$chosen`; a developer can hide it on any request, never show it where §6.6 forbids); filter `perfnotice_message( $html )` runs before kses; action `perfnotice_loaded` fires once at boot (`Plugin::boot()`); filter `perfnotice_allowed_html( $tags )` is not offered (the list is fixed).
- **Admin:** Settings → Site Notice. Fields in the order of F1, F2, F6, a preview, and a line saying whether the theme's files call `wp_body_open` (read from the PHP files, comments ignored; a call added by a plugin is not seen, and the notice still prints through the `wp_footer` fallback). States: saved, save failed (nothing changed), date error.

**v0.2 design.** Continues §9; no v0.1 line above changes.
- **New components (v0.2):** `Colours` (hex check, the pair rule, the contrast ratio, the font list; F11), `PageList` (the chosen IDs, the 20 limit, the "missing" check; F10), `Admin\VisitorCheck` (the F12 button and its browser script, loaded on our screen only), `CacheClear` (the known-cache adapters and the `perfnotice_saved` action; F13). `Rules` also answers "is this a chosen page" using `PageList`; `Styles` prints the F11 variables; `Settings`, `SettingsScreen` and `Rest` carry the new fields.
- **Stored (v0.2):** in the same autoloaded option, `hide_pages` (up to 20 integers and a front-page flag), `bg`, `fg`, `font` (a key from the fixed list) and `clear_caches` (boolean). The option stays under 2 KB; the limit of 20 keeps it so (checked in a test). No personal data. Removed on uninstall with the option, as before; nothing new to uninstall.
- **Hooks (v0.2):** action `perfnotice_saved( $settings )`, fired once after a successful save; `perfnotice_show` also receives the chosen-pages result, so a developer can override it.
- **States:** F10: empty list, limit error, "missing" page, permission 403. F11: both-or-neither error, refused value, low-contrast warning. F12: not run, running, present, absent with cause, cannot read, request failed. F13: no cache found, cleared, could not clear. Each is text, not a colour alone.
- **The v0.1 schema** gets a new option version, with the new keys defaulting to empty/off/on as above, so an upgrade changes nothing a visitor sees until the owner sets something.

| Component | Flows (§8) | Roles |
| --- | --- | --- |
| `Notice`, `Message`, `Renderer`, `Styles` | 1, 7 | administrator, signed out |
| `Schedule`, `EarlyScript` | 2, 3, 4 | signed out |
| `DismissScript` | 3, 4 | signed out |
| `Placement`, `Rules` | 5, 6, 8 | signed out, administrator |
| `Settings`, `SettingsScreen`, `Preview`, `Rest` | 1, 2, 7, 9 | administrator, editor |
| `PageList`, `Rules` (v0.2) | 10 | signed out, administrator |
| `Colours`, `Styles` (v0.2) | 11 | signed out, administrator |
| `Admin\VisitorCheck` (v0.2) | 12 | administrator |
| `CacheClear` (v0.2) | 13 | administrator |

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front end, no active banner | +0 queries, 0 bytes of our code (PR gate) | QUALITY.md §5 |
| Front end, banner active | +0 queries beyond the one autoloaded option, at most 1 KB of script and 1 KB of CSS (inline, no extra request), layout shift 0 | PHPUnit and Playwright |
| Front end, v0.2 features (chosen pages, own colours) | +0 queries; the 1 KB script and 1 KB CSS limits still hold with own colours set; a chosen page prints 0 bytes of our code | PHPUnit, the front-end query budget in `bin/check`, and Playwright |
| Our admin screen | at most 5 queries of our own | PHPUnit |
| Our admin screen, v0.2 | still at most 5 of our own (the "missing" check reads the 20 IDs in one query); F12 sends nothing until pressed | PHPUnit |
| Save, v0.2 | cache clearing runs on save only, never on a page load | PHPUnit |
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
| Flow 10 (v0.2) | `tests/phpunit/PageListTest.php`, `tests/e2e/chosen-pages.spec.ts` | Absent on chosen pages, present elsewhere; limit, empty, missing and 403 states |
| Flow 11 (v0.2) | `tests/phpunit/ColoursTest.php`, `tests/e2e/colours.spec.ts` | Only valid hex in the CSS; pair rule; contrast warning; shift 0; no font request |
| Flow 12 (v0.2) | `tests/e2e/visitor-check.spec.ts` | Each state of the check; the only request is to the home page; none until pressed |
| §11, flow 13 | `tests/e2e/conflict.spec.ts` (nightly) | With each wordpress.org plugin of §11 active, a signed-out page has the banner once, in `<body>`; saving clears each cache |
| Flow 13 (v0.2) | `tests/phpunit/CacheClearTest.php` | Clear called once on a good save only; failure caught; none on page loads |
| §6.9, §10 (v0.2) | the front-end query budget in `bin/check` | +0 with chosen pages and colours set |

Edge cases (v0.2): a chosen page that is the posts page or the shop page; a front page set to a static page that is also chosen; colours `#FFF` and `#ffffff` (stored the same way); a pair of the same colour (ratio 1:1, warned); a home address with a port or a subfolder; the check against a page that redirects; a cache adapter that is active but returns nothing.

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
3. **Cache clear on save (settled, developer, 2026-12-27):** the clear call for each cache in §11, read from that cache's own source (or its documentation where the source is not public), and the first version that has it. A cache whose first version is not found is kept: each adapter in `src/CacheClear.php` checks at run time that its function (or `LSCWP_V`) exists, so an older version without it is reported as no page cache found. A cache is dropped only if it has no confirmed clear call.

   | Cache | Clear call (`src/CacheClear.php`) | Source file (version read) | First version with it |
   | --- | --- | --- | --- |
   | WP Super Cache | `wp_cache_clear_cache()` | `wp-super-cache/wp-cache-phase2.php` (3.1.7) | 0.9.8 |
   | W3 Total Cache | `w3tc_flush_all()` | `w3-total-cache/w3-total-cache-api.php` (2.11.1); in 0.9.4 at `inc/functions/plugin.php` | 0.9.4 |
   | WP Rocket | `rocket_clean_domain()` | Premium, not on WordPress.org, so no source was read. Documented at docs.wp-rocket.me (article 92) | First version not found: its source and changelog were not reachable from the build environment |
   | WP Fastest Cache | `wpfc_clear_all_cache( true )` | `wp-fastest-cache/wpFastestCache.php` (1.5.7) | 0.8.9.7 |
   | LiteSpeed Cache | `do_action( 'litespeed_purge_all' )`; found when `LSCWP_V` is defined | `litespeed-cache/litespeed-cache.php` defines `LSCWP_V`; `litespeed-cache/src/api.cls.php` adds `Purge::purge_all` to the action (7.9.5) | 3.6.4 for both |

   First versions were found by bisection over the WordPress.org version list (`api.wordpress.org/plugins/info/1.0/<slug>.json`), downloading each release zip and searching its PHP files. Presence was not checked in every version, so a version in between could differ. WP Rocket's version list is not on WordPress.org, so it is unchecked.
4. **Fallback at the bottom:** whether a bottom bar on themes without `wp_body_open` collides with common consent bars. (The developer, on the test page.)
5. **Not in v0.2, for Mike (v0.2 planning, 2026-12-26):** several banners, and rules per role or date pattern. They change the product from "one banner" (§1, §7) and the option's size and screen, and may belong in Pro (a free/Pro move, which only Mike decides). Recommendation: leave out of v0.2; decide with the first users' feedback.
6. **Not in v0.2, for Mike:** `localStorage` dismissal (§13, §15.2) waits for the legal check; recommendation: unchanged.
7. **Not in v0.2, for Mike:** the F13 list of caches depends on §15.3; no cache function is written in this SPEC because none has been read. Recommendation: the build issue reads each cache's documentation and keeps only the confirmed ones. (Now read: item 3, 2026-12-27.)
8. **F12 and a different home origin:** how many sites have the home address on another origin from the admin is unknown; the screen handles it by saying so (flow 12). A server-side loopback request was not chosen, as it can be blocked and is a request the site makes.

## 16. Sources
- Installs, ratings, dates: https://api.wordpress.org/plugins/info/1.2/ (searches "site notice bar", "announcement bar", "notification bar"), 2026-12-25.
- Review titles: https://wordpress.org/support/plugin/wpfront-notification-bar/reviews/?filter=1 and https://wordpress.org/support/plugin/simple-banner/reviews/?filter=1, 2026-12-25.
- `wp_body_open`: https://developer.wordpress.org/reference/hooks/wp_body_open/
