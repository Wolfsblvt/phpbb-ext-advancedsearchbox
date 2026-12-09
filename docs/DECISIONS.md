# Decisions

## Meaning

Choices whose reason cannot be read from the code, newest first. Each entry says what was decided, why, and what
was set aside.

## `main` takes direct maintainer work until there is a 3.3 release

2026-12-09, owner. The default branch was renamed from `master` to `main`, the owner's standard. The maintainer
may integrate into it directly; outside contributions come as pull requests; nothing is required before
integration and there is no CI. Reason: the repository is public but founder-controlled, has one maintainer and
no release for phpBB 3.3, so nobody depends on its source yet. This changes by itself at the first official 3.3
release or once boards visibly rely on the extension: from then on a pull request is the ordinary route for
maintainer work too. Deletion, force pushes and merge commits are blocked on `main` from the start.

## No upgrade path from the phpBB 3.1 version

2026-12-09, owner. The rebuild carries nothing over from 1.0.x: no migration reads the old extension's settings,
and a board that still runs it must disable it and delete its data first. The owner's reason was not recorded with
the decision. What makes it cheap: the old version needs phpBB 3.1 and the retired `wolfsblvt/core`, so no board
can run both, and the rebuild stores no settings. The README says so.

## The rebuild continues in the old repository, in the open

2026-12-09, owner. The phpBB 3.3 rebuild is built on top of the history of the original 2014 repository, renamed
from `advancedsearchbox` to `phpbb-ext-advancedsearchbox` and unarchived, on the branch `feat/phpbb-3.3`. `main`
(then still called `master`) stays at the last 3.1 release until the rebuild replaces it. A new private repository was the first plan and was
dropped: the extension is the same product, and the owner chose to "develop in the open". Tags, releases and a
submission to phpbb.com remain separate decisions.

## Licence is GPL-2.0-only

2026-12-08, owner. phpBB is GPL-2.0-only and an extension is a derived work of it, so a later or different
licence (AGPL-3.0 was the owner's general preference) is not possible here.

## Suggestions are title and name lookups, not a second search

2026-12-09. Suggestions match topic titles, forum names and member names with plain `LIKE` queries; the full-text
search stays where it is, behind Enter. Reason: typing must never consume the board's search flood interval or
load its search backend. Set aside: calling the native search backend per keystroke, and any external index.

Measured on 2026-12-09 on the local test board (MariaDB 10.11): a suggestion request takes about 0.1 s with a few
dozen topics and 0.65 to 0.9 s with 200,000 topics and 50,000 members, because neither title nor name lookup can
use an index. That is acceptable for a medium board and slow for a very large one; if a real board shows it, the
lookup is the thing to revisit, not the decision to keep typing away from the search backend.

## What the box remembers lives in the browser

2026-12-09, owner: the box remembers the last *look in* choice, can pin a forum or topic scope, and shows recent
searches. All three are kept in the browser's local storage, not in the database. Reason: they are conveniences
of one device, they need no table, no migration and no settings page, and a guest gets them too. The pin stores
the kind of scope (forum or topic), never an id, so it always means the page being viewed. Set aside: per-member
storage on the board, which would follow a member across devices at the cost of a schema.

## Suggestions step aside under load

2026-12-09. The suggestion endpoint answers at most 40 requests per address in 10 seconds (counted in phpBB's
cache) and not at all while the server load is above the board's own search load limit; the script then shows no
suggestions and no error. Reason: suggestions must not consume the search flood interval, so they need their own
brake against a script walking the board's titles and names. The numbers leave a fast typist several times the
room they need. Set aside: a per-session count (a script simply drops its cookie) and an administration setting
for the numbers (nobody has needed one).

## Visibility is taken from search.php, not re-invented

2026-12-09. The suggester excludes the same forums `search.php` excludes (no read permission, no search
permission, unentered forum password) and uses phpBB's own `content_visibility` for approval state. Members are
suggested under the member list's permission (`u_viewprofile`). `tools/board/check-visibility.php` compares the
suggestions of five identities with expectations and with the native title search. Reason: the one promise that
must never break is that a suggestion shows nothing a normal search would not.

## The stock form is enhanced, not replaced

2026-12-09. The script adds to prosilver's `#search-box` form and submits it normally. Reason: without JavaScript,
with a failing suggestion request or with another extension in the header, the search still works; and the results
page, its paging and its permissions stay phpBB's. Set aside: an own results overlay.

## Enter belongs to the search

2026-12-09. No suggestion is preselected. Enter submits what was typed unless the arrow keys (or the pointer)
moved onto a suggestion first. Reason: a search box that sometimes opens a topic instead of searching cannot be
trusted with a quick Enter.

## The repository root is the extension root

2026-12-09. As in the 2014 repository and as phpBB's tooling expects. Documentation and the test board live in
`docs/` and `tools/` beside the extension files and are excluded from release archives.
