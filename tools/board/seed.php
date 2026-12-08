<?php
/**
 * Fills the local test board with synthetic German forum content: forums, members, topics, one private
 * forum and one unapproved topic. Everything here is invented; no real member data is involved.
 *
 * Run inside the board container, once, after the board has installed itself:
 *   php ext/wolfsblvt/advancedsearchbox/tools/board/seed.php
 *
 * Local test board only. The member password below is a throwaway value for a board bound to localhost.
 */

if (PHP_SAPI !== 'cli')
{
	exit;
}

define('IN_PHPBB', true);
$phpbb_root_path = '/var/www/html/';
$phpEx = 'php';
require $phpbb_root_path . 'common.' . $phpEx;
require $phpbb_root_path . 'includes/functions_user.' . $phpEx;
require $phpbb_root_path . 'includes/functions_posting.' . $phpEx;
require $phpbb_root_path . 'includes/functions_admin.' . $phpEx;

const SEED_MEMBER_PASSWORD = 'asb-local-only';
const SEED_PUBLIC_FORUM_TEMPLATE = 2;	// "Your first forum" of a fresh install
const SEED_CATEGORY_TEMPLATE = 1;		// "Your first category"

$user->session_begin();
$auth->acl($user->data);
$user->setup();

$sql = 'SELECT forum_id FROM ' . FORUMS_TABLE . " WHERE forum_name = 'Plauderecke'";
$result = $db->sql_query($sql);
$already_seeded = (bool) $db->sql_fetchfield('forum_id');
$db->sql_freeresult($result);
if ($already_seeded)
{
	echo "seed: board is already seeded\n";
	exit(0);
}

/** Become another account for the posts that follow. */
function seed_act_as($user_id)
{
	global $db, $user, $auth;

	$sql = 'SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . (int) $user_id;
	$result = $db->sql_query($sql);
	$row = $db->sql_fetchrow($result);
	$db->sql_freeresult($result);

	$user->data = array_merge($user->data, $row);
	$user->ip = '127.0.0.1';
	$auth->acl($user->data);
}

/** Appends a forum to the nested set, as last child of its parent or as a new root. */
function seed_add_forum($name, $parent_id, $type, $description = '')
{
	global $db;

	if ($parent_id)
	{
		$sql = 'SELECT right_id FROM ' . FORUMS_TABLE . ' WHERE forum_id = ' . (int) $parent_id;
		$result = $db->sql_query($sql);
		$right_id = (int) $db->sql_fetchfield('right_id');
		$db->sql_freeresult($result);

		$db->sql_query('UPDATE ' . FORUMS_TABLE . ' SET left_id = left_id + 2 WHERE left_id > ' . $right_id);
		$db->sql_query('UPDATE ' . FORUMS_TABLE . ' SET right_id = right_id + 2 WHERE right_id >= ' . $right_id);
		$left_id = $right_id;
	}
	else
	{
		$result = $db->sql_query('SELECT MAX(right_id) AS right_id FROM ' . FORUMS_TABLE);
		$left_id = (int) $db->sql_fetchfield('right_id') + 1;
		$db->sql_freeresult($result);
	}

	$db->sql_query('INSERT INTO ' . FORUMS_TABLE . ' ' . $db->sql_build_array('INSERT', [
		'forum_name'		=> $name,
		'forum_desc'		=> $description,
		'forum_type'		=> $type,
		'parent_id'			=> (int) $parent_id,
		'left_id'			=> $left_id,
		'right_id'			=> $left_id + 1,
		'forum_parents'		=> '',
		'forum_rules'		=> '',
		'forum_flags'		=> FORUM_FLAG_POST_REVIEW + FORUM_FLAG_ACTIVE_TOPICS,
		'enable_indexing'	=> 1,
		'display_on_index'	=> 1,
	]));
	$forum_id = (int) $db->sql_nextid();

	copy_forum_permissions($type == FORUM_CAT ? SEED_CATEGORY_TEMPLATE : SEED_PUBLIC_FORUM_TEMPLATE, [$forum_id], false, false);

	return $forum_id;
}

function seed_post($forum_id, $forum_name, $subject, $text, $topic_id = 0, $time = 0, $visibility = false)
{
	$uid = $bitfield = $flags = '';
	generate_text_for_storage($text, $uid, $bitfield, $flags, true, true, true);

	$poll = [];
	$data = [
		'forum_id'			=> $forum_id,
		'topic_id'			=> $topic_id,
		'icon_id'			=> false,
		'enable_bbcode'		=> true,
		'enable_smilies'	=> true,
		'enable_urls'		=> true,
		'enable_sig'		=> true,
		'message'			=> $text,
		'message_md5'		=> md5($text),
		'bbcode_bitfield'	=> $bitfield,
		'bbcode_uid'		=> $uid,
		'post_edit_locked'	=> 0,
		'topic_title'		=> $subject,
		'notify_set'		=> false,
		'notify'			=> false,
		'post_time'			=> $time,
		'forum_name'		=> $forum_name,
		'enable_indexing'	=> true,
	];
	if ($visibility !== false)
	{
		$data['force_visibility'] = $visibility;
	}

	submit_post($topic_id ? 'reply' : 'post', $subject, '', POST_NORMAL, $poll, $data);

	return (int) $data['topic_id'];
}

