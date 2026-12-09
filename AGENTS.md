# Repository guidance

## Meaning

Rules for working in this repository, the phpBB extension `wolfsblvt/advancedsearchbox`. It is a public
repository; the repository root is the extension's root.

## Read first

[docs/VISION.md](docs/VISION.md), [docs/PROJECT-MAP.md](docs/PROJECT-MAP.md),
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/DECISIONS.md](docs/DECISIONS.md). The interface is described in
[docs/design/README.md](docs/design/README.md); what contributors are told is in
[.github/CONTRIBUTING.md](.github/CONTRIBUTING.md), including the labels in use.

## Boundaries

- **Public repository.** No member data, no credentials, no screenshots of a real board, nothing specific to one
  forum. Test content is invented; the only passwords are the throwaway local ones in `tools/board/`.
- **Native search stays the search.** The extension never runs its own full-text search and never replaces
  `search.php`. The final search is the header form's ordinary GET submit.
- **Suggestions follow phpBB's visibility.** Every lookup in `search/suggester.php` applies the rules of
  `search.php`. A change there is not done until `tools/board/check-visibility.php` passes.
- **No core edits, no frontend framework, no external service, no dependency on `wolfsblvt/core`.**
- **Neutral look.** Templates and CSS target stock prosilver and expose custom properties; a board's own look
  belongs to its style, not here.
- **English and German** language files change together. Code, comments and documentation are English.

## Branches

```text
main:
  maintainer integration: direct allowed
  external contributions: PR required
  required pre-integration evidence: none
  required approval/review: none
  resolved conversations: no
  automatic CI: none
  automatic retained branch effects: none
  other pre-update evidence: none
```

`main` is the default branch. Until the phpBB 3.3 rebuild lands there it still holds the last phpBB 3.1 release
(1.0.2); the rebuild is on `feat/phpbb-3.3`, pushed as work proceeds, and replacing `main` with it is the owner's
call. `main` is protected against deletion and force pushes and keeps a linear history; pull requests land by
squash or rebase, never as a merge commit. Why this posture:
[docs/DECISIONS.md](docs/DECISIONS.md#main-takes-direct-maintainer-work-until-there-is-a-33-release).

Tags, releases and any submission to phpbb.com are the owner's separate decisions.

## Commands

```sh
docker compose -f tools/board/compose.yml up -d --build    # test board at http://localhost:8334/ (first start ~2 min)
docker compose -f tools/board/compose.yml exec -T -u www-data board php bin/phpbbcli.php cache:purge   # after template, CSS, JS, language or service changes
docker compose -f tools/board/compose.yml exec -T board php ext/wolfsblvt/advancedsearchbox/tools/board/check-visibility.php   # the check
docker compose -f tools/board/compose.yml down -v          # throw the board away
```

From Git Bash, prefix `exec` commands with `MSYS_NO_PATHCONV=1`. Details: [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md).
