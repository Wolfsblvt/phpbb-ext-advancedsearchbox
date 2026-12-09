# Project map

## Meaning

Where things are in this repository and which part owns which responsibility. The repository root is the
extension's root, as phpBB expects under `ext/wolfsblvt/advancedsearchbox/`.

## Extension

| Path | Owns |
| --- | --- |
| `composer.json` | Package name, licence, supported phpBB range |
| `config/services.yml`, `config/routing.yml` | The three services and the one route (`/advancedsearchbox/suggest`) |
| `search/suggester.php` | Every lookup and every permission rule: who may search, which forums are excluded, topic, forum and member suggestions |
| `controller/suggest.php` | The JSON endpoint: no-store headers, the rate limit, the busy-board answer |
| `event/listener.php` | Tells the page which forum and topic it shows and hands the script its strings and URLs |
| `language/en/common.php`, `language/de/common.php` | All text |
| `styles/prosilver/template/event/` | The two template hooks: stylesheet, and configuration plus script next to the header search box |
| `styles/prosilver/template/js/advancedsearchbox.js` | The whole interaction: state, rendering, keyboard, suggestions, phone sheet, and what the browser remembers |
| `styles/prosilver/template/js/advancedsearchform.js` | On phpBB's advanced search page, fills the form from the link the box made |
| `styles/prosilver/theme/advancedsearchbox.css` | The look, driven by `--asb-*` custom properties on `.asb-host` |

The script enhances prosilver's own `#search-box` form in place. It holds one state object (scope, fields, author,
suggestions, active row); rendering reads that state and writes hidden form fields, so the search itself is the
form's ordinary submit to `search.php`.

## Around it

| Path | Owns |
| --- | --- |
| `tools/board/` | The local test board (Docker), its synthetic content (`seed.php`) and the visibility check (`check-visibility.php`) |
| `docs/design/` | The design description and the screenshots it refers to |
| `docs/` | Vision, architecture, decisions, development guide, this map |
| `.github/` | What GitHub shows contributors: contributing guide, security policy, issue forms, pull-request template |

`docs/`, `tools/`, `.github/` and `AGENTS.md` are excluded from a packaged release (`.gitattributes`). The
licence file is `license.txt`, not `LICENSE`, because that is the name phpBB expects in an extension.
