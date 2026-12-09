# Architecture

## Meaning

How Advanced Search Box is put together across its files: which part runs where, what crosses between browser and
board, and the rules that must hold wherever the code changes. The organising idea is that the extension never
searches. It decorates phpBB's own search form and answers one small question on the side: which titles and names
match what is being typed, for this viewer.

## Components

| Component | Runs | Responsibility | Talks to |
| --- | --- | --- | --- |
| `event/listener.php` | Board, every page | Tells the page which forum and topic it shows; hands the script its URLs and strings | Template (`ASB_CONFIG`) |
| Template events in `styles/prosilver/template/event/` | Board, every page | Load the stylesheet and, next to the header search box, the configuration and the script | The two scripts |
| `styles/prosilver/template/js/advancedsearchbox.js` | Browser | The whole interaction on top of prosilver's `#search-box` form | Suggestion endpoint; browser local storage |
| `styles/prosilver/template/js/advancedsearchform.js` | Browser, advanced search page only | Fills phpBB's advanced search form from the link the box made | Nothing; reads the URL fragment |
| `controller/suggest.php` | Board, `/advancedsearchbox/suggest` | The JSON endpoint: no-store headers, rate limit, busy-board answer | `search/suggester.php`, phpBB cache |
| `search/suggester.php` | Board | Every lookup and every permission rule | Database, phpBB auth and content visibility |

## A search end to end

1. A page is rendered. The listener notes the forum and topic being viewed and writes them, the endpoint URL and
   the language strings into a hidden element next to the header search box.
2. The script finds prosilver's search form and enhances it in place. Its state (scope, fields, author, active
   row) lives in one object; every render writes that state into hidden fields of the same form.
3. While the member types, the script asks the endpoint (`?q=…`, plus the forum or topic in scope) after a short
   pause, cancels requests that are overtaken, and shows the answer. The endpoint checks that the viewer may
   search at all, applies the rate limit, and lets the suggester run three `LIKE` lookups: topic titles, forum
   names, member names.
4. Enter submits the form as an ordinary GET to `search.php` with phpBB's own parameters (`keywords`, `fid[]`,
   `t`, `sf`, `sr`, `author_id`). From here on everything is phpBB: results, flood interval, permissions.

The advanced-search link takes a different exit: it carries the box's state in a URL fragment, which never reaches
the server, and the second script fills phpBB's form from it.

## Data and storage

The extension stores nothing on the board: no table, no configuration entry, no migration. The rate limit counts
requests per address in phpBB's cache for twenty seconds. In the browser, one local-storage key (`asb`) holds the
last *look in* choice, the pinned kind of scope and the last six searches; it is never sent to the board.

## Boundaries

- **Browser to board:** one read-only GET endpoint. It answers with `Cache-Control: private, no-store`, because
  the answer depends on who asks.
- **Extension to phpBB:** services from phpBB's container only (auth, config, content visibility, database, user,
  cache). No phpBB file is changed and no phpBB function is overridden.
- **Nothing else.** No third-party script, font, service or request.

## Invariants

- A suggestion never shows a topic, forum or member the viewer could not find through phpBB's own search. The
  rules are those of `search.php` (forums without read or search permission, passworded forums not entered,
  content visibility for unapproved and soft-deleted topics, profile permission for members) and live in one
  place, `search/suggester.php`. `tools/board/check-visibility.php` compares the two for five kinds of viewer.
- Enter searches what was typed. A suggestion takes Enter only after the arrow keys moved to it.
- Without JavaScript, and if the script fails, the header form is the stock one and works.
- Typing never touches the search backend or the search flood interval.
- A pinned scope stores a kind (forum or topic), never an id.

## Known compromises

- Title and name lookups cannot use an index, so their cost grows with the board: measured at 0.65 to 0.9 seconds
  per request with 200,000 topics. See [DECISIONS.md](DECISIONS.md#suggestions-are-title-and-name-lookups-not-a-second-search).
- Only stock prosilver is styled. Another style that keeps prosilver's `#search-box` markup will work and may look
  out of place; one that replaces the markup leaves the stock box untouched.
- The rate limit counts per address, so members behind one shared address share one allowance.
