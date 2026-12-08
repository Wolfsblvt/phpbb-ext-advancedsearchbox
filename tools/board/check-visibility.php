<?php
/**
 * Proves on the seeded test board that suggestions follow phpBB's own visibility rules.
 *
 * For a guest, a member, a moderator and an administrator it asks the suggestion endpoint and phpBB's
 * native title search for the same words and checks two things:
 *   1. each identity is offered exactly the hidden items it is entitled to, and
 *   2. no suggested topic is missing from that identity's native search results.
 *
 * Run inside the board container:
 *   php ext/wolfsblvt/advancedsearchbox/tools/board/check-visibility.php
 *
 * Exit code 0 when every expectation holds.
 */

if (PHP_SAPI !== 'cli')
{
	exit;
}

const BOARD = 'http://localhost';
const MEMBER_PASSWORD = 'asb-local-only';

$admin_password = getenv('BOARD_ADMIN_PASSWORD') ?: MEMBER_PASSWORD;

// identity => [login name, password]; null is the guest.
$identities = [
	'guest'			=> null,
	'member'		=> ['Mondkatze', MEMBER_PASSWORD],
	'topic author'	=> ['Wintermärchen', MEMBER_PASSWORD],
	'moderator'		=> ['Leuchtturm', MEMBER_PASSWORD],
	'administrator'	=> ['admin', $admin_password],
];

// query => [what it would reveal, kind, identities allowed to see it]
$probes = [
	'wolpertinger'	=> ['topic in the private forum', 'topics', ['administrator']],
	'lounge'		=> ['the private forum itself', 'forums', ['administrator']],
	'wunschzettel'	=> ['unapproved topic in a public forum', 'topics', ['moderator', 'administrator']],
	'wolken'		=> ['ordinary public topic', 'topics', ['guest', 'member', 'topic author', 'moderator', 'administrator']],
	'plauder'		=> ['ordinary public forum', 'forums', ['guest', 'member', 'topic author', 'moderator', 'administrator']],
	'mondkatze'		=> ['a member', 'members', ['member', 'topic author', 'moderator', 'administrator']],
];

// Redirects are not followed: the board redirects to its public port, which does not exist in here.
function http($jar, $url, $post = null)
{
	$curl = curl_init($url);
	curl_setopt_array($curl, [
		CURLOPT_RETURNTRANSFER	=> true,
		CURLOPT_COOKIEJAR		=> $jar,
		CURLOPT_COOKIEFILE		=> $jar,
	]);
	if ($post !== null)
	{
		curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
	}
	$body = curl_exec($curl);
	curl_close($curl);

	return (string) $body;
}

/**
 * Asks the suggestion endpoint. An answer that is not a suggestion list (the endpoint's own rate limit,
 * an error page) must never count as "nothing was offered", so it waits once and then stops the run.
 */
function suggestions($jar, $query)
{
	for ($attempt = 0; $attempt < 2; $attempt++)
	{
		$data = json_decode(http($jar, BOARD . '/app.php/advancedsearchbox/suggest?q=' . urlencode($query)), true);
		if (is_array($data) && isset($data['topics'], $data['forums'], $data['members']))
		{
			return $data;
		}
		sleep(11);
	}

	fwrite(STDERR, "The suggestion endpoint did not answer with suggestions for \"$query\"; nothing was checked.
");
	exit(2);
}

function login($jar, $name, $password)
{
	$form = http($jar, BOARD . '/ucp.php?mode=login');
	$post = ['username' => $name, 'password' => $password, 'login' => 'Login', 'redirect' => './index.php'];
	foreach (['sid', 'creation_time', 'form_token'] as $field)
	{
		if (preg_match('/name="' . $field . '" value="([^"]*)"/', $form, $match))
		{
			$post[$field] = $match[1];
		}
	}
	// phpBB refuses a form that comes back faster than a person could fill it in.
	sleep(1);
	http($jar, BOARD . '/ucp.php?mode=login', $post);

	return strpos(http($jar, BOARD . '/index.php'), 'mode=logout') !== false;
}

$failures = 0;
$checks = 0;

foreach ($identities as $identity => $credentials)
{
	$jar = tempnam(sys_get_temp_dir(), 'asb');
	if ($credentials && !login($jar, $credentials[0], $credentials[1]))
	{
		echo "FAIL  $identity: could not log in\n";
		$failures++;
		continue;
	}

	foreach ($probes as $query => $probe)
	{
		list($what, $kind, $allowed) = $probe;
		$expected = in_array($identity, $allowed, true);

		$data = suggestions($jar, $query);
		$offered = !empty($data[$kind]);

		$checks++;
		$ok = $offered === $expected;
		$failures += $ok ? 0 : 1;
		printf("%s  %-14s %-13s %s: %s\n", $ok ? 'ok  ' : 'FAIL', $identity, '"' . $query . '"', $what, $offered ? 'offered' : 'not offered');

		// Every suggested topic must also be a result of the native title search for the same identity.
		if ($kind === 'topics' && $offered)
		{
			$native = http($jar, BOARD . '/search.php?keywords=' . urlencode($query) . '&sf=titleonly&sr=topics');
			foreach ($data['topics'] as $topic)
			{
				$checks++;
				$found = strpos($native, 't=' . $topic['id'] . '&') !== false || strpos($native, 't=' . $topic['id'] . '"') !== false;
				$failures += $found ? 0 : 1;
				printf("%s  %-14s %-13s suggested topic %d is %s native search\n", $found ? 'ok  ' : 'FAIL', $identity, '"' . $query . '"', $topic['id'], $found ? 'in' : 'MISSING from');
			}
		}
	}
	unlink($jar);
}

echo "\n$checks checks, $failures failed\n";
exit($failures ? 1 : 0);
