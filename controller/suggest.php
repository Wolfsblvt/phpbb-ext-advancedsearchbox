<?php
/**
 * Advanced Search Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2014, 2026 Wolfsblvt
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 */

namespace wolfsblvt\advancedsearchbox\controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use wolfsblvt\advancedsearchbox\search\suggester;

/**
 * JSON endpoint behind the search box: suggestions for what is being typed.
 */
class suggest
{
	/** @var suggester */
	protected $suggester;

	/**
	 * A person typing sends a few requests a second at most; this leaves them room and stops a script
	 * from using the endpoint to walk through the board's titles and member names.
	 */
	const RATE_WINDOW_SECONDS = 10;
	const RATE_MAX_REQUESTS = 40;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\user */
	protected $user;

	public function __construct(suggester $suggester, \phpbb\request\request_interface $request, \phpbb\cache\driver\driver_interface $cache, \phpbb\user $user)
	{
		$this->suggester = $suggester;
		$this->request = $request;
		$this->cache = $cache;
		$this->user = $user;
	}

	/**
	 * @return JsonResponse
	 */
	public function handle()
	{
		// Suggestions differ per viewer, so nothing between here and the browser may keep them.
		$headers = ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex'];

		if (!$this->suggester->may_search())
		{
			return new JsonResponse(['error' => 'not_allowed'], 403, $headers);
		}

		// Suggestions are a convenience: under load, or for a client that asks too fast, they step aside.
		// The search itself is untouched; phpBB applies its own flood interval and load limit there.
		if ($this->suggester->board_is_busy())
		{
			return new JsonResponse(['error' => 'busy'], 503, $headers);
		}
		if ($this->over_rate_limit())
		{
			return new JsonResponse(['error' => 'slow_down'], 429, $headers + ['Retry-After' => self::RATE_WINDOW_SECONDS]);
		}

		$query = $this->request->variable('q', '', true);
		$forum_id = $this->request->variable('f', 0);
		$topic_id = $this->request->variable('t', 0);

		return new JsonResponse($this->suggester->suggest($query, $forum_id, $topic_id), 200, $headers);
	}

	/**
	 * Counts this address's requests in the current window. Kept in phpBB's cache, so it needs no table;
	 * a purged cache merely starts the count again.
	 *
	 * @return bool
	 */
	protected function over_rate_limit()
	{
		$window = (int) floor(time() / self::RATE_WINDOW_SECONDS);
		$key = '_asb_rate_' . md5($this->user->ip) . '_' . $window;

		$count = (int) $this->cache->get($key) + 1;
		$this->cache->put($key, $count, self::RATE_WINDOW_SECONDS * 2);

		return $count > self::RATE_MAX_REQUESTS;
	}
}
