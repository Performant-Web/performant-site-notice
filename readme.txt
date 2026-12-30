=== Performant Site Notice ===
Contributors: performantweb
Tags: notification bar, announcement bar, banner, site notice, top bar
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One dismissible banner across your site for holiday hours or a shipping delay. No popup, timer, email capture or outside requests.

== Description ==

Show one short notice across the top of your site: holiday hours, a shipping delay, a closed shop. Visitors can close it.

What it does:

* One message, with bold, italic and an optional link.
* Start and end dates, in your site's time zone.
* A close button; a closed notice stays closed for the rest of that visit, and shows again once you change it.
* No layout shift and no flash: the notice's space is part of the page.
* Shows on every theme, with a fallback when a theme lacks wp_body_open.
* Hides itself on the WooCommerce cart and checkout, unless you turn that off.
* Hides on chosen pages (up to 20), or on the front page.
* Uses your theme's colours, in light and dark, or your own background and text colours and a system font (both colours or neither; a low-contrast warning; no font is downloaded).
* A "What visitors see" check: loads a page of your site in your browser, without your login, only when you press it; it reads only your own site.
* Clears page caches on save: only the caches it knows, and another cache can be cleared through the perfnotice_saved action.
* A preview of the saved notice on the settings screen.
* Copy diagnostics: a plain-text block for support requests.

What it never does:

* No popup, timer or email form.
* No outside request, script or font.
* No tracking of views or clicks.
* Nothing added to AJAX, REST, cron, feeds, login or admin pages.

Works behind page caches. The notice is printed in the page with its dates, and the visitor's browser hides it outside those dates. A cached copy can still show an old message, or no notice, until the cache refreshes: clear your page cache after you save (see the FAQ).

== Frequently Asked Questions ==

= How long is a closed notice remembered? =

For the rest of the visit, in the visitor's own browser tab (sessionStorage). A new tab or a new visit shows it again. Editing the notice shows it again to everyone.

= How do I hide the notice on some pages? =

On the settings screen, "Hide on these pages" takes up to 20 pages, and the front page has its own box. A page that no longer exists is removed from the list when you save.

= Can I use my own colours? =

Yes. Set both the background and the text colour, or neither: one alone is refused with "Set both colours, or neither." The screen shows the contrast ratio and warns when the notice would be hard to read (aim for 4.5:1 or more). "Back to the theme's colours" clears both. A system font can be chosen from the list; no font is downloaded.

= Why does a cached page still show the old notice, or no notice? =

The settings screen says: "A page cache may keep the old page for a while." A page cached before the start date has no notice until the cache refreshes. Fix: clear your page cache after saving. The "Clear page caches when I save" box (on by default) clears the page caches the plugin knows (WP Super Cache, W3 Total Cache, WP Rocket, WP Fastest Cache and LiteSpeed Cache, when they are active); the save message says which were cleared. Then use "What visitors see" to check.

= What does "What visitors see" check? =

Press "Check what visitors see" and your own browser loads your home page, or another page on this site that you type in, without your login, the way a visitor gets it. It then says whether the notice is on the page, and whether the address redirected. Nothing is sent from your site, and nothing is loaded until you press the button. If your home page is on a different address from this dashboard, the check cannot read it from here: open the home page in a private window instead.

= Does it slow my site? =

When no notice is active, a page only reads one saved setting and adds nothing. When one is, it adds under 1 KB of script and 1 KB of CSS inline, no extra requests and no layout shift.

= What do these messages mean? =

* "The message is longer than 300 characters. Shorten it." Cut the message to 300 characters or fewer.
* "The message has too much formatting or too many links. Shorten it." Remove some bold, italic or links.
* "The link must start with http://, https:// or /." Use a full web address or a path on your site.
* "The link address is too long. Shorten it." Use a shorter address.
* "Add a label for the link." Type the words visitors click.
* "Remove the link label, or add a link address." A label needs an address to link to.
* "The link label is longer than 100 characters. Shorten it." Use a shorter label.
* "The end must be after the start. Change the end date." Pick an end date later than the start.
* "Enter the date as YYYY-MM-DD HH:MM." For example 2026-12-24 17:00.
* "Choose pages from the list." Pick pages with the search on the settings screen.
* "Choose up to 20 pages." Remove some pages first.
* "Use a colour like #1a2b3c." Type a colour as # and its hex digits.
* "Set both colours, or neither." Fill in both colour boxes, or use "Back to the theme's colours".
* "Choose a font from the list." Pick one of the fonts the screen offers.
* "The notice could not be saved. Nothing was changed." Try again; if it keeps happening, ask for help with the Copy diagnostics block.

= How do I get help? =

Go to Settings → Site Notice, use Copy diagnostics, and paste the block into your support request. Nothing is sent from your site.

= Can a developer hide the notice on some pages? =

Yes, with the perfnotice_show filter:

`add_filter( 'perfnotice_show', fn( $show ) => is_front_page() ? false : $show );`

The filter's second argument, $chosen, is true when the page is one of the pages chosen on the settings screen:

`add_filter( 'perfnotice_show', fn( $show, $chosen ) => $chosen ? false : $show, 10, 2 );`

The perfnotice_saved action runs after each successful save, with the saved settings. For example, to clear a cache the plugin does not know about:

`add_action( 'perfnotice_saved', fn( $settings ) => my_cache_clear() );`

The perfnotice_message filter changes the message before it is cleaned:

`add_filter( 'perfnotice_message', fn( $html ) => str_replace( '{year}', gmdate( 'Y' ), $html ) );`

= Where does the notice show if my theme doesn't support wp_body_open? =

At the bottom of the screen, fixed in place. The notice sits at stacking level 999. A cookie consent bar set above that level stays on top of the notice until the visitor answers it; then the notice is visible.

== Privacy ==

This plugin makes no outside requests, sets no cookies and stores nothing about visitors on your server. When a visitor closes the notice, their own browser remembers it for that visit (sessionStorage).

== Uninstall ==

Deleting the plugin removes its settings unless "Keep the notice's settings when the plugin is deleted" is ticked. Deactivating keeps them.

== Changelog ==

= 0.2.0 =
* Settings can store up to 20 chosen pages (or the front page) the notice is hidden on; the screen field follows.
* Own background and text colours (with a contrast check) and a system font can be set on the settings screen.
* The "What visitors see" check on the settings screen loads a page of your site in your browser, without your login, only when you press it.
* The settings screen has a "Clear page caches when I save" box (on by default), and the save says which known page caches it cleared.
* New developer hooks: perfnotice_show gets a second argument, $chosen, and the perfnotice_saved action runs after each successful save.
* Upgrading changes nothing visitors see until you set something.

= 0.1.0 =
* One site notice with an optional link, start and end dates, and a close button.
* No layout shift, safe behind page caches, theme colours in light and dark.
* Hidden on the WooCommerce cart and checkout (an option, on by default).
* A closed notice is remembered for the visit (sessionStorage). If a later version changes where it is remembered, visitors see the notice once more.
* Settings screen: a preview of the saved notice, rendered as visitors get it.
* Settings screen: "Saving needs JavaScript." shows without JavaScript, and the screen's text can be translated.
* Copy diagnostics: a plain-text block on the settings screen and in Site Health → Info for support requests. Nothing personal, nothing sent.
* Uninstall removes the settings on every site unless "keep data" is ticked on that site.
* On themes without wp_body_open, the bottom notice sits under any cookie consent bar set above its stacking level (999) until the visitor answers it (tested).
