# Development

## Meaning

How to run, change and check the extension locally. The only requirement is Docker.

## Test board

`tools/board/` defines pristine phpBB 3.3.19 on PHP 8.3 with MariaDB 10.11 and the German language pack. phpBB is
downloaded and checksum-verified during the image build and never edited. This repository is mounted into the
board as `ext/wolfsblvt/advancedsearchbox`, so an edit here is live after a cache purge.

```sh
docker compose -f tools/board/compose.yml up -d --build
```

On the first start the container installs the board, enables the extension and runs `tools/board/seed.php`. When
`board: ready` appears in `docker compose -f tools/board/compose.yml logs board`, the board answers at
<http://localhost:8334/>. It is bound to 127.0.0.1.

| Task | Command (prefix: `docker compose -f tools/board/compose.yml`) |
| --- | --- |
| Purge the cache after changing templates, CSS, JS, language or services | `exec -T -u www-data board php bin/phpbbcli.php cache:purge` |
| Run the visibility check | `exec -T board php ext/wolfsblvt/advancedsearchbox/tools/board/check-visibility.php` |
| SQL shell | `exec db mariadb -uphpbb -pphpbb-local phpbb` |
| Stop / throw away | `down` / `down -v` |

Things to know:

- From Git Bash, prefix `exec` commands with `MSYS_NO_PATHCONV=1`.
- Purge the cache as `www-data`. Purging as root leaves cache files the web server cannot overwrite.
- The board runs in phpBB's production environment; purge instead of switching environments.
- A second board beside the first: `BOARD_PORT=8341 docker compose -p asb-b -f tools/board/compose.yml up -d`.
- phpBB ties a session to the browser's user agent. Switching a browser to phone emulation signs you out.

## Synthetic content

`seed.php` creates three categories, nine forums, twelve members and twenty-six topics, all invented and German.
Two of them exist to be hidden: a topic in a forum only administrators can enter, and a public topic that is still
waiting for approval. Accounts: `admin` (administrator), `Leuchtturm` (global moderator), `Mondkatze` and the
other members. All use the local throwaway password from `compose.yml`.

## The check

There is no unit test suite yet. `check-visibility.php` is the check that matters: it signs in as guest, member,
the author of the unapproved topic, moderator and administrator, asks the suggestion endpoint for words that would
reveal hidden content, and compares every suggested topic with phpBB's native title search for the same identity.
It exits non-zero on any difference, and stops instead of passing when the endpoint answers with anything but
suggestions (its rate limit, for example). Last run on 2026-12-09: 38 checks, 0 failed.

Interaction (focus, keyboard, phone sheet, a slow or failing request) is checked by hand in a browser against the
states in [design/README.md](design/README.md).

## Not yet covered

- The `fulltext_mysql` backend and a real board's data. Size alone was measured once with 200,000 generated
  topics and 50,000 generated members; the numbers are in [DECISIONS.md](DECISIONS.md).
- Databases other than MariaDB.
- Styles other than stock prosilver; right-to-left languages.
- A screen reader pass.
