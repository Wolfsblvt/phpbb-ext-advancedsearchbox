# Design

## Meaning

The interface of the search box as it is currently built: its states, how scope is shown, what each key does, and
the questions that are still open. This is a proposal until the owner has accepted it; the screenshots are of the
real extension on the local test board (stock prosilver, invented German content), not mock-ups.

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
marked. Each row has one main action (open the topic or forum, visit the profile). Forum and member rows carry a
second action on the right: **Hier suchen** makes that forum the scope, **Beiträge** makes that member an author
filter.

The first row is always the plain search for what was typed. No suggestion is preselected.

### Filters as chips

![Scope and author as chips inside the box](04-filters.jpg)

A chosen scope and an author appear as chips inside the box and stay there when the panel closes. Each chip
removes itself on click; Backspace in the empty field removes the last one. The first row spells out what Enter
will search.

### Phone

![Phone: a full-screen sheet](05-phone.jpg)

Below 700 px prosilver hides the header box and shows a search icon in the navigation bar. That icon opens the box
as a full-screen sheet with larger targets; titles may wrap to two lines. Without JavaScript the icon still leads
to the search page.

## Keys

| Key | Does |
| --- | --- |
| `/` | Jumps to the search from anywhere outside a text field |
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
- **Screen readers.** The field is a combobox with a listbox; the number of suggestions and the loading state are
  announced. Not yet tested with a screen reader.

## Open questions

1. **Member rows.** Main action *Profil*, second action *Beiträge* (author filter). Should the more useful one for
   a search box, the member's posts, be the main action instead?
2. **Remembering choices.** The 2014 version could pin a favourite search. Should the box remember the last
   *Durchsuchen* choice per browser? A topic or forum scope is never carried to another page.
3. **The `/` shortcut.** Common on the web, but Firefox uses it for quick find.
4. **phpBB's own "search this forum / topic" boxes** on forum and topic pages are untouched. They could open this
   box with the scope already set.
5. **Recent searches** in the empty panel, kept in the browser only.
6. **Member avatars** are shown when a member has one; the test board has none, so the screenshots show initials.
