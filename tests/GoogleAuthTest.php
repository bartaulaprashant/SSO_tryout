<?php

declare(strict_types=1);

use App\Auth;
use App\Config;
use App\Controllers\AuthController;
use App\Controllers\GoogleAuthController;
use App\Csrf;
use App\CurlHttpClient;
use App\Database;
use App\Flash;
use App\GoogleAuth;
use App\HttpClient;
use App\HttpException;
use App\Mail\EmailTemplates;
use App\RememberMe;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\View;

final class FakeGoogleHttpClient implements HttpClient
{
    /** @var array<int, array{method: string, url: string, headers: array<int, string>, body: string}> */
    public array $requests = [];

    /** @var array{status: int, body: string}|null */
    public ?array $response = null;

    public ?RuntimeException $exception = null;

    public function send(string $method, string $url, array $headers, string $body): array
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];

        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->response ?? ['status' => 500, 'body' => ''];
    }
}

function googleTestConfig(): void
{
    Config::set('GOOGLE_CLIENT_ID', 'test-client-id.apps.googleusercontent.com');
    Config::set('GOOGLE_CLIENT_SECRET', 'test-client-secret');
    Config::set('GOOGLE_REDIRECT_URI', 'http://localhost:8000/auth/google/callback');
}

/** @return array{0: GoogleAuth, 1: FakeGoogleHttpClient, 2: Auth, 3: UserRepository, 4: PDO, 5: FakeMailer} */
function googleTestEnv(): array
{
    googleTestConfig();
    $_SESSION = [];
    $_COOKIE = [];

    $pdo = Database::pdo();
    $pdo->exec("DELETE FROM users WHERE google_sub LIKE 'gtest-sub-%' OR email LIKE '%@gtest.example' OR username LIKE 'gtest%'");

    $users = new UserRepository($pdo);
    $auth = new Auth($users);
    $http = new FakeGoogleHttpClient();
    $mailer = new FakeMailer();
    $google = new GoogleAuth($users, $auth, $http, $mailer, new EmailTemplates());

    return [$google, $http, $auth, $users, $pdo, $mailer];
}

function googleTestCleanup(PDO $pdo): void
{
    $pdo->exec("DELETE FROM users WHERE google_sub LIKE 'gtest-sub-%' OR email LIKE '%@gtest.example' OR username LIKE 'gtest%'");
}

function googleTestB64url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

/** @return array{0: string, 1: array<string, string>} */
function googleTestStart(GoogleAuth $google): array
{
    $url = $google->startUrl();
    $query = [];
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return [$url, $query];
}

/** @param array<string, mixed> $query @param array<string, mixed> $overrides */
function googleTestClaims(array $query, array $overrides = []): array
{
    $claims = [
        'iss' => 'https://accounts.google.com',
        'aud' => 'test-client-id.apps.googleusercontent.com',
        'sub' => 'gtest-sub-default-' . bin2hex(random_bytes(4)),
        'email' => 'gtest.user@gtest.example',
        'email_verified' => true,
        'exp' => time() + 3600,
        'iat' => time(),
        'nonce' => (string) ($query['nonce'] ?? ''),
    ];

    return array_replace($claims, $overrides);
}

/** @param array<string, mixed> $claims */
function googleTestTokenResponse(FakeGoogleHttpClient $http, array $claims, int $status = 200): void
{
    $header = googleTestB64url('{"alg":"RS256","typ":"JWT"}');
    $payload = googleTestB64url((string) json_encode($claims));
    $http->response = [
        'status' => $status,
        'body' => (string) json_encode([
            'access_token' => 'fake-access-token',
            'id_token' => $header . '.' . $payload . '.fake-signature',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ]),
    ];
}