function seed_group_id($name)
{
	global $db;

	$result = $db->sql_query('SELECT group_id FROM ' . GROUPS_TABLE . " WHERE group_name = '" . $db->sql_escape($name) . "'");
	$group_id = (int) $db->sql_fetchfield('group_id');
	$db->sql_freeresult($result);

	return $group_id;
}

// ---------------------------------------------------------------- board settings

$config->set('sitename', 'Testforum');
$config->set('site_desc', 'Lokales Testboard für die Advanced Search Box');
$config->set('new_member_post_limit', 0);
$config->set('flood_interval', 0);
$config->set('board_timezone', 'Europe/Berlin');

if (file_exists($phpbb_root_path . 'language/de/iso.txt'))
{
	$db->sql_query('INSERT INTO ' . LANG_TABLE . ' ' . $db->sql_build_array('INSERT', [
		'lang_iso'			=> 'de',
		'lang_dir'			=> 'de',
		'lang_english_name'	=> 'German (Casual Honorifics)',
		'lang_local_name'	=> 'Deutsch (Du)',
		'lang_author'		=> 'phpBB.de',
	]));
	$config->set('default_lang', 'de');
	$config->set('default_dateformat', 'D j. M Y, H:i');
	$db->sql_query('UPDATE ' . USERS_TABLE . " SET user_lang = 'de', user_dateformat = 'D j. M Y, H:i', user_timezone = 'Europe/Berlin'");
}

// ---------------------------------------------------------------- members

$registered = seed_group_id('REGISTERED');
$moderators = seed_group_id('GLOBAL_MODERATORS');
$admins = seed_group_id('ADMINISTRATORS');
$password_hash = $phpbb_container->get('passwords.manager')->hash(SEED_MEMBER_PASSWORD);

$members = [];
$names = ['Mondkatze', 'Wolkenfänger', 'Pixelfee', 'Wanderfalke', 'Wortakrobat', 'Wollsocke', 'Kaffeetasse42', 'Sternschnuppe', 'Leuchtturm', 'Waldschrat', 'Wintermärchen', 'Kartoffelkönig'];
foreach ($names as $name)
{
	$members[$name] = user_add([
		'username'			=> $name,
		'user_password'		=> $password_hash,
		'user_email'		=> strtolower(preg_replace('/[^a-z0-9]/i', '', $name)) . '@example.test',
		'group_id'			=> $registered,
		'user_type'			=> USER_NORMAL,
		'user_lang'			=> $config['default_lang'],
		'user_timezone'		=> 'Europe/Berlin',
		'user_dateformat'	=> $config['default_dateformat'],
	]);
}
group_user_add($moderators, [$members['Leuchtturm']], false, false, true);

// ---------------------------------------------------------------- forums

$forums = [];
$tree = [
	'Community' => [
		'Ankündigungen'		=> 'Neuigkeiten rund ums Forum',
		'Vorstellungsrunde'	=> 'Neu hier? Sag Hallo!',
		'Plauderecke'		=> 'Alles, was sonst nirgends hinpasst',
	],
	'Hobby & Technik' => [
		'Computer & Internet'	=> 'Hardware, Software und das Netz',
		'Spiele'				=> 'Am Bildschirm und am Tisch',
		'Musik & Film'			=> 'Was läuft bei euch?',
		'Wandern & Draußen'		=> 'Touren, Ausrüstung, Wetter',
	],
	'Intern' => [
		'Moderatoren-Lounge'	=> 'Nur für das Team',
	],
];
foreach ($tree as $category => $children)
{
	$category_id = seed_add_forum($category, 0, FORUM_CAT);
	foreach ($children as $name => $description)
	{
		$forums[$name] = seed_add_forum($name, $category_id, FORUM_POST, $description);
	}
}
$forums['Brettspiele'] = seed_add_forum('Brettspiele', $forums['Spiele'], FORUM_POST, 'Würfel, Karten, Meeples');

// The private forum: only administrators keep any permission in it.
$private_forum = $forums['Moderatoren-Lounge'];
$db->sql_query('DELETE FROM ' . ACL_GROUPS_TABLE . ' WHERE forum_id = ' . $private_forum . ' AND group_id <> ' . $admins);
$db->sql_query('DELETE FROM ' . ACL_USERS_TABLE . ' WHERE forum_id = ' . $private_forum);

$cache->destroy('sql', FORUMS_TABLE);
$auth->acl_clear_prefetch();

// ---------------------------------------------------------------- topics

