# Roadmap

**Now: v0.1** (the free scope in SPEC §7, and every **v0.1** row of the parity table in SPEC §4). The planner fills this repo's queue with `ready` issues from SPEC.md; the developer takes the highest-priority, then oldest, pickable one (factory DECISIONS rows 90, 94 and 108).

**Build order:** Milestone 1: `Lifecycle` and the lab (§12). Then the components of §9 in their listed order, each with the tests for the features it serves (§8): the logic before the screen that shows it. The admin screen, REST and WP-CLI follow the components they call. Copy diagnostics, the privacy tools, uninstall and the multisite suite come last. Anything in §6 Must never is tested in the same PR as the component it constrains.

**Then: v0.2** (SPEC §7, F10 to F13: hide on chosen pages, own colours and a system font, the "What visitors see" check, clearing known page caches on save). v0.2 issues do not wait for a v0.1 release; they only wait for the component they extend (Mike, 2026-12-25).

**Build order for v0.2, after the v0.1 milestones:**
1. `PageList` and the `Rules` extension (F10, flow 10), with the option's new keys and version.
2. `Colours` and the `Styles` change (F11, flow 11).
3. `CacheClear` and the `perfnotice_saved` action (F13, flow 13); the cache list follows SPEC §15.3 and keeps only confirmed caches.
4. The screen fields for F10, F11 and F13, and the REST fields.
5. `Admin\VisitorCheck` (F12, flow 12), last, as it checks what the earlier items change.
6. The SPEC §10 budget lines and §12 tests land in the PR of the component they serve.

**Next:** feedback from the first users, then the **later** rows of the parity table that v0.2 did not take (several banners, rules per role; SPEC §15.5), then the Pro candidates in SPEC §7 (in the Pro repo, once v0.1 ships).
