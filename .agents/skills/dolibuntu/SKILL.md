---
name: dolibuntu
description: >-
  Use this skill when developing Dolibuntu (a Dolibarr theme in the style of
  GNOME applications (libadwaita) with Ubuntu's orange accent, shipped as the
  Dolibarr module `dolibuntu`): checking how Dolibarr loads a module theme and
  how its eldy/md themes are built, looking up libadwaita and Yaru design
  tokens (colours, widget styles, accent colours, light/dark),
  bootstrapping and refreshing local references in dev/, running local code
  checks (php -l, PHPStan, PHPUnit unit tests, Biome for JS/CSS), running the
  module in the local test lab (dev/lab/: Dolibarr + Dolibuntu, no containers,
  theme switch for comparisons), or inspecting how lab pages render in a
  headless browser (dev/lab/browse.sh: screenshots, dark preference, JS
  console and HTTP errors).
---

# Dolibuntu Development & Local References

Local development references live under `dev/` at the repository root (gitignored and excluded from release zips by `dev/packager.sh`):

- `dev/dolibarr/` — Dolibarr sources from GitHub: the latest stable release if it is 25 or later, otherwise the latest commit of the `develop` branch (until 25.0.0 is released; `.sync-meta.json` gives the commit). Including its themes `htdocs/theme/eldy/` and `htdocs/theme/md/` (also exposes official Dolibarr skills via `.agents/skills.json`).
- `dev/libadwaita/` — Latest `X.Y.Z` tag of `GNOME/libadwaita` (official GitHub mirror of gitlab.gnome.org), same layout as the upstream repository. The design source of the theme.
- `dev/yaru/` — Latest release tag of `ubuntu/yaru` (the Ubuntu GNOME theme), same layout as the upstream repository. Source of the orange accent.

[`references.md`](references.md) is the fact sheet built from these sources: how Dolibarr loads a module theme, anatomy of eldy/md, implementation options, Yaru design tokens, fonts, licences and trademark. Read it before working on the theme; check a fact in the sources when it matters, and fix the sheet when it is wrong or outdated.

## Bootstrap or Refresh References

Before relying on local references in a task (or after a fresh `git clone`), run from the repository root:

```bash
python3 dev/setup/sync-refs.py --if-older-than 7d
```

- When all references exist locally and are less than 7 days old, this check reads only local metadata (`.sync-meta.json`) and exits immediately with zero network calls.
- When a reference (`dev/dolibarr/`, `dev/libadwaita/` or `dev/yaru/`) is missing or older than 7 days, it downloads it or checks for a newer release.

Manual / targeted options:
- Check and update immediately regardless of age: `python3 dev/setup/sync-refs.py`
- Sync only one target: `python3 dev/setup/sync-refs.py --only dolibarr`, `--only yaru` or `--only libadwaita`.
- Pin a Dolibarr tag or branch: `python3 dev/setup/sync-refs.py --only dolibarr --dolibarr-version 25.0.1` (or `develop`). Line numbers in `references.md` refer to the copy named at its top: check them again after a new sync.
- Pin a Yaru tag: `python3 dev/setup/sync-refs.py --only yaru --yaru-version 26.10.3`. Yaru publishes no GitHub releases: the script takes the highest purely numeric tag, which may belong to the Ubuntu series still in development.
- Pin a libadwaita tag: `python3 dev/setup/sync-refs.py --only libadwaita --libadwaita-version 1.9.4`. Alpha, beta and rc tags are left out of `latest`.
- Force re-download: add `--force`.

Note: After bootstrapping `dev/dolibarr/` on a fresh clone, start a new conversation if you need `.agents/skills.json` to load the newly downloaded Dolibarr skills (`skill-doli-devmodule`, `skill-doli-dev`, `skill-doli-code-review`, `skill-doli-translation`, `skill-doli-test-*`).

### Where to look in libadwaita

- Semantic colours, light and dark (window, view, header bar, sidebar, card, popover, dialog, accent, destructive, success, warning, error): `dev/libadwaita/src/stylesheet/_colors.scss`; named palette (`@blue_3`, `@red_3`…): `_palette.scss`.
- Radii (`$button_radius: 9px`, `$card_radius: 12px`, `$menu_radius`, `$popover_radius`…) and transitions: `dev/libadwaita/src/stylesheet/_common.scss`; the `focus-ring` mixin: `_drawing.scss`; `--disabled-opacity` and the other CSS variables: end of `_colors.scss`.
- Widget styling: `dev/libadwaita/src/stylesheet/widgets/` (`_buttons.scss`, `_entries.scss`, `_header-bar.scss`, `_sidebars.scss`, `_lists.scss` (boxed lists), `_column-view.scss` (tables), `_notebook.scss`, `_view-switcher.scss`, `_popovers.scss`, `_tooltip.scss`, `_checks.scss`, `_switch.scss`…).

