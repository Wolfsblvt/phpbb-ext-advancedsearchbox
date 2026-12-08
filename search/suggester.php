<?php
/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace wolfsblvt\advancedsearchbox\search;

/**
 * Finds topics, forums and members matching what is being typed into the search box.
 *
 * Every lookup applies the rules of phpBB's own search page (search.php), so a suggestion can never name
 * something its viewer would not find through an ordinary search.
 */
class suggester
{
	const MIN_QUERY_LENGTH = 2;
	const MAX_QUERY_LENGTH = 64;
	const MAX_WORDS = 5;

	const LIMIT_TOPICS = 6;
	const LIMIT_FORUMS = 3;
	const LIMIT_MEMBERS = 4;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\content_visibility */
	protected $content_visibility;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var int[]|null Forums whose content this viewer may not search; resolved once per request */
	protected $excluded_forum_ids;

	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\content_visibility $content_visibility, \phpbb\db\driver\driver_interface $db, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->content_visibility = $content_visibility;
		$this->db = $db;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * The condition under which phpBB shows its search box at all (S_DISPLAY_SEARCH).
	 *
	 * @return bool
	 */
	public function may_search()
	{
		return $this->config['load_search'] && $this->auth->acl_get('u_search') && $this->auth->acl_getf_global('f_search');
	}

	/**
	 * phpBB switches its search off above a configured server load; suggestions follow the same switch.
	 *
	 * @return bool
	 */
	public function board_is_busy()
	{
		return $this->user->load && $this->config['limit_search_load'] && $this->user->load > (float) $this->config['limit_search_load'];
	}

	/**
	 * Whether the viewer may search inside one forum, as viewforum.php and viewtopic.php decide it.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	public function may_search_forum($forum_id)
	{
		return $this->may_search() && $this->auth->acl_get('f_search', $forum_id) && !in_array((int) $forum_id, $this->excluded_forum_ids(), true);
	}

	/**
	 * The same permission the member list asks for before it shows anyone.
	 *
	 * @return bool
	 */
	public function may_see_members()
	{
		return (bool) $this->auth->acl_gets('u_viewprofile', 'a_user', 'a_useradd', 'a_userdel');
	}

	/**
	 * @param string $query    As typed; already passed through phpBB's request class (HTML-escaped UTF-8)
	 * @param int    $forum_id Restrict topic suggestions to this forum and its subforums; 0 for the whole board
	 * @param int    $topic_id The search is scoped to one topic; only members are suggested then
	 * @return array
	 */
	public function suggest($query, $forum_id = 0, $topic_id = 0)
	{
		$query = trim(preg_replace('/\s+/u', ' ', $query));
		$plain = html_entity_decode($query, ENT_QUOTES, 'UTF-8');
		$length = utf8_strlen($plain);

		$result = ['q' => $plain, 'topics' => [], 'forums' => [], 'members' => []];

		if ($length < self::MIN_QUERY_LENGTH || $length > self::MAX_QUERY_LENGTH)
		{
			$result['skipped'] = true;
			return $result;
		}

		if (!$topic_id)
		{
			$result['topics'] = $this->find_topics($query, (int) $forum_id);
			$result['forums'] = $forum_id ? [] : $this->find_forums($query);
		}
		$result['members'] = $this->find_members($query);

		return $result;
	}

	/**
	 * Forums search.php would leave out for this viewer: no read or search permission, or a forum password
	 * that has not been entered in this session.
	 *
	 * @return int[]
	 */
	public function excluded_forum_ids()
	{
		if ($this->excluded_forum_ids !== null)
		{
			return $this->excluded_forum_ids;
		}

		$excluded = array_merge(
			array_keys($this->auth->acl_getf('!f_read', true)),
			array_keys($this->auth->acl_getf('!f_search', true))
		);

		$sql = 'SELECT f.forum_id
			FROM ' . FORUMS_TABLE . ' f
			LEFT JOIN ' . FORUMS_ACCESS_TABLE . " fa ON (fa.forum_id = f.forum_id
				AND fa.session_id = '" . $this->db->sql_escape($this->user->session_id) . "')
			WHERE f.forum_password <> ''
				AND (fa.user_id IS NULL OR fa.user_id <> " . (int) $this->user->data['user_id'] . ')';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$excluded[] = $row['forum_id'];
		}
		$this->db->sql_freeresult($result);

