# Vision

## Meaning

What Advanced Search Box is for, whom it serves and what it deliberately is not. Current design detail lives in
[design/README.md](design/README.md); reasons for individual choices live in [DECISIONS.md](DECISIONS.md).

## The promise

**Find the conversation, the place or the person you meant, without learning the advanced-search form.**

A forum's value is its accumulated history, and the header search box is the door to it. phpBB already has a
capable search: keywords, authors, forum and topic scope, title and first-post search, all permission-aware. Most
members never find those options, because they sit on a separate form. This extension brings them to where the
member already is, and adds the one thing the form cannot do: answer while typing.

## What it is

- A scope control that is always visible: everywhere, this forum, this topic.
- Real suggestions for topics, forums and members, each with enough context to recognise.
- A dependable ordinary search: Enter searches what was typed, on phpBB's own results page.
- Usable by keyboard alone and on a phone; motion that explains a change of state and disappears for people who
  ask for reduced motion.
- German and English from the start.

## What it is not

- Not a search engine. It does not index, rank posts or replace the board's search backend.
- Not a way around permissions. It shows nothing a normal search would not show the same person.
- Not a theme. It looks at home on stock prosilver and lets a board's style do the rest.

## Destination and first tranche

The destination is a published, maintained extension for current phpBB that any board can install. The rebuild for
phpBB 3.3 on stock prosilver is the first tranche. Still ahead, in no fixed order: settling the design with the
owner, a rate limit for the suggestion endpoint, qualification against the MySQL full-text backend at real forum
size, carrying the scope and words into the advanced-search form, packaging and a supported-version statement.

## Origin

Wolfsblvt wrote Advanced SearchBox in 2014 for phpBB 3.1 and his own forum: a dropdown beside the header search
that chose what to search (this topic, this forum, titles, first posts, an author, members) and could pin a
favourite. Versions 1.0.0 to 1.0.2 are on `master`. It depended on a shared `wolfsblvt/core` extension that no
longer exists, and the repository was archived.

In December 2026, while that forum was being renewed on phpBB 3.3, the old extensions were reviewed. This one was
judged the most distinct of the set, and the owner chose to give it the most attention of all of them. He also
decided to continue it in this repository, renamed to `phpbb-ext-advancedsearchbox`, and to develop it in the
open. The rebuild keeps the idea, scope without the advanced form, and replaces the implementation.

Why it mattered to him personally in 2014 is his to add.