function googleTestFormRequest(string $path, array $data): Request
{
    return new Request('POST', $path, [], http_build_query($data), [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
}

test('google authorization URL includes required OAuth and PKCE parameters', function (): void {
    [$google] = googleTestEnv();

    assertTrue($google->isConfigured());
    [$url, $query] = googleTestStart($google);

    assertTrue(str_starts_with($url, GoogleAuth::AUTH_ENDPOINT . '?'), 'URL must target Google auth endpoint');
    assertSame('test-client-id.apps.googleusercontent.com', $query['client_id']);
    assertSame('http://localhost:8000/auth/google/callback', $query['redirect_uri']);
    assertSame('code', $query['response_type']);
    assertSame('openid email profile', $query['scope']);
    assertSame('select_account', $query['prompt']);
    assertSame('S256', $query['code_challenge_method']);
    assertSame(64, strlen($query['state']));
    assertSame(64, strlen($query['nonce']));

    $pending = $_SESSION['google_oauth'] ?? null;
    assertTrue(is_array($pending), 'OAuth pending state must be stored in session');
    assertSame($query['state'], $pending['state']);
    assertSame($query['nonce'], $pending['nonce']);
    assertTrue(is_string($pending['verifier']) && strlen($pending['verifier']) >= 43, 'PKCE verifier must be 43+ chars');

    $expectedChallenge = googleTestB64url(hash('sha256', $pending['verifier'], true));
    assertSame($expectedChallenge, $query['code_challenge']);
});

test('curl http client fails cleanly without deprecated curl_close errors', function (): void {
    $client = new CurlHttpClient();

    $e = assertThrows(
        fn () => $client->send('GET', 'http://127.0.0.1:1/', [], ''),
        RuntimeException::class,
        'HTTP request failed'
    );
    assertTrue(str_contains($e->getMessage(), 'HTTP request failed'));
});

test('google start requires client credentials', function (): void {
    [$google] = googleTestEnv();
    Config::set('GOOGLE_CLIENT_ID', '');
    Config::set('GOOGLE_CLIENT_SECRET', '');
    Config::set('GOOGLE_REDIRECT_URI', '');

    assertFalse($google->isConfigured());
    assertThrows(fn () => $google->startUrl(), RuntimeException::class, 'not configured');
});

test('google auto-created account receives one google welcome email', function (): void {
    [$google, $http, $auth, $users, $pdo, $mailer] = googleTestEnv();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-welcome',
        'email' => 'Welcome.User@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-welcome']);

    assertTrue($result['ok'], 'callback should succeed: ' . (string) $result['error']);
    $user = $users->findByGoogleSub('gtest-sub-welcome');
    assertNotNull($user);
    assertSame('welcome_user', $user['username']);
    assertSame(1, count($mailer->sent));
    $welcome = $mailer->sent[0];
    assertSame('welcome.user@gtest.example', $welcome['to_email']);
    assertSame('welcome_user', $welcome['to_name']);
    assertContains('Welcome to Notes', $welcome['subject']);
    assertContains('welcome_user', $welcome['html']);
    assertContains('Continue with Google', $welcome['html']);
    assertContains('Continue with Google', $welcome['text']);
    assertFalse(str_contains($welcome['text'], 'username or email address'));
    assertSame($result['user_id'], $auth->id());

    googleTestCleanup($pdo);
});

test('google returning login does not resend welcome email', function (): void {
    [$google, $http, $auth, $users, $pdo, $mailer] = googleTestEnv();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-returning',
        'email' => 'returning@gtest.example',
    ]));
    $first = $google->handleCallback(['state' => $query['state'], 'code' => 'code-first']);
    assertTrue($first['ok']);
    assertSame(1, count($mailer->sent));

    $_SESSION = [];
    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-returning',
        'email' => 'returning@gtest.example',
    ]));
    $second = $google->handleCallback(['state' => $query['state'], 'code' => 'code-second']);
    assertTrue($second['ok']);
    assertSame($first['user_id'], $second['user_id']);
    assertSame(1, count($mailer->sent));

    googleTestCleanup($pdo);
});

test('linking an existing account by google email sends no welcome email', function (): void {
    [$google, $http, $auth, $users, $pdo, $mailer] = googleTestEnv();

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, password_hash, email)
         VALUES (:username, :hash, :email) RETURNING id'
    );
    $stmt->execute([
        'username' => 'gtest_link_welcome',
        'hash' => password_hash('password123', PASSWORD_DEFAULT),
        'email' => 'link.welcome@gtest.example',
    ]);
    $existingId = (int) $stmt->fetchColumn();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-link-welcome',
        'email' => 'Link.Welcome@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-link-welcome']);

    assertTrue($result['ok'], 'existing email should link: ' . (string) $result['error']);
    assertSame($existingId, $result['user_id']);
    assertSame('gtest-sub-link-welcome', $users->findById($existingId)['google_sub']);
    assertSame(0, count($mailer->sent));

    googleTestCleanup($pdo);
});

