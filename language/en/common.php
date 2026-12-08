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
	'ASB_SCOPE_LABEL'	=> 'Search in',
	'ASB_SCOPE_BOARD'	=> 'Everywhere',
	'ASB_SCOPE_FORUM'	=> 'This forum',
	'ASB_SCOPE_TOPIC'	=> 'This topic',
	'ASB_SCOPE_FORUM_NAMED'	=> 'Forum: %s',
	'ASB_FIELDS_LABEL'	=> 'Look in',
	'ASB_FIELDS_ALL'	=> 'Posts and titles',
	'ASB_FIELDS_TITLES'	=> 'Titles only',
	'ASB_FIELDS_FIRST_POST'	=> 'First posts only',
	'ASB_CHIP_FORUM'	=> 'in %s',
	'ASB_CHIP_TOPIC'	=> 'in this topic',
	'ASB_CHIP_AUTHOR'	=> 'by %s',
	'ASB_CHIP_REMOVE'	=> 'Remove filter: %s',
	'ASB_ACTION_SEARCH'	=> 'Search for “%s”',
	'ASB_ACTION_AUTHOR_POSTS'	=> 'Show all posts by %s',
	'ASB_GROUP_TOPICS'	=> 'Topics',
	'ASB_GROUP_FORUMS'	=> 'Forums',
	'ASB_GROUP_MEMBERS'	=> 'Members',
	'ASB_DO_OPEN'	=> 'Open',
	'ASB_DO_PROFILE'	=> 'Profile',
	'ASB_DO_SEARCH_HERE'	=> 'Search here',
	'ASB_DO_POSTS'	=> 'Find posts',
	'ASB_HINT_EMPTY'	=> 'Topics, forums and members appear as you type.',
	'ASB_HINT_EMPTY_TOPIC'	=> 'Type what you are looking for in this topic.',
	'ASB_HINT_NONE'	=> 'No topic, forum or member with that name. Enter searches all posts.',
	'ASB_HINT_ERROR'	=> 'Suggestions are unavailable right now. Enter still searches.',
	'ASB_STATUS_ONE'	=> '1 suggestion',
	'ASB_STATUS_MANY'	=> '%d suggestions',
	'ASB_STATUS_LOADING'	=> 'Loading suggestions',
	'ASB_ADVANCED'	=> 'Advanced search',
	'ASB_KEY_SELECT'	=> 'select',
	'ASB_KEY_MORE'	=> 'more',
	'ASB_KEY_SEARCH'	=> 'search',
	'ASB_KEY_CLOSE'	=> 'close',
	'ASB_CLOSE'	=> 'Close search',
	'ASB_PLACEHOLDER_MORE'	=> 'Add words (optional)…',
	'ASB_LIST_LABEL'	=> 'Search suggestions',
	'ASB_PIN_FORUM'	=> 'Always start in the current forum',
	'ASB_PIN_TOPIC'	=> 'Always start in the current topic',
	'ASB_PIN_REMOVE'	=> 'Pinned. Click to start everywhere again',
	'ASB_GROUP_RECENT'	=> 'Recent searches',
	'ASB_RECENT_CLEAR'	=> 'Clear',
	'ASB_DO_SEARCH'	=> 'Search',
	'ASB_SHORTCUT'	=> 'Search (press /)',
	'ASB_TOPIC_REPLIES'	=> [
		1	=> '%d reply',
		2	=> '%d replies',
	],
	'ASB_MEMBER_POSTS'	=> [
		1	=> '%d post',
		2	=> '%d posts',
	],
]);
