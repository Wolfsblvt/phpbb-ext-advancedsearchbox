# Contributing

## Meaning

How to report a problem, propose a change or send a translation for Advanced Search Box, and what a change must
keep true to be accepted. This is a one-person project maintained in spare time: contributions are welcome and
read, with no promised response time.

## What is welcome

- **Bug reports** with the phpBB version, PHP version, database, style and the steps that show the problem.
- **Translations.** Copy `language/en/common.php` to `language/<iso>/common.php` and translate the values. Keep
  the keys and the plural forms; English and German are maintained here and change together.
- **Fixes and improvements** to the existing behaviour. For anything that changes how the box looks or behaves,
  open an issue first: the interface is described in [docs/design/README.md](../docs/design/README.md) and changes
  to it are decided there before code is written.
- **Compatibility reports** for other styles, databases and extensions. Stock prosilver on MariaDB is all that has
  been tested.

Questions about using phpBB itself belong to the [phpBB community](https://www.phpbb.com/community/), not here.

## What a change must keep true

These are the boundaries of the extension, not preferences:

- **phpBB's search stays the search.** No own full-text search, no replacement of `search.php`, no external
  service.
- **Suggestions follow phpBB's visibility.** A change to `search/suggester.php` is not done until the visibility
  check passes.
- **No core edits, no frontend framework, no new dependency** without discussing it in an issue first.
- **Neutral look.** Templates and CSS target stock prosilver and expose `--asb-*` custom properties; one board's
  look belongs to that board's style.
- **Nothing from a real board.** No member data, no credentials, no screenshots of a real forum. Test content is
  invented.

## Run and check it

You need Docker. [docs/DEVELOPMENT.md](../docs/DEVELOPMENT.md) has the details; the short form:

```sh
docker compose -f tools/board/compose.yml up -d --build    # test board at http://localhost:8334/
docker compose -f tools/board/compose.yml exec -T -u www-data board php bin/phpbbcli.php cache:purge
docker compose -f tools/board/compose.yml exec -T board php ext/wolfsblvt/advancedsearchbox/tools/board/check-visibility.php
```

There is no automated test suite and no CI. A change is checked by the visibility check and by using the box on
the test board with a keyboard and at phone width. Say in the pull request what you tried.

## Pull requests

- Branch from `main` (until the phpBB 3.3 rebuild has landed there: from `feat/phpbb-3.3`) and name the branch
  `<type>/<short-task>`, for example `fix/chip-overflow` or `feat/swedish-translation`.
- Keep your branch current with `git pull --rebase`; `main` has a linear history and takes no merge commits.
- Title the pull request the way the commit should read: `fix: …`, `feat: …`, `docs: …`. Pull requests are
  squashed or rebased on landing.
- Code and comments follow the [phpBB coding guidelines](https://area51.phpbb.com/docs/dev/3.3.x/development/coding_guidelines.html):
  tabs, braces on their own line in PHP. Code, comments and documentation are English; user-facing text lives in
  the language files.

By contributing you agree that your contribution is licensed under [GPL-2.0-only](../license.txt), like the rest
of the extension.

## Labels

Issues and pull requests carry a small set of labels: a type (`🏷️ Bug`, `🏷️ Feature`, `🏷️ Improvement`,
`🏷️ Documentation`, `🏷️ Maintenance`, `🏷️ Question`), where useful an area (`🧩 User Interface`, `🧩 Suggestions`,
`🧩 Localization`, `🧩 Style Compatibility`), and `🧭 Needs …` when something specific is missing. The maintainer
applies them by hand; each label's description on GitHub says when it applies. A label is orientation, not a
promise that something will be built.