test('google welcome email failure does not block account creation or login', function (): void {
    [$google, $http, $auth, $users, $pdo, $mailer] = googleTestEnv();
    $mailer->failWith = new RuntimeException('smtp down');

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-mailfail',
        'email' => 'mailfail@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-mailfail']);

    assertTrue($result['ok'], 'mail failure must not fail login: ' . (string) $result['error']);
    assertSame(0, count($mailer->sent));
    assertNotNull($users->findByGoogleSub('gtest-sub-mailfail'));
    assertSame($result['user_id'], $auth->id());

    googleTestCleanup($pdo);
});

test('failed and conflicting google callbacks send no welcome email', function (): void {
    [$google, $http, $auth, $users, $pdo, $mailer] = googleTestEnv();

    $result = $google->handleCallback(['code' => 'abc', 'state' => 'wrong']);
    assertFalse($result['ok']);
    assertSame(0, count($mailer->sent));

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, password_hash, email, google_sub)
         VALUES (:username, NULL, :email, :google_sub) RETURNING id'
    );
    $stmt->execute([
        'username' => 'gtest_conflict_welcome',
        'email' => 'conflict.welcome@gtest.example',
        'google_sub' => 'gtest-sub-welcome-owner',
    ]);
    $stmt->fetchColumn();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-welcome-other',
        'email' => 'conflict.welcome@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-conflict-welcome']);

    assertFalse($result['ok']);
    assertSame('account_conflict', $result['error']);
    assertSame(0, count($mailer->sent));

    googleTestCleanup($pdo);
});

test('google callback rejects missing or mismatched state and clears pending flow', function (): void {
    [$google, $http, $auth] = googleTestEnv();

    $result = $google->handleCallback(['code' => 'abc', 'state' => 'wrong']);
    assertFalse($result['ok']);
    assertSame('invalid_state', $result['error']);
    assertNull($auth->id());

    [, $query] = googleTestStart($google);
    $result = $google->handleCallback(['code' => 'abc', 'state' => 'tampered-' . $query['state']]);
    assertFalse($result['ok']);
    assertSame('invalid_state', $result['error']);
    assertFalse(isset($_SESSION['google_oauth']), 'pending flow must be cleared after a failed callback');

    $result = $google->handleCallback(['code' => 'abc', 'state' => $query['state']]);
    assertFalse($result['ok']);
    assertSame('invalid_state', $result['error']);
    assertSame([], $http->requests, 'invalid state must not call the token endpoint');
});

test('google callback rejects expired pending state, access denied, and missing code', function (): void {
    [$google, $http, $auth] = googleTestEnv();

    [, $query] = googleTestStart($google);
    $_SESSION['google_oauth']['created_at'] = time() - 601;
    $result = $google->handleCallback(['code' => 'abc', 'state' => $query['state']]);
    assertSame('expired_state', $result['error']);
    assertSame([], $http->requests);

    [, $query] = googleTestStart($google);
    $result = $google->handleCallback(['state' => $query['state'], 'error' => 'access_denied']);
    assertFalse($result['ok']);
    assertSame('access_denied', $result['error']);
    assertNull($auth->id());
    assertSame([], $http->requests);

    [, $query] = googleTestStart($google);
    $result = $google->handleCallback(['state' => $query['state']]);
    assertFalse($result['ok']);
    assertSame('missing_code', $result['error']);
    assertSame([], $http->requests);
});

