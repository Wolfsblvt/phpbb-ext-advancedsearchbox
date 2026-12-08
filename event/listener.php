<?php
/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace wolfsblvt\advancedsearchbox\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use wolfsblvt\advancedsearchbox\search\suggester;

/**
 * Hands the header search box what it needs to know about the page it is on.
 */
class listener implements EventSubscriberInterface
{
	/** Language keys the script needs, sent to the browser without their ASB_ prefix */
	const SCRIPT_LANG_KEYS = [
		'ASB_SCOPE_LABEL',
		'ASB_SCOPE_BOARD',
		'ASB_SCOPE_FORUM',
		'ASB_SCOPE_TOPIC',
		'ASB_SCOPE_FORUM_NAMED',
		'ASB_FIELDS_LABEL',
		'ASB_FIELDS_ALL',
		'ASB_FIELDS_TITLES',
		'ASB_FIELDS_FIRST_POST',
		'ASB_CHIP_FORUM',
		'ASB_CHIP_TOPIC',
		'ASB_CHIP_AUTHOR',
		'ASB_CHIP_REMOVE',
		'ASB_ACTION_SEARCH',
		'ASB_ACTION_AUTHOR_POSTS',
		'ASB_GROUP_TOPICS',
		'ASB_GROUP_FORUMS',
		'ASB_GROUP_MEMBERS',
		'ASB_DO_OPEN',
		'ASB_DO_PROFILE',
		'ASB_DO_SEARCH_HERE',
		'ASB_DO_POSTS',
		'ASB_HINT_EMPTY',
		'ASB_HINT_EMPTY_TOPIC',
		'ASB_HINT_NONE',
		'ASB_HINT_ERROR',
		'ASB_STATUS_ONE',
		'ASB_STATUS_MANY',
		'ASB_STATUS_LOADING',
		'ASB_ADVANCED',
		'ASB_KEY_SELECT',
		'ASB_KEY_MORE',
		'ASB_KEY_SEARCH',
		'ASB_KEY_CLOSE',
		'ASB_CLOSE',
		'ASB_PLACEHOLDER_MORE',
		'ASB_LIST_LABEL',
		'ASB_PIN_FORUM',
		'ASB_PIN_TOPIC',
		'ASB_PIN_REMOVE',
		'ASB_GROUP_RECENT',
		'ASB_RECENT_CLEAR',
		'ASB_DO_SEARCH',
		'ASB_SHORTCUT',
	];

	/** @var suggester */
	protected $suggester;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array The forum and topic the current page shows, where there is one */
	protected $context = [];

	public function __construct(suggester $suggester, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template, $root_path, $php_ext)
	{
		$this->suggester = $suggester;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	public static function getSubscribedEvents()
	{
		return [
			'core.user_setup'					=> 'load_language',
			'core.viewforum_modify_page_title'	=> 'remember_forum',
			'core.viewtopic_modify_page_title'	=> 'remember_topic',
			'core.page_header'					=> 'assign_search_box',
		];
	}

	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = ['ext_name' => 'wolfsblvt/advancedsearchbox', 'lang_set' => 'common'];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	public function remember_forum($event)
	{
		$this->context = [
			'forumId'	=> (int) $event['forum_id'],
			'forumName'	=> $this->plain($event['forum_data']['forum_name']),
		];
	}

	public function remember_topic($event)
	{
		$topic = $event['topic_data'];
		$this->context = [
			'forumId'		=> (int) $event['forum_id'],
			'forumName'		=> $this->plain($topic['forum_name']),
			'topicId'		=> (int) $topic['topic_id'],
			'topicTitle'	=> $this->plain(censor_text($topic['topic_title'])),
		];
	}

	public function assign_search_box()
	{
		if (!$this->suggester->may_search())
		{
			return;
		}

		// The page's forum only becomes a scope where the viewer may search that forum.
		$context = $this->context;
		if (!empty($context['forumId']) && !$this->suggester->may_search_forum($context['forumId']))
		{
			$context = [];
		}

		$lang = [];
		foreach (self::SCRIPT_LANG_KEYS as $key)
		{
			$lang[strtolower(substr($key, 4))] = $this->language->lang_raw($key);
		}

		$config = [
			'suggestUrl'	=> $this->helper->route('wolfsblvt_advancedsearchbox_suggest'),
			'searchUrl'		=> append_sid($this->root_path . 'search.' . $this->php_ext, false, false),
			'minLength'		=> suggester::MIN_QUERY_LENGTH,
			'context'		=> (object) $context,
			'lang'			=> $lang,
		];

		$this->template->assign_var('ASB_CONFIG', htmlspecialchars(json_encode($config), ENT_QUOTES, 'UTF-8'));
	}

	protected function plain($text)
	{
		return html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
	}
}