		return $this->excluded_forum_ids = array_values(array_unique(array_map('intval', $excluded)));
	}

	/**
	 * @param string $query
	 * @param int    $forum_id
	 * @return array
	 */
	protected function find_topics($query, $forum_id)
	{
		$sql_scope = '';
		if ($forum_id)
		{
			$sql = 'SELECT left_id, right_id FROM ' . FORUMS_TABLE . ' WHERE forum_id = ' . (int) $forum_id;
			$result = $this->db->sql_query($sql);
			$forum = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if (!$forum)
			{
				return [];
			}
			$sql_scope = ' AND f.left_id >= ' . (int) $forum['left_id'] . ' AND f.right_id <= ' . (int) $forum['right_id'];
		}

		$column = 'LOWER(t.topic_title)';
		$sql = 'SELECT t.topic_id, t.forum_id, t.topic_title, t.topic_posts_approved, t.topic_last_post_time, f.forum_name
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE f.forum_id = t.forum_id
				AND ' . $this->sql_all_words($column, utf8_strtolower($query)) . '
				AND t.topic_status <> ' . ITEM_MOVED . '
				AND ' . $this->content_visibility->get_global_visibility_sql('topic', $this->excluded_forum_ids(), 't.') . $sql_scope . '
			ORDER BY ' . $this->sql_prefix_first($column, utf8_strtolower($query)) . ', t.topic_last_post_time DESC';
		$result = $this->db->sql_query_limit($sql, self::LIMIT_TOPICS);

		$topics = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$topics[] = [
				'id'		=> (int) $row['topic_id'],
				'title'		=> $this->plain(censor_text($row['topic_title'])),
				'forum'		=> $this->plain($row['forum_name']),
				'replies'	=> $this->user->lang('ASB_TOPIC_REPLIES', max(0, (int) $row['topic_posts_approved'] - 1)),
				'time'		=> $this->plain($this->user->format_date($row['topic_last_post_time'], false, true)),
				'url'		=> $this->url('viewtopic', 't=' . (int) $row['topic_id']),
			];
		}
		$this->db->sql_freeresult($result);

		return $topics;
	}

	/**
	 * Forums the viewer sees listed on the board index.
	 *
	 * @param string $query
	 * @return array
	 */
	protected function find_forums($query)
	{
		$listed = array_keys($this->auth->acl_getf('f_list', true));
		if (!$listed)
		{
			return [];
		}

		$column = 'LOWER(f.forum_name)';
		$sql = 'SELECT f.forum_id, f.forum_name, f.forum_type, p.forum_name AS parent_name
			FROM ' . FORUMS_TABLE . ' f
			LEFT JOIN ' . FORUMS_TABLE . ' p ON (p.forum_id = f.parent_id)
			WHERE ' . $this->db->sql_in_set('f.forum_id', $listed) . '
				AND f.forum_type <> ' . FORUM_LINK . '
				AND ' . $this->sql_all_words($column, utf8_strtolower($query)) . '
			ORDER BY ' . $this->sql_prefix_first($column, utf8_strtolower($query)) . ', f.left_id';
		$result = $this->db->sql_query_limit($sql, self::LIMIT_FORUMS);

		$forums = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$forums[] = [
				'id'			=> (int) $row['forum_id'],
				'name'			=> $this->plain($row['forum_name']),
				'parent'		=> $this->plain((string) $row['parent_name']),
				'searchable'	=> $this->may_search_forum($row['forum_id']),
				'url'			=> $this->url('viewforum', 'f=' . (int) $row['forum_id']),
			];
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}

	/**
	 * @param string $query
	 * @return array
	 */
	protected function find_members($query)
	{
		if (!$this->may_see_members())
		{
			return [];
		}

		$clean = utf8_clean_string($query);
		if ($clean === '')
		{
			return [];
		}

		$sql = 'SELECT user_id, username, user_colour, user_posts, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_type', [USER_NORMAL, USER_FOUNDER]) . '
				AND username_clean ' . $this->db->sql_like_expression($this->db->get_any_char() . $clean . $this->db->get_any_char()) . '
			ORDER BY ' . $this->sql_prefix_first('username_clean', $clean) . ', user_posts DESC, username_clean';
		$result = $this->db->sql_query_limit($sql, self::LIMIT_MEMBERS);

		$members = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$members[] = [
				'id'		=> (int) $row['user_id'],
				'name'		=> $this->plain($row['username']),
				'colour'	=> preg_match('/^[0-9a-f]{6}$/i', $row['user_colour']) ? '#' . $row['user_colour'] : '',
				'posts'		=> $this->user->lang('ASB_MEMBER_POSTS', (int) $row['user_posts']),
				'avatar'	=> phpbb_get_user_avatar($row),
				'url'		=> $this->url('memberlist', 'mode=viewprofile&u=' . (int) $row['user_id']),
			];
		}
		$this->db->sql_freeresult($result);

		return $members;
	}

	/**
	 * Every word of the query must occur somewhere in the column.
	 *
	 * @param string $column
	 * @param string $query
	 * @return string
	 */
	protected function sql_all_words($column, $query)
	{
		$any = $this->db->get_any_char();
		$conditions = [];
		foreach (array_slice(explode(' ', $query), 0, self::MAX_WORDS) as $word)
		{
			$conditions[] = $column . ' ' . $this->db->sql_like_expression($any . $word . $any);
		}

		return '(' . implode(' AND ', $conditions) . ')';
	}

	/**
	 * Sorts rows that begin with the query ahead of rows that merely contain it.
	 *
	 * @param string $column
	 * @param string $query
	 * @return string
	 */
	protected function sql_prefix_first($column, $query)
	{
		return 'CASE WHEN ' . $column . ' ' . $this->db->sql_like_expression($query . $this->db->get_any_char()) . ' THEN 0 ELSE 1 END';
	}

	/**
	 * Board texts are stored HTML-escaped; the browser inserts suggestions as text, so it gets plain text.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function plain($text)
	{
		return html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Absolute board URL, because the suggestion endpoint is served from below app.php.
	 *
	 * @param string $page
	 * @param string $params
	 * @return string
	 */
	protected function url($page, $params)
	{
		return append_sid(generate_board_url() . '/' . $page . '.' . $this->php_ext, $params, false);
	}
}