test('google token exchange sends code, credentials, redirect URI, and PKCE verifier', function (): void {
    [$google, $http, $auth, $users] = googleTestEnv();

    [, $query] = googleTestStart($google);
    $verifier = $_SESSION['google_oauth']['verifier'];
    $claims = googleTestClaims($query, ['sub' => 'gtest-sub-exchange']);
    googleTestTokenResponse($http, $claims);

    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'auth-code-123']);

    assertTrue($result['ok'], 'callback should succeed: ' . (string) $result['error']);
    assertSame(1, count($http->requests));
    $request = $http->requests[0];
    assertSame('POST', $request['method']);
    assertSame(GoogleAuth::TOKEN_ENDPOINT, $request['url']);
    assertTrue(in_array('Content-Type: application/x-www-form-urlencoded', $request['headers'], true));
    assertTrue(in_array('Accept: application/json', $request['headers'], true));

    $body = [];
    parse_str($request['body'], $body);
    assertSame('auth-code-123', $body['code']);
    assertSame('test-client-id.apps.googleusercontent.com', $body['client_id']);
    assertSame('test-client-secret', $body['client_secret']);
    assertSame('http://localhost:8000/auth/google/callback', $body['redirect_uri']);
    assertSame('authorization_code', $body['grant_type']);
    assertSame($verifier, $body['code_verifier']);
    assertSame($result['user_id'], $auth->id());

    $user = $users->findByGoogleSub('gtest-sub-exchange');
    assertNotNull($user);
    assertSame('gtest.user@gtest.example', $user['email']);
    assertNull($user['password_hash']);
    assertNotNull($user['email_verified_at']);
    googleTestCleanup(Database::pdo());
});

test('google callback rejects token endpoint failures and malformed responses', function (): void {
    $cases = [
        'token_exchange_failed' => function (FakeGoogleHttpClient $http): void {
            $http->response = ['status' => 400, 'body' => '{"error":"invalid_grant"}'];
        },
        'token_exchange_failed_exception' => function (FakeGoogleHttpClient $http): void {
            $http->exception = new RuntimeException('network down');
        },
        'invalid_token_response_json' => function (FakeGoogleHttpClient $http): void {
            $http->response = ['status' => 200, 'body' => 'not json'];
        },
        'invalid_token_response_missing_id_token' => function (FakeGoogleHttpClient $http): void {
            $http->response = ['status' => 200, 'body' => '{"access_token":"only-access"}'];
        },
        'invalid_token_malformed' => function (FakeGoogleHttpClient $http): void {
            $http->response = ['status' => 200, 'body' => '{"id_token":"not-a-jwt"}'];
        },
    ];

    foreach ($cases as $label => $configure) {
        [$google, $http, $auth] = googleTestEnv();
        [, $query] = googleTestStart($google);
        $configure($http);

        $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-1']);
        $expected = str_contains($label, 'exception') ? 'token_exchange_failed'
            : (str_starts_with($label, 'invalid_token_malformed') ? 'invalid_token'
            : (str_starts_with($label, 'invalid_token_response') ? 'invalid_token_response' : 'token_exchange_failed'));

        assertFalse($result['ok'], $label . ' should fail');
        assertSame($expected, $result['error'], $label . ' error code');
        assertNull($auth->id(), $label . ' must not log in');
        assertFalse(isset($_SESSION['google_oauth']), $label . ' must clear pending flow');
    }
});

test('google callback rejects invalid ID token claims', function (): void {
    $cases = [
        'invalid_issuer' => [
            'invalid_issuer',
            fn (array $claims): array => array_replace($claims, ['iss' => 'https://evil.example']),
        ],
        'invalid_audience' => [
            'invalid_audience',
            fn (array $claims): array => array_replace($claims, ['aud' => 'other-client-id']),
        ],
        'expired_token' => [
            'expired_token',
            fn (array $claims): array => array_replace($claims, ['exp' => time() - 3600]),
        ],
        'invalid_nonce' => [
            'invalid_nonce',
            fn (array $claims): array => array_replace($claims, ['nonce' => 'wrong-nonce']),
        ],
        'missing_identity_email' => [
            'missing_identity',
            function (array $claims): array {
                unset($claims['email']);

                return $claims;
            },
        ],
        'missing_identity_sub' => [
            'missing_identity',
            function (array $claims): array {
                unset($claims['sub']);

                return $claims;
            },
        ],
        'email_unverified' => [
            'email_unverified',
            fn (array $claims): array => array_replace($claims, ['email_verified' => false]),
        ],
    ];

    foreach ($cases as $label => [$expected, $mutate]) {
        [$google, $http, $auth, $users] = googleTestEnv();
        [, $query] = googleTestStart($google);
        googleTestTokenResponse($http, $mutate(googleTestClaims($query)));

        $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-1']);
        assertFalse($result['ok'], $label . ' should fail');
        assertSame($expected, $result['error'], $label . ' error code');
        assertNull($auth->id(), $label . ' must not log in');
        assertNull($users->findByEmail('gtest.user@gtest.example'), $label . ' must not create a user');
    }
});

