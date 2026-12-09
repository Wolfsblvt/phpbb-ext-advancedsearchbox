# Advanced Search Box

[![phpBB 3.3](https://img.shields.io/badge/phpBB-3.3-009BDF)](https://www.phpbb.com/)
[![PHP 7.4+, tested on 8.3](https://img.shields.io/badge/PHP-7.4%2B%20%C2%B7%20tested%20on%208.3-777BB4)](composer.json)
[![Languages: English, German](https://img.shields.io/badge/languages-English%20%C2%B7%20Deutsch-2B8073)](language)
[![Release: none yet for phpBB 3.3](https://img.shields.io/badge/release-none%20yet%20for%20phpBB%203.3-orange)](#status)

**Find the conversation, the place or the person you meant, without learning the advanced-search form.**

A phpBB extension that turns the search box in the board header into a scoped search with suggestions. Type a few
letters and it offers matching topics, forums and members; choose where to search (everywhere, this forum, this
topic) and what to search (posts, titles, first posts); press Enter and you are on phpBB's ordinary results page.
It adds no search engine of its own: the search stays phpBB's, and so do the permissions.

**[Try it locally](#try-it)** · [Install on a board](#install-on-a-board) · [How it looks and behaves](docs/design/README.md)

![The search box with suggestions for topics, a forum and a member](docs/design/03-suggestions.jpg)

## What you get

- **Scope you can see.** Everywhere, the forum you are in, or the topic you are reading. A chosen scope stays
  visible as a chip inside the box.
- **Suggestions while typing.** Topic titles, forums and members, grouped, with enough context to tell them apart.
  A forum can become the search scope, a member can become an author filter.
- **Enter always searches.** A suggestion only takes Enter when you moved to it on purpose.
- **Keyboard and touch.** Arrow keys, Enter, Escape and `/` on a keyboard (`-` on a German one); a full-screen
  sheet on a phone.
- **Remembers how you search.** Recent searches, your last *look in* choice, and a pin that starts every search in
  the forum or topic you are viewing.
- **Still the way to advanced search.** phpBB's full search form is one link away, filled in with what you typed.

| Recent searches and a pinned forum scope | On a phone |
| --- | --- |
| ![Empty box on a forum page with recent searches and the pin](docs/design/06-recent-and-pin.jpg) | ![The box as a full-screen sheet on a phone](docs/design/05-phone.jpg) |

Without JavaScript the header box is the stock phpBB one and keeps working.

## Status

There is no release for phpBB 3.3 yet. The rebuild is developed in the open on the branch
[`feat/phpbb-3.3`](https://github.com/Wolfsblvt/phpbb-ext-advancedsearchbox/tree/feat/phpbb-3.3); `main` still
holds the last version for phpBB 3.1 (1.0.2, 2014), which does not run on current phpBB.

Tested on phpBB 3.3.19 with PHP 8.3, MariaDB 10.11 and the stock prosilver style. Other styles, other databases
and right-to-left languages are untested.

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

1. Download the [`feat/phpbb-3.3` branch as a ZIP](https://github.com/Wolfsblvt/phpbb-ext-advancedsearchbox/archive/refs/heads/feat/phpbb-3.3.zip)
   and copy its content to `ext/wolfsblvt/advancedsearchbox/` of a phpBB 3.3 board. The `docs/`, `tools/` and
   `.github/` folders are not needed there.
2. Enable *Advanced Search Box* under *Customise → Manage extensions*.
3. Type two letters into the header search box; suggestions appear.

**Coming from the phpBB 3.1 version (1.0.x)?** There is no upgrade path. On the old board, disable the old
extension and use *Delete data* in the extension manager, then remove its files, before you install this one.

## What a board owner should know

- **Nothing members may not see.** Suggestions apply the same permission and visibility rules as phpBB's own
  search; a [check](docs/DEVELOPMENT.md#the-check) compares them for a guest, a member, a moderator and an
  administrator.
- **No database changes, no settings.** Disabling the extension restores the stock search box.
- **Nothing leaves the board.** No external service, no tracking, no frontend framework, no core edits. Recent
  searches and the pin are kept in the member's own browser.
- **It protects the board.** Suggestions never consume the search flood interval, are rate limited per address,
  and switch themselves off while the board is above its search load limit.
- **Large boards.** A suggestion request scans topic titles; on a test board with 200,000 topics it took 0.65 to
  0.9 seconds. [Details](docs/DECISIONS.md#suggestions-are-title-and-name-lookups-not-a-second-search).

## Documentation and support

- [Design](docs/design/README.md): every state of the box, with screenshots, and what each key does
- [Architecture](docs/ARCHITECTURE.md) and [development](docs/DEVELOPMENT.md): how it is built and how to run it
- [Vision](docs/VISION.md) and [decisions](docs/DECISIONS.md): what this is for and why it is built this way
- Found a bug or have an idea? [Open an issue](https://github.com/Wolfsblvt/phpbb-ext-advancedsearchbox/issues/new/choose).
  Translations and fixes are welcome; see [contributing](.github/CONTRIBUTING.md). Security problems go through
  [private reporting](.github/SECURITY.md), not a public issue.

This is a one-person project maintained in spare time; there is no promised response time.

## License

Licensed under [GPL-2.0-only](license.txt), the licence of phpBB itself: you may use, change and share it as long as what you pass on stays under the same licence.
