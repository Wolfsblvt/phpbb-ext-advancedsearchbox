# Advanced Search Box

[![phpBB 3.3](https://img.shields.io/badge/phpBB-3.3-009BDF)](https://www.phpbb.com/)
[![PHP 8.3 tested](https://img.shields.io/badge/PHP-8.3%20tested-777BB4)](https://www.php.net/)
[![Licence: GPL-2.0-only](https://img.shields.io/badge/licence-GPL--2.0--only-blue)](license.txt)
[![Status: in development](https://img.shields.io/badge/status-in%20development-orange)](#status)

**Find the conversation, the place or the person you meant, without learning the advanced-search form.**

A phpBB extension that turns the search box in the board header into a scoped search with suggestions. Type a few
letters and it offers matching topics, forums and members; choose where to search (everywhere, this forum, this
topic) and what to search (posts, titles, first posts); press Enter and you are on phpBB's ordinary results page.

![The search box with suggestions for topics, a forum and a member](docs/design/03-suggestions.jpg)

## What it does

- **Scope you can see.** Everywhere, the forum you are in, or the topic you are reading. A chosen scope stays
  visible as a chip inside the box.
- **Suggestions while typing.** Topic titles, forums and members, grouped, with enough context to tell them apart.
  A forum can become the search scope, a member can become an author filter.
- **Enter always searches.** A suggestion only takes Enter when you moved to it on purpose.
- **Keyboard and touch.** Arrow keys, Enter, Escape and `/` on a keyboard (`-` on a German one); a full-screen
  sheet on a phone.
- **Remembers how you search.** Recent searches, your last *look in* choice, and a pin that starts every search in
  the forum or topic you are viewing. Kept in your browser, not on the board.
- **Still the way to advanced search.** phpBB's full search form is one link away, filled in with what you typed.
- **Nothing you may not see.** Suggestions apply the same permission and visibility rules as phpBB's own search.
- **German and English.** No frontend framework, no external search service, no core edits.

Without JavaScript the header box is the stock phpBB one and keeps working.

## Status

This branch (`feat/phpbb-3.3`) is the rebuild of the extension for phpBB 3.3. It runs on the local test board; it
is not released. `master` holds the last version for phpBB 3.1 (1.0.2,
2014), which needs the retired `wolfsblvt/core` extension and does not run on current phpBB.

Tested so far on phpBB 3.3.19 with PHP 8.3, MariaDB 10.11 and the stock prosilver style. Nothing else is claimed.

## Try it

You need Docker. From the repository root:

```sh
docker compose -f tools/board/compose.yml up -d --build
```

The first start installs phpBB, enables the extension and fills the board with invented German forum content; that
takes about two minutes. The board then answers at <http://localhost:8334/>. Type `wo` into the search box.

To sign in, use the member `Mondkatze` or the administrator `admin`; the throwaway password for both is in
[tools/board/compose.yml](tools/board/compose.yml). The board is bound to localhost.

## Install on a board

Copy this repository's content to `ext/wolfsblvt/advancedsearchbox/` of a phpBB 3.3 board (the `docs/` and
`tools/` folders are not needed there), then enable *Advanced Search Box* under *Customise → Manage extensions*.
There are no settings and no database changes; disabling it restores the stock search box.

**Coming from the phpBB 3.1 version (1.0.x)?** There is no upgrade path. On the old board, disable the old
extension and use *Delete data* in the extension manager, then remove its files, before you install this one.

## More

- [Vision](docs/VISION.md): what this is for and where it came from
- [Design](docs/design/README.md): the states of the box, with screenshots
- [Development](docs/DEVELOPMENT.md): test board, visibility check, layout of the code
- [Decisions](docs/DECISIONS.md)

## Licence

[GPL-2.0-only](license.txt), the licence of phpBB itself.
