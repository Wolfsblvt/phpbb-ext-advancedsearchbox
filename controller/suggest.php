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

	/** @var \phpbb\request\request_interface */
	protected $request;

	public function __construct(suggester $suggester, \phpbb\request\request_interface $request)
	{
		$this->suggester = $suggester;
		$this->request = $request;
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

		$query = $this->request->variable('q', '', true);
		$forum_id = $this->request->variable('f', 0);
		$topic_id = $this->request->variable('t', 0);

		return new JsonResponse($this->suggester->suggest($query, $forum_id, $topic_id), 200, $headers);
	}
}