### Where to look in Yaru

- Named colours: `dev/yaru/gtk/src/default/gtk-4.0/_palette.scss` (e.g. `$orange: #E95420`).
- Semantic colours (backgrounds, foregrounds, accent, borders, links, light and dark): `dev/yaru/gtk/src/default/gtk-4.0/_colors.scss`, `_colors-public.scss`; dark variant under `dev/yaru/gtk/src/dark/`.
- Accent colour variants: `dev/yaru/common/accent-colors.scss.in`, `dev/yaru/common/yaru-colors-defs.scss`.
- Widget styling (buttons, entries, headerbars, sidebars…): the other `*.scss` files of `dev/yaru/gtk/src/default/gtk-4.0/`; the Adwaita base they extend is in `dev/yaru/gtk/upstream/`.
- GNOME Shell (top bar, panels): `dev/yaru/gnome-shell/`.

## Local Code Checks (PHP CLI, PHPStan, PHPUnit, Biome)

No system PHP or Node is required: the dev tooling installs its own, under gitignored folders excluded from release zips.

```bash
dev/setup/fetch-php.sh    # static PHP CLI into dev/php/ (latest; --version 8.2.30 to test the 8.2 minimum)
dev/setup/fetch-tools.sh  # PHPStan, PHPUnit, Biome, MariaDB (for the lab) and the headless browser into dev/tools/ (pinned versions,
                          # SHA256 checked before use); name tools to limit it, e.g. `fetch-tools.sh phpstan biome` skips
                          # the 435 MB MariaDB download, `fetch-tools.sh browser` installs only the browser.
                          # Every 7 days at most it lists newer releases of the pinned tools (`--check-updates` now,
                          # `--no-update-check` never); it never installs them
dev/php/php -l <file>     # PHP syntax check
dev/checks/phpstan.sh     # PHP static analysis of the module (needs dev/dolibarr/ from sync-refs.py)
dev/checks/tests.sh       # PHPUnit unit tests of dev/tests/ (no Dolibarr needed; options go to PHPUnit, e.g. --filter)
dev/checks/biome.sh       # JavaScript (js/) and CSS (css/, plain theme/**/*.css) lint
```

Each check says so and exits 0 when there is nothing to check yet.

- `dev/checks/phpstan.neon` analyses every PHP file of the repository outside `dev/`, `docs/`, `.agents/`, `.claude/` (descriptor, `theme/**/*.php` including `style.css.php` and its `*.inc.php`, admin pages…) at level 5 for every supported PHP version, 8.2 to 8.5 (`phpVersion` range; raise `max` when a new PHP version comes out); Dolibarr sources are scanned only to resolve symbols.
- Theme `*.inc.php` files use variables defined by the file that includes them (`$colorbackbody`…): declare them with `@var` docblocks as eldy does rather than silencing PHPStan.
- There is no baseline: the code has no known error. Fix what `phpstan.sh` reports. Never create a baseline to silence errors; `--generate-baseline` exists only for a deliberate decision of the user.
- `dev/checks/biome.jsonc` uses Biome's recommended rules plus `noUndeclaredVariables` (only `$`/`jQuery` are declared globals), with a few style-only rules turned off; formatting is disabled. Biome cannot read `*.css.php` (it is PHP): check the CSS these files output in the lab. Run `dev/checks/biome.sh` after changing JS or plain CSS; it fails on any warning or error: fix what it reports. Do not reformat files or disable rules to silence a finding.
- Unit tests live in `dev/tests/Unit/` (`dev/tests/bootstrap.php` defines only `DOL_DOCUMENT_ROOT`, the `LOG_*` constants and a no-op `dol_syslog()`). Keep them to pure logic; anything that needs Dolibarr objects, the database or a rendered page belongs to the lab.
- When `fetch-tools.sh` reports newer versions (🔔), tell the user; upgrade a pin only if asked, following the procedure at the top of `dev/setup/fetch-tools.sh`.

## Local Test Lab (`dev/lab/`)

A disposable Dolibarr with Dolibuntu enabled, to check the theme in a real instance. It uses no containers and installs nothing system-wide: MariaDB from `dev/tools/mariadb/` and the PHP built-in server (`dev/php/php -S`), both run as the current user and listen on 127.0.0.1 only.

