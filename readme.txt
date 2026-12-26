=== Performant Site Notice ===
Tags: notification bar, announcement bar, banner, site notice, top bar
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One dismissible banner across your site for holiday hours or a shipping delay. No popup, timer, email capture or outside requests.

== Description ==

Performant Site Notice shows one banner across your site, for holiday hours, a shipping delay or a closure.

* One message, with an optional link. Bold, italic and links are allowed; up to 300 characters.
* Optional start and end dates, in your site's time zone. Nothing shows outside them.
* A close button. Visitors who close it don't see the same notice again on that visit.
* No layout shift: the banner is part of the page, and a script in the page head hides it before the first paint when it should not show.
* Works on any theme. If the theme does not call wp_body_open, the notice shows fixed at the bottom of the screen.
* Hide on cart and checkout, when WooCommerce is active.
* Uses your theme's colours, in light and dark mode.
* A preview of the notice on the settings screen, as visitors will see it.
* Copy diagnostics: a plain-text block for support requests, on the settings screen and in Site Health → Info.

What it never does:

* It never shows a popup, timer or email form, and never covers page content.
* It never makes a request to another site, and loads no third-party script, font or image.
* It never tracks views or clicks, and stores nothing about visitors on your server.
* It never adds to AJAX, REST, cron, feeds, login or admin requests.

Works behind page caches: the notice is in every cached page, and the browser decides when to hide it, so a cached page is right for every visitor.

== Frequently Asked Questions ==

= Where does the notice show if my theme doesn't support wp_body_open? =

At the bottom of the screen, fixed in place. If a cookie consent bar is also shown there, the consent bar stays on top until the visitor answers it; then the notice is visible.

= How long is a closed notice remembered? =

For the rest of the visit, in the visitor's own browser tab (sessionStorage). A new tab or a new visit shows it again. Editing the notice shows it again to everyone.

= Why does a cached page still show the old notice, or no notice? =

A page cache may keep the old page for a while. Clear the page cache after you save the notice, so visitors get the new one.

= Does it slow my site? =

No. When no notice is active, the plugin does no work on pages beyond reading one saved option. When one is active, it adds under 1 KB of script and under 1 KB of CSS inline, no extra requests, and no layout shift.

= What do these messages mean? =

The settings screen shows these messages when a save fails. Nothing is changed when a save fails.

* The message is longer than 300 characters. Shorten it.
* The message has too much formatting or too many links. Shorten it.
* The link must start with http://, https:// or /.
* The link address is too long. Shorten it.
* Add a label for the link.
* Remove the link label, or add a link address.
* The link label is longer than 100 characters. Shorten it.
* The end must be after the start. Change the end date.
* Enter the date as YYYY-MM-DD HH:MM.
* The notice could not be saved. Nothing was changed.

= How do I get help? =

Copy the diagnostics block (Settings → Site Notice) and paste it into your support request. Nothing is sent from your site.

= Can a developer hide the notice on some pages? =

Yes. Use the perfnotice_show filter to return false on the requests where the notice should not show:

add_filter( 'perfnotice_show', function ( $show ) {
	return is_page( 'checkout-help' ) ? false : $show;
} );

Use the perfnotice_message filter to change the message HTML before it is cleaned up:

add_filter( 'perfnotice_message', function ( $html ) {
	return str_replace( 'Holiday', 'Festive', $html );
} );

== Privacy ==

This plugin makes no outside requests, sets no cookies and stores nothing about visitors on your server. When a visitor closes the notice, their own browser remembers it for that visit (sessionStorage).

Uninstalling: deleting the plugin removes its settings, unless "Keep the notice's settings when the plugin is deleted" is ticked. Deactivating keeps them.

== Changelog ==

= 0.1.0 =
* Notice with an optional link, start and end dates, and a close button that is remembered for the visit.
* Placement on wp_body_open, with a fallback at the bottom of the screen for themes that do not call it.
* Hide on cart and checkout (WooCommerce).
* Theme colours, in light and dark mode.
* Settings screen: a preview of the saved notice, rendered as visitors get it.
* Settings screen: "Saving needs JavaScript." shows without JavaScript, and the screen's text can be translated.
* Copy diagnostics: a plain-text block on the settings screen and in Site Health → Info for support requests. Nothing personal, nothing sent.
* Uninstall removes the settings on every site unless "keep data" is ticked on that site.
* On themes without wp_body_open, the bottom notice stays under a cookie consent bar until the visitor answers it (tested).
* A closed notice is remembered for the visit (sessionStorage). If a later version changes where it is remembered, visitors see the notice once more.
