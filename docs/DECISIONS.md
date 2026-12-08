# Decisions

## Meaning

Choices whose reason cannot be read from the code, newest first. Each entry says what was decided, why, and what
was set aside.

## No upgrade path from the phpBB 3.1 version

2026-12-09, owner. The rebuild carries nothing over from 1.0.x: no migration reads the old extension's settings,
and a board that still runs it must disable it and delete its data first. The owner's reason was not recorded with
the decision. What makes it cheap: the old version needs phpBB 3.1 and the retired `wolfsblvt/core`, so no board
can run both, and the rebuild stores no settings. The README says so.

## The rebuild continues in the old repository, in the open

2026-12-09, owner. The phpBB 3.3 rebuild is built on top of the history of the original 2014 repository, renamed
from `advancedsearchbox` to `phpbb-ext-advancedsearchbox` and unarchived, on the branch `feat/phpbb-3.3`. `master`
stays at the last 3.1 release until the rebuild replaces it. A new private repository was the first plan and was
dropped: the extension is the same product, and the owner chose to "develop in the open". Tags, releases and a
submission to phpbb.com remain separate decisions.

## Licence is GPL-2.0-only

2026-12-08, owner. phpBB is GPL-2.0-only and an extension is a derived work of it, so a later or different
licence (AGPL-3.0 was the owner's general preference) is not possible here.

## Suggestions are title and name lookups, not a second search

2026-12-09. Suggestions match topic titles, forum names and member names with plain `LIKE` queries; the full-text
search stays where it is, behind Enter. Reason: typing must never consume the board's search flood interval or
load its search backend, and a title lookup answers in milliseconds even on a large board. Set aside: calling the
native search backend per keystroke, and any external index.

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