```bash
dev/lab/up.sh               # start; first run installs everything; theme dolibuntu if it exists, else eldy
dev/lab/up.sh --theme eldy  # same, with another global theme (eldy, md, dolibuntu), without reinstalling
dev/lab/up.sh --reset       # stop, delete dev/lab/var/ and reinstall from scratch
dev/lab/down.sh             # stop, from any environment (data is kept in dev/lab/var/)
```

- Prerequisites: `dev/setup/fetch-php.sh`, `dev/setup/fetch-tools.sh mariadb`, `python3 dev/setup/sync-refs.py --only dolibarr` (the lab copies `dev/dolibarr/`). `up.sh` says which one is missing.
- URL `http://127.0.0.1:8094`, login `admin` / `admin`. Overrides: `LAB_HTTP_PORT` (8094), `LAB_DB_PORT` (33307), `LAB_LANG` (fr_FR), `LAB_ADMIN_LOGIN`, `LAB_ADMIN_PASS`, `LAB_IDLE_TIMEOUT` (14400). The ports differ from the QontoSync lab (8091/33306) so both can run at once.
- **Dolibuntu is a copy, not a link**: when `core/modules/modDolibuntu.class.php` exists, `up.sh` copies the working tree into `dev/lab/var/dolibarr/htdocs/custom/dolibuntu/` (same exclusions as `dev/packager.sh`), enables the module and sets `MAIN_THEME=dolibuntu` when `theme/dolibuntu/style.css.php` exists. **Re-run `dev/lab/up.sh` after every code change** before testing; it only recopies the module, reapplies the theme and restarts what is stopped. Never edit files under `dev/lab/var/`: they are overwritten and are not the source.
- While the module does not exist, the lab is a plain Dolibarr with eldy, and Dolibarr redirects its home page to the setup page (no non-default module enabled).
- **Theme switch**: `up.sh --theme NOM` sets the global theme (`MAIN_THEME`); a later plain `up.sh` puts the default back. The name must exist in `htdocs/theme/` or `custom/dolibuntu/theme/`. A theme chosen in a user's own profile wins over `MAIN_THEME`: the lab sets none.
- Dolibarr is copied once, at install. To test a newer mirror after `sync-refs.py` (e.g. a new `develop` commit, or 25.0.0 once released), use `up.sh --reset`.
- `up.sh` is idempotent: each step is skipped when already done, so it is always safe to run.
- Logs in `dev/lab/var/log/`: `php-error.log` (PHP errors and warnings of web requests, absent or empty when all is well: check it after testing a page), `php-server.log` (requests), `mariadb.log`, `dolibarr-install.log`, `configure.log`, `watch.log`.
- Database: `dev/tools/mariadb/bin/mariadb --no-defaults -h127.0.0.1 -P33307 -udolibarr -p"$(cat dev/lab/var/db-password)" dolibarr` (tables prefixed `llx_`; user settings such as a personal theme are in `llx_user_param`).
- HTTP checks with curl: fetch the login form token, post it, then reuse the cookie jar:
  ```bash
  J=$(mktemp); B=http://127.0.0.1:8094
  T=$(curl -s -c "$J" -b "$J" "$B/index.php" | grep -o 'name="token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -c "$J" -b "$J" -o /dev/null --data-urlencode "token=$T" -d "actionlogin=login&loginfunction=loginfunction&username=admin&password=admin" "$B/index.php"
  curl -s -b "$J" "$B/custom/dolibuntu/theme/dolibuntu/style.css.php" | head
  ```
- It runs the PHP of `dev/php/` (latest by default). To test the 8.2 minimum: `dev/setup/fetch-php.sh --version 8.2.30`, then `dev/lab/down.sh && dev/lab/up.sh` (this replaces the PHP used by the code checks too).
- **Stopping works from any environment.** VS Code runs as a Flatpak: processes started in its terminal (or by Claude Code) live in another PID namespace than those started in a normal host terminal, while the filesystem and the 127.0.0.1 ports are shared. So `up.sh` also starts a small watcher (`dev/lab/lib/watch.sh`, log `dev/lab/var/log/watch.log`) in the same namespace as the lab. `down.sh` creates `dev/lab/var/run/stop`; the watcher (checks every 2 s) then stops the web server and MariaDB, removes the PID files and exits. `down.sh` also stops what it can see itself and says "Lab arrêté" only once the ports are really closed.
- **Idle auto-stop**: every web request touches `dev/lab/var/run/last-request` (`lib/server-prepend.php`); the watcher stops the lab when that file is older than `LAB_IDLE_TIMEOUT` seconds (default 14400 = 4 h, `0` disables). The reason of any stop is in `watch.log`. If the lab stopped by itself, just run `up.sh` again.
- **If `down.sh` fails** (exit 1, "Le lab répond encore sur le(s) port(s) ..."): the lab runs in another environment without a watcher, and its PIDs are invisible from here. Do not delete PID files; ask the user to copy into a terminal of the host machine the `kill $(ss -ltnp | ...)` command printed by `down.sh`, then to run `dev/lab/down.sh` again to clean up. `ss`, `fuser` and `lsof` are not available inside the Flatpak sandbox: probe ports with bash `/dev/tcp` or curl.
- `up.sh` on a lab already running from another environment starts no second instance and says so; the module copy and the configuration still run.
- Stop the lab with `dev/lab/down.sh` when your task is done, unless the user wants it kept running.
- Not available on arm64 (MariaDB publishes no arm64 Linux archive).