test('google login auto-creates a local user with a derived unique username', function (): void {
    [$google, $http, $auth, $users, $pdo] = googleTestEnv();

    $users->create('gtest_alice', password_hash('password123', PASSWORD_DEFAULT));

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-alice',
        'email' => 'Gtest.Alice@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-alice']);

    assertTrue($result['ok'], 'alice should log in: ' . (string) $result['error']);
    $user = $users->findByGoogleSub('gtest-sub-alice');
    assertNotNull($user);
    assertSame('gtest_alice_2', $user['username']);
    assertSame('gtest.alice@gtest.example', $user['email']);
    assertNull($user['password_hash']);
    assertSame((int) $user['id'], $auth->id());

    $_SESSION = [];
    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-short',
        'email' => 'A+@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-short']);
    assertTrue($result['ok'], 'short local part should log in: ' . (string) $result['error']);
    $short = $users->findByGoogleSub('gtest-sub-short');
    assertNotNull($short);
    assertSame('user_a', $short['username']);

    googleTestCleanup($pdo);
});

test('google login reuses google_sub and links an existing account by verified email', function (): void {
    [$google, $http, $auth, $users, $pdo] = googleTestEnv();

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, password_hash, email) VALUES (:username, :hash, :email) RETURNING id'
    );
    $stmt->execute([
        'username' => 'gtest_existing',
        'hash' => password_hash('password123', PASSWORD_DEFAULT),
        'email' => 'existing.user@gtest.example',
    ]);
    $existingId = (int) $stmt->fetchColumn();
    assertSame(null, $users->findById($existingId)['google_sub'] ?? null);

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-existing',
        'email' => 'Existing.User@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-link']);

    assertTrue($result['ok'], 'existing email should link: ' . (string) $result['error']);
    assertSame($existingId, $result['user_id']);
    assertSame($existingId, $auth->id());
    assertSame('gtest-sub-existing', $users->findById($existingId)['google_sub']);

    $_SESSION = [];
    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-existing',
        'email' => 'existing.user@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-return']);
    assertTrue($result['ok']);
    assertSame($existingId, $result['user_id'], 'returning Google login must reuse the same local user');
    assertSame(1, (int) $pdo->query("SELECT count(*) FROM users WHERE email = 'existing.user@gtest.example'")->fetchColumn());

    googleTestCleanup($pdo);
});

test('google login rejects an email already linked to a different google subject', function (): void {
    [$google, $http, $auth, $users, $pdo] = googleTestEnv();

    $stmt = $pdo->prepare(
        'INSERT INTO users (username, password_hash, email, google_sub)
         VALUES (:username, NULL, :email, :google_sub) RETURNING id'
    );
    $stmt->execute([
        'username' => 'gtest_conflict',
        'email' => 'conflict@gtest.example',
        'google_sub' => 'gtest-sub-first',
    ]);
    $userId = (int) $stmt->fetchColumn();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-second',
        'email' => 'conflict@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-conflict']);

    assertFalse($result['ok']);
    assertSame('account_conflict', $result['error']);
    assertNull($auth->id());
    assertSame('gtest-sub-first', $users->findById($userId)['google_sub']);

    googleTestCleanup($pdo);
});

test('google start controller enforces CSRF and redirects to Google', function (): void {
    [$google] = googleTestEnv();
    $csrf = new Csrf();
    $controller = new GoogleAuthController($google, $csrf);

    $e = assertThrows(
        fn () => $controller->start(googleTestFormRequest('/auth/google', [])),
        HttpException::class
    );
    assertSame(403, $e->status);

    $token = $csrf->token();
    $response = $controller->start(googleTestFormRequest('/auth/google', ['_csrf' => $token]));
    assertSame(302, $response->getStatus());
    $location = (string) $response->getHeader('Location');
    assertTrue(str_starts_with($location, GoogleAuth::AUTH_ENDPOINT), 'must redirect to Google');
    assertTrue(isset($_SESSION['google_oauth']), 'must store pending OAuth state');
});

