# Rolling back Performant Site Notice

Keep the zip of the version you run. If a new version misbehaves, put the previous zip back.

## Going back to the previous zip

1. Keep a copy of the zip you are running now, so you can return to it.
2. In WordPress, go to Plugins → Add New Plugin → Upload Plugin, choose the previous zip and select "Replace current with uploaded". Activate it when asked.
3. Or, with WP-CLI: `wp plugin install /path/to/previous.zip --force --activate`.
4. Clear your page cache, so visitors stop getting pages from the newer version.

Your notice settings stay in the database across the change (see below). The visitor's dismissal is in the visitor's own browser, not on your site, so it is not affected.

**Not yet tested:** the settings from version 0.2 add keys (`hide_pages`, `bg`, `fg`, `font`, `clear_caches`). Whether an older version ignores those keys cleanly has not been checked, because this repository has no earlier release to test against. Check it on a copy of your site before you roll back a live one.

## What the plugin leaves in the database

| Kind | What | Removed by |
| --- | --- | --- |
| Option | `perfnotice_settings`: the message, link, dates, the hide-on-cart-and-checkout and clear-caches flags, the chosen pages, colours, font, keep-data flag and a schema number. Autoloaded, under 2 KB. | Uninstall, unless "Keep the notice's settings when the plugin is deleted" is ticked on that site. |

Nothing else is created: no custom tables, no post meta, no user meta, no transients, no scheduled events (the plugin has no cron), and no files outside its own folder. The plugin sets no cookies.

On a multisite network, each site has its own `perfnotice_settings` and uninstall handles each site with its own setting.

## What deactivating stops

- The banner stops printing on every page at once. The plugin has no deactivation hook, so nothing else is changed.
- The settings screen, the REST route and the Copy diagnostics block go away with the plugin.
- Your settings are kept, so activating the plugin again shows the same notice.

Pages a page cache saved while the banner was on still contain it. They keep showing it until the cache refreshes, so clear the page cache after you deactivate.

## What deleting the plugin stops

Deleting removes the `perfnotice_settings` option on each site, unless that site ticked "Keep the notice's settings when the plugin is deleted". Visitors' dismissals live in their own browsers (sessionStorage under the key `perfnotice_dismissed_session`), so the plugin cannot remove them; they clear when the visitor closes the tab.
