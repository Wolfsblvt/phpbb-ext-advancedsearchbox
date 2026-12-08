# Design

## Meaning

The interface of the search box as it is currently built: its states, how scope is shown, what each key does, and
what it remembers. The owner accepted this design on 2026-12-09, with the answers recorded under
[Settled with the owner](#settled-with-the-owner). The screenshots are of the real extension on the local test
board (stock prosilver, invented German content), not mock-ups.

## States

### Closed

![Closed: the stock prosilver search box](01-closed.jpg)

Closed and unfiltered, the box is exactly prosilver's. Nothing is added to the header until it is used.

### Open

![Open on a topic page: scope and field choices](02-open.jpg)

Focusing the box widens it to the left over the header (nothing around it moves) and opens the panel, attached to
the box. Two rows of choices:

- **Suchen in / Search in**: *Überall*, and on a forum or topic page *Dieses Forum* and *Dieses Thema*. The header
  search stays board-wide unless one of these is chosen.
- **Durchsuchen / Look in**: posts and titles, titles only, first posts only. Inside one topic this row is
  disabled, because phpBB searches a topic's posts.

### Suggestions

![Typing "wan": topics, a forum, a member](03-suggestions.jpg)

From two characters on, up to six topics, three forums and four members appear, grouped, with the typed letters
marked. Each row has one main action: a topic or forum opens, a member becomes an author filter (**Beiträge
finden**). Forum and member rows carry a second action on the right: **Hier suchen** makes that forum the scope,
**Profil** opens the member's profile.

The first row is always the plain search for what was typed. No suggestion is preselected.

### Filters as chips

![Scope and author as chips inside the box](04-filters.jpg)

A chosen scope and an author appear as chips inside the box and stay there when the panel closes. Each chip
removes itself on click; Backspace in the empty field removes the last one. The first row spells out what Enter
will search.

### Recent searches and the pin

![Empty box on a forum page: recent searches, pinned forum scope](06-recent-and-pin.jpg)

With nothing typed, the panel lists the last six searches made in this browser; choosing one searches it again in
the scope shown, and *Verlauf löschen* empties the list.

The pin at the end of the *Suchen in* row appears while *Dieses Forum* or *Dieses Thema* is chosen. Pinned, every
page starts in its own forum or topic instead of *Überall*; a pinned topic scope starts in the forum on pages that
show no topic. The pin stores the kind of scope, never a particular forum or topic. The *Durchsuchen* choice is
remembered without a pin.

### phpBB's own forum and topic search boxes

The small *Forum durchsuchen…* and *Thema durchsuchen…* boxes on forum and topic pages hand over to the header box
with that scope already set. Their gear link, and the gear next to the header box, still open phpBB's full
advanced search page.

### Advanced search

*Erweiterte Suche* in the panel opens phpBB's advanced search page with the words, forum, fields and author from
the box filled in. Nothing is searched until that form is submitted.

### Phone

![Phone: a full-screen sheet](05-phone.jpg)

Below 700 px prosilver hides the header box and shows a search icon in the navigation bar. That icon opens the box
as a full-screen sheet with larger targets; titles may wrap to two lines. Without JavaScript the icon still leads
to the search page.

## Keys

| Key | Does |
| --- | --- |
| `/`, or `-` on a German keyboard | Jumps to the search from anywhere outside a text field. A German keyboard has `-` where a US keyboard has `/`, and needs Shift+7 for `/` itself; that one key works unshifted on both |
| `↓` `↑` | Move through the suggestions; one step past either end returns to the field |
| `→` `←` | On a forum or member row, switch between its two actions |
| `Enter` | Searches what was typed; on a row the arrows moved to, runs that row's chosen action |
| `Esc` | First leaves the highlighted row, then closes the panel |
| `Backspace` | In the empty field, removes the last chip |

## Behaviour that does not show in a screenshot

- **Loading.** A thin line runs along the top of the panel. Suggestions of the previous query stay in place,
  dimmed and not selectable, until the new ones arrive; rows never animate individually.
- **Failure.** If the suggestion request fails, the panel says so in one line and Enter still searches.
- **Nothing found.** One line says that no title or name matched and that Enter searches all posts.
- **Motion.** The box widens and the panel fades in over 160 ms. With *reduce motion* set in the operating system,
  every state is reached at once.
- **Too many requests, or a busy board.** Suggestions stay away without a message; the search is unaffected.
- **Storage.** Recent searches, the *Durchsuchen* choice and the pin are kept in the browser's local storage under
  one key and never sent to the board. Without storage the box starts fresh on every page.
- **Screen readers.** The field is a combobox with a listbox; the number of suggestions and the loading state are
  announced. Not yet tested with a screen reader.

## Settled with the owner

Answered by the owner on 2026-12-09; everything else in this document was accepted as shown.

1. **Member rows.** The member's posts are the main action, the profile the second.
2. **Remembering and pinning.** Both: the *Durchsuchen* choice is remembered, a forum or topic scope can be pinned.
3. **The `/` shortcut** stays, with an equivalent that needs no Shift on a German QWERTZ keyboard, which is what
   nearly all members of the first board use.
4. **phpBB's own forum and topic search boxes** open this box with the scope set. A link to phpBB's full advanced
   search page stays.
5. **Recent searches** are shown in the empty panel, kept in the browser only.

Member avatars are shown when a member has one; the test board has none, so the screenshots show initials.