$day = 86400;
$now = time();
$topics = [
	// forum, author, title, days ago, replies
	['Ankündigungen', 'Leuchtturm', 'Wartungsarbeiten am Wochenende', 2, 1],
	['Ankündigungen', 'Leuchtturm', 'Neue Suchbox im Forum – eure Meinung?', 1, 4],
	['Vorstellungsrunde', 'Mondkatze', 'Hallo aus Hamburg!', 40, 3],
	['Vorstellungsrunde', 'Waldschrat', 'Ein Wanderer stellt sich vor', 12, 2],
	['Plauderecke', 'Wortakrobat', 'Wortspiele, die keiner braucht', 300, 6],
	['Plauderecke', 'Kaffeetasse42', 'Was trinkt ihr gerade? (Kaffee-Thread)', 5, 5],
	['Plauderecke', 'Sternschnuppe', 'Wolken beobachten – der entspannte Thread', 18, 2],
	['Plauderecke', 'Wollsocke', 'Winter ist da: Wollsocken oder Hausschuhe?', 3, 4],
	['Plauderecke', 'Kartoffelkönig', 'Das beste Rezept für Bratkartoffeln', 60, 3],
	['Computer & Internet', 'Pixelfee', 'Welches Linux für einen alten Laptop?', 25, 5],
	['Computer & Internet', 'Wanderfalke', 'WLAN bricht ständig ab – Router oder Provider?', 8, 3],
	['Computer & Internet', 'Pixelfee', 'Webseite selbst bauen: Wo anfangen?', 90, 2],
	['Computer & Internet', 'Wolkenfänger', 'Wolke oder eigene Festplatte? Backups richtig machen', 14, 4],
	['Computer & Internet', 'Kaffeetasse42', 'Windows-Update hängt bei 87 %', 1, 1],
	['Spiele', 'Wolkenfänger', 'Welches Spiel hat euch zuletzt überrascht?', 6, 3],
	['Spiele', 'Pixelfee', 'Wolfenstein, Witcher & Co: Eure Klassiker', 200, 5],
	['Brettspiele', 'Wollsocke', 'Werwölfe von Düsterwald – Runde 12', 4, 6],
	['Brettspiele', 'Kartoffelkönig', 'Spieleabend: Was kommt bei euch auf den Tisch?', 30, 2],
	['Musik & Film', 'Sternschnuppe', 'Der „Was hört ihr gerade?“-Thread', 2, 6],
	['Musik & Film', 'Wintermärchen', 'Weihnachtsfilme, die man wirklich sehen kann', 7, 3],
	['Musik & Film', 'Wortakrobat', 'Western-Empfehlungen gesucht', 120, 1],
	['Wandern & Draußen', 'Waldschrat', 'Wanderung im Harz: Tourenvorschläge', 10, 4],
	['Wandern & Draußen', 'Wanderfalke', 'Wetterfeste Jacke unter 150 € gesucht', 21, 2],
	['Wandern & Draußen', 'Waldschrat', 'Wolfssichtung im Wald – was tun?', 45, 3],
];
$reply_texts = [
	'Guter Punkt, das sehe ich ähnlich.',
	'Hat bei mir leider nicht funktioniert, ich probiere es am Wochenende noch einmal.',
	'Danke für den Tipp!',
	'Dazu gab es doch schon mal einen Thread, oder?',
	'Ich bin dabei.',
	'Kann ich bestätigen, läuft seit Wochen ohne Probleme.',
];
$repliers = array_keys($members);
$topic_ids = [];

foreach ($topics as $index => $topic)
{
	list($forum, $author, $title, $age, $replies) = $topic;

	seed_act_as($members[$author]);
	$topic_id = seed_post($forums[$forum], $forum, $title, 'Dies ist ein erfundener Beitrag für das Testboard. Thema: ' . $title);

	for ($i = 0; $i < $replies; $i++)
	{
		seed_act_as($members[$repliers[($index + $i * 5 + 3) % count($repliers)]]);
		seed_post($forums[$forum], $forum, 'Re: ' . $title, $reply_texts[($index + $i) % count($reply_texts)], $topic_id);
	}

	// submit_post() stamps everything with the current time; spread the posts over the topic's invented age.
	$result = $db->sql_query('SELECT post_id FROM ' . POSTS_TABLE . ' WHERE topic_id = ' . $topic_id . ' ORDER BY post_id');
	$post_ids = array_column($db->sql_fetchrowset($result), 'post_id');
	$db->sql_freeresult($result);
	foreach ($post_ids as $position => $post_id)
	{
		$post_time = $now - (int) ($age * $day * (1 - $position / max(1, count($post_ids)) * 0.9)) - ($index * 977) % 30000;
		$db->sql_query('UPDATE ' . POSTS_TABLE . ' SET post_time = ' . $post_time . ' WHERE post_id = ' . (int) $post_id);
	}
	$topic_ids[] = $topic_id;
}
sync('topic', 'topic_id', $topic_ids, true);
sync('forum', '', '', false, true);

// What a guest or ordinary member must never be offered: a topic in the private forum, and a public
// topic that is still waiting for approval.
seed_act_as(2);
seed_post($private_forum, 'Moderatoren-Lounge', 'Geheimakte Wolpertinger: interne Absprache', 'Nur für das Team sichtbar.', 0, $now - 3 * $day);
seed_act_as($members['Wintermärchen']);
seed_post($forums['Plauderecke'], 'Plauderecke', 'Wartet auf Freigabe: Wunschzettel-Spam', 'Dieser Beitrag wurde noch nicht freigegeben.', 0, $now - 3600, ITEM_UNAPPROVED);

$cache->purge();
echo "seed: done\n";