test('google start controller reports unconfigured sign-in without redirecting to Google', function (): void {
    [$google] = googleTestEnv();
    Config::set('GOOGLE_CLIENT_ID', '');
    Config::set('GOOGLE_CLIENT_SECRET', '');
    $csrf = new Csrf();
    $controller = new GoogleAuthController($google, $csrf);

    $token = $csrf->token();
    $response = $controller->start(googleTestFormRequest('/auth/google', ['_csrf' => $token]));

    assertSame(302, $response->getStatus());
    assertSame('/login', $response->getHeader('Location'));
    $flash = Flash::pull();
    assertTrue(isset($flash['error'][0]) && str_contains($flash['error'][0], 'not configured'));
    assertFalse(isset($_SESSION['google_oauth']));
});

test('google callback controller logs in and redirects with flash or fails safely', function (): void {
    [$google, $http, $auth] = googleTestEnv();
    $controller = new GoogleAuthController($google, new Csrf());

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, ['sub' => 'gtest-sub-controller']));
    $response = $controller->callback(new Request('GET', '/auth/google/callback', [
        'state' => $query['state'],
        'code' => 'code-ok',
    ]));

    assertSame(302, $response->getStatus());
    assertSame('/notes', $response->getHeader('Location'));
    assertNotNull($auth->id());
    $flash = Flash::pull();
    assertTrue(isset($flash['success'][0]) && str_contains($flash['success'][0], 'Logged in with Google'));

    $_SESSION = [];
    $response = $controller->callback(new Request('GET', '/auth/google/callback', ['state' => 'bad', 'code' => 'x']));

    assertSame(302, $response->getStatus());
    assertSame('/login', $response->getHeader('Location'));
    assertNull($auth->id());
    $flash = Flash::pull();
    assertTrue(isset($flash['error'][0]) && str_contains($flash['error'][0], 'Google sign-in failed'));

    googleTestCleanup(Database::pdo());
});

test('google button renders on login and register only when configured', function (): void {
    [$google, , $auth, $users, $pdo] = googleTestEnv();
    $view = new View(BASE_PATH . '/templates');
    $csrf = new Csrf();
    $rememberMe = new RememberMe(new RememberTokenRepository($pdo));
    $registration = makeTestRegistration(new FakeMailer(), $users);
    $authController = new AuthController($view, $auth, $csrf, $rememberMe, $registration, $google);

    foreach (['showLogin', 'showRegister'] as $action) {
        $_SESSION = [];
        $html = $authController->$action(new Request('GET', '/login'))->getBody();
        assertContains('/auth/google', $html, $action . ' should show Google form');
        assertContains('Continue with Google', $html);
        assertContains('clay-btn--google', $html);
        assertContains('name="_csrf"', $html);
        assertContains('auth-clay__divider', $html);
        assertFalse(str_contains($html, 'class="public-nav"'), 'auth pages must keep layout_auth without navbar');
    }

    Config::set('GOOGLE_CLIENT_ID', '');
    Config::set('GOOGLE_CLIENT_SECRET', '');
    foreach (['showLogin', 'showRegister'] as $action) {
        $_SESSION = [];
        $html = $authController->$action(new Request('GET', '/login'))->getBody();
        assertFalse(str_contains($html, '/auth/google'), $action . ' must hide Google form when unconfigured');
        assertFalse(str_contains($html, 'Continue with Google'));
    }
});

test('google-only users cannot log in with a password and password auth still works', function (): void {
    [$google, $http, $auth, $users, $pdo] = googleTestEnv();

    [, $query] = googleTestStart($google);
    googleTestTokenResponse($http, googleTestClaims($query, [
        'sub' => 'gtest-sub-passwordless',
        'email' => 'passwordless@gtest.example',
    ]));
    $result = $google->handleCallback(['state' => $query['state'], 'code' => 'code-pw']);
    assertTrue($result['ok']);

    $_SESSION = [];
    assertFalse($auth->attempt('passwordless', 'password123'), 'Google-only user has no password');
    assertFalse($auth->attempt('passwordless', ''));

    createVerifiedTestUser('gtest_pwuser');
    assertTrue($auth->attempt('gtest_pwuser', 'password123'));

    googleTestCleanup($pdo);
});