## Headless Browser (`dev/lab/browse.sh`)

Use it to **see** what a lab page looks like and to catch front-end errors, after any change to the theme (`theme/`), templates, JS or CSS: open the page, then read the PNG it prints with the Read tool. `curl` only shows the HTML; this renders the CSS and runs the JavaScript and the AJAX calls.

- Install: `dev/setup/fetch-tools.sh browser` (`chrome-headless-shell` from Chrome for Testing in `dev/tools/chrome-headless-shell/`, a standalone Python in `dev/tools/python/`, Playwright in the venv `dev/tools/playwright/`, and Liberation fonts in `dev/tools/fonts/` only when the system has no font; all pinned and SHA256 checked). The lab must be running (`dev/lab/up.sh`, re-run after code changes); `browse.sh` says so when it is not.
- **Not fully self-contained**: Chromium needs glibc 2.28+ and system shared libraries (NSS, GLib, ATK, X11/xcb, libgbm, ALSA, libudev...; no display needed). `fetch-tools.sh browser` checks them at every run and lists missing ones with the Fedora `dnf` command. When the browser fails, run it and report its diagnosis to the user: never install system packages yourself.
- **Fonts matter for a theme**: screenshots use the fonts installed on this machine (or the Liberation fallback). A font the theme names but neither ships nor finds on the system is silently replaced: check which font is really used (`--eval "getComputedStyle(document.body).fontFamily"` only gives the declared list) before judging typography from a screenshot.
- Chromium runs with `--no-sandbox`: only open lab pages or trusted URLs with it.
- It logs in as `admin` (session kept in `dev/lab/var/browser/`), opens the page, waits until no request has been pending for 500 ms (10 s max), runs the actions in command-line order, takes a screenshot into `dev/lab/var/screenshots/<page>.png`, and prints every problem seen: `console.error`/`console.warning`, uncaught JS exceptions, failed requests, HTTP ≥ 400 responses, new lines of `dev/lab/var/log/php-error.log`. Exit 0 when the page displayed (even with problems), 1 on a timeout or navigation error (then `screenshots/error.png` shows the state).

```bash
dev/lab/browse.sh index.php                                   # screenshot + problem report
dev/lab/browse.sh index.php --dark -o dev/lab/var/screenshots/index-dark.png
dev/lab/browse.sh societe/list.php --full --size 390x844      # narrow screen
dev/lab/browse.sh index.php --no-login                        # login page
dev/lab/browse.sh index.php --element '#id-top' --no-shot --eval "getComputedStyle(document.querySelector('#id-top')).backgroundColor"
```

- To compare with Dolibarr's own themes: `dev/lab/up.sh --theme eldy`, take the same screenshots with another `-o` name, then `dev/lab/up.sh` to go back to dolibuntu.
- Options: `--full`, `--size 390x844` (default 1440x900), `--element SEL`, `--dark`, `--no-shot`, `--no-login`, `--text [SEL]`, `--html [SEL]`, `--timeout S`. Actions, run in order and repeatable: `--click SEL`, `--fill SEL=VALUE`, `--select SEL=VALUE` (works on selects hidden by select2), `--press KEY`, `--wait SEL`, `--wait-ms N`, `--eval JS` (prints the JSON result), `--goto PAGE`, `--shot NAME`. Dialogs are accepted and printed. `dev/lab/browse.sh --help` lists them all.
- Selectors are Playwright selectors (CSS, `text=...`, `:has-text()`). Dolibarr buttons are often `<input type="submit" value="...">`, not `<button>`: prefer ids or `input[value=...]`, and when unsure list the candidates first with `--eval "[...document.querySelectorAll('input[type=submit], button')].map(e => e.outerHTML)" --no-shot`.
- The PHP built-in server serves the nearest parent `index.php` for a missing page, instead of a 404: check the URL printed on the `🌐` line.
