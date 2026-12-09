# Security

## Meaning

How to report a security problem in Advanced Search Box privately, which versions are looked after, and what a
reporter can expect.

## Reporting

Please do not open a public issue for a security problem. Use GitHub's private reporting instead:
[report a vulnerability](https://github.com/Wolfsblvt/phpbb-ext-advancedsearchbox/security/advisories/new).
The report is visible only to you and the maintainer.

Most useful is what an attacker could learn or do, the phpBB version and configuration, and the steps to
reproduce it. The case this extension is most exposed to is a suggestion that shows a topic, forum or member the
viewer could not find through phpBB's own search; anything of that kind is a security problem here, not a bug.

## What to expect

This is a one-person project maintained in spare time. Reports are read and answered as soon as that allows;
there is no guaranteed response time and no bounty. A confirmed problem is fixed before its details are made
public, and the reporter is credited unless they prefer not to be.

## Versions

| Version | Looked after |
| --- | --- |
| The phpBB 3.3 rebuild (2.x, not yet released) | Yes |
| 1.0.x for phpBB 3.1 | No. It needs a phpBB version that itself no longer receives fixes |

Problems in phpBB itself belong to the [phpBB security tracker](https://tracker.phpbb.com/projects/SECURITY/).
