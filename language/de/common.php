<?php
/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'ASB_SCOPE_LABEL'	=> 'Suchen in',
	'ASB_SCOPE_BOARD'	=> 'Überall',
	'ASB_SCOPE_FORUM'	=> 'Dieses Forum',
	'ASB_SCOPE_TOPIC'	=> 'Dieses Thema',
	'ASB_SCOPE_FORUM_NAMED'	=> 'Forum: %s',
	'ASB_FIELDS_LABEL'	=> 'Durchsuchen',
	'ASB_FIELDS_ALL'	=> 'Beiträge und Titel',
	'ASB_FIELDS_TITLES'	=> 'Nur Titel',
	'ASB_FIELDS_FIRST_POST'	=> 'Nur erste Beiträge',
	'ASB_CHIP_FORUM'	=> 'in %s',
	'ASB_CHIP_TOPIC'	=> 'in diesem Thema',
	'ASB_CHIP_AUTHOR'	=> 'von %s',
	'ASB_CHIP_REMOVE'	=> 'Filter entfernen: %s',
	'ASB_ACTION_SEARCH'	=> 'Nach „%s“ suchen',
	'ASB_ACTION_AUTHOR_POSTS'	=> 'Alle Beiträge von %s anzeigen',
	'ASB_GROUP_TOPICS'	=> 'Themen',
	'ASB_GROUP_FORUMS'	=> 'Foren',
	'ASB_GROUP_MEMBERS'	=> 'Mitglieder',
	'ASB_DO_OPEN'	=> 'Öffnen',
	'ASB_DO_PROFILE'	=> 'Profil',
	'ASB_DO_SEARCH_HERE'	=> 'Hier suchen',
	'ASB_DO_POSTS'	=> 'Beiträge finden',
	'ASB_HINT_EMPTY'	=> 'Themen, Foren und Mitglieder erscheinen beim Tippen.',
	'ASB_HINT_EMPTY_TOPIC'	=> 'Tippe, was du in diesem Thema suchst.',
	'ASB_HINT_NONE'	=> 'Kein Thema, Forum oder Mitglied mit diesem Namen. Enter durchsucht alle Beiträge.',
	'ASB_HINT_ERROR'	=> 'Vorschläge sind gerade nicht verfügbar. Enter sucht trotzdem.',
	'ASB_STATUS_ONE'	=> '1 Vorschlag',
	'ASB_STATUS_MANY'	=> '%d Vorschläge',
	'ASB_STATUS_LOADING'	=> 'Vorschläge werden geladen',
	'ASB_ADVANCED'	=> 'Erweiterte Suche',
	'ASB_KEY_SELECT'	=> 'wählen',
	'ASB_KEY_MORE'	=> 'mehr',
	'ASB_KEY_SEARCH'	=> 'suchen',
	'ASB_KEY_CLOSE'	=> 'schließen',
	'ASB_CLOSE'	=> 'Suche schließen',
	'ASB_PLACEHOLDER_MORE'	=> 'Wörter ergänzen (optional)…',
	'ASB_LIST_LABEL'	=> 'Suchvorschläge',
	'ASB_PIN_FORUM'	=> 'Immer im aktuellen Forum beginnen',
	'ASB_PIN_TOPIC'	=> 'Immer im aktuellen Thema beginnen',
	'ASB_PIN_REMOVE'	=> 'Angepinnt. Klicken, um wieder überall zu beginnen',
	'ASB_GROUP_RECENT'	=> 'Zuletzt gesucht',
	'ASB_RECENT_CLEAR'	=> 'Verlauf löschen',
	'ASB_DO_SEARCH'	=> 'Suchen',
	'ASB_SHORTCUT'	=> 'Suche (Taste - oder /)',
	'ASB_TOPIC_REPLIES'	=> [
		1	=> '%d Antwort',
		2	=> '%d Antworten',
	],
	'ASB_MEMBER_POSTS'	=> [
		1	=> '%d Beitrag',
		2	=> '%d Beiträge',
	],
]);
