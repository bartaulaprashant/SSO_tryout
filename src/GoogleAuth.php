<?php

declare(strict_types=1);

namespace App;

use App\Mail\EmailTemplates;
use App\Mail\Mailer;
use App\Repositories\UserRepository;
use PDOException;
use RuntimeException;
use Throwable;

final class GoogleAuth
{
    public const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];
    private const SESSION_KEY = 'google_oauth';
    private const STATE_TTL = 600;
    private const DEFAULT_REDIRECT_URI = 'http://localhost:8000/auth/google/callback';

    public function __construct(
        private readonly UserRepository $users,
        private readonly Auth $auth,
        private readonly HttpClient $http,
        private readonly Mailer $mailer,
        private readonly EmailTemplates $templates
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '' && $this->redirectUri() !== '';
    }

    public function startUrl(): string
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Google sign-in is not configured.');
        }

        $_SESSION ??= [];
        $state = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(32));
        $verifier = self::base64url(random_bytes(48));

        $_SESSION[self::SESSION_KEY] = [
            'state' => $state,
            'nonce' => $nonce,
            'verifier' => $verifier,
            'created_at' => time(),
        ];

        $params = [
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::base64url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ];

        return self::AUTH_ENDPOINT . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param array<string, mixed> $query
     * @return array{ok: bool, user_id: int|null, error: string|null}
     */
    public function handleCallback(array $query): array
    {
        $_SESSION ??= [];
        $pending = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (!is_array($pending)) {
            return $this->failure('invalid_state');
        }

        $state = $query['state'] ?? null;
        $expectedState = $pending['state'] ?? null;
        if (!is_string($state) || !is_string($expectedState) || $state === '' || !hash_equals($expectedState, $state)) {
            return $this->failure('invalid_state');
        }

        $createdAt = $pending['created_at'] ?? null;
        if (!is_int($createdAt) || time() - $createdAt > self::STATE_TTL) {
            return $this->failure('expired_state');
        }

        $error = $query['error'] ?? null;
        if (is_string($error) && $error !== '') {
            return $this->failure('access_denied');
        }

        $code = $query['code'] ?? null;
        if (!is_string($code) || $code === '') {
            return $this->failure('missing_code');
        }

        $verifier = $pending['verifier'] ?? null;
        $nonce = $pending['nonce'] ?? null;
        if (!is_string($verifier) || $verifier === '' || !is_string($nonce) || $nonce === '') {
            return $this->failure('invalid_state');
        }

        $claims = $this->fetchClaims($code, $verifier);
        if (is_string($claims)) {
            return $this->failure($claims);
        }

        $validationError = $this->validateClaims($claims, $nonce);
        if ($validationError !== null) {
            return $this->failure($validationError);
        }

        return $this->resolveUser($claims);
    }

    private function clientId(): string
    {
        return trim((string) Config::get('GOOGLE_CLIENT_ID', ''));
    }

    private function clientSecret(): string
    {
        return trim((string) Config::get('GOOGLE_CLIENT_SECRET', ''));
    }

    private function redirectUri(): string
    {
        $uri = trim((string) Config::get('GOOGLE_REDIRECT_URI', ''));

        return $uri !== '' ? $uri : self::DEFAULT_REDIRECT_URI;
    }

    /** @return array<string, mixed>|string */
    private function fetchClaims(string $code, string $verifier): array|string
    {
        $body = http_build_query([
            'code' => $code,
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
        ], '', '&', PHP_QUERY_RFC3986);

        try {
            $response = $this->http->send('POST', self::TOKEN_ENDPOINT, [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ], $body);
        } catch (Throwable $e) {
            error_log('Google token exchange failed: ' . $e->getMessage());

            return 'token_exchange_failed';
        }

        if ($response['status'] < 200 || $response['status'] >= 300) {
            return 'token_exchange_failed';
        }

        $data = json_decode($response['body'], true);
        if (!is_array($data)) {
            return 'invalid_token_response';
        }

        $idToken = $data['id_token'] ?? null;
        if (!is_string($idToken) || $idToken === '') {
            return 'invalid_token_response';
        }

        $claims = self::decodeIdToken($idToken);

        return $claims ?? 'invalid_token';
    }

    /** @return array<string, mixed>|null */
    private static function decodeIdToken(string $idToken): ?array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }

        $decoded = self::base64urlDecode($parts[1]);
        if ($decoded === null) {
            return null;
        }

        $claims = json_decode($decoded, true);

        return is_array($claims) ? $claims : null;
    }

    /** @param array<string, mixed> $claims */
    private function validateClaims(array $claims, string $nonce): ?string
    {
        $issuer = $claims['iss'] ?? null;
        if (!is_string($issuer) || !in_array($issuer, self::ISSUERS, true)) {
            return 'invalid_issuer';
        }

        $audience = $claims['aud'] ?? null;
        if (is_string($audience)) {
            $audienceOk = hash_equals($this->clientId(), $audience);
        } elseif (is_array($audience)) {
            $authorizedParty = $claims['azp'] ?? null;
            $audienceOk = in_array($this->clientId(), $audience, true)
                && (!is_string($authorizedParty) || hash_equals($this->clientId(), $authorizedParty));
        } else {
            $audienceOk = false;
        }
        if (!$audienceOk) {
            return 'invalid_audience';
        }

        $expiresAt = $claims['exp'] ?? null;
        if (!is_numeric($expiresAt) || (int) $expiresAt + 60 < time()) {
            return 'expired_token';
        }

        $tokenNonce = $claims['nonce'] ?? null;
        if (!is_string($tokenNonce) || !hash_equals($nonce, $tokenNonce)) {
            return 'invalid_nonce';
        }

        $subject = $claims['sub'] ?? null;
        $email = $claims['email'] ?? null;
        if (!is_string($subject) || $subject === '' || !is_string($email) || trim($email) === '') {
            return 'missing_identity';
        }

        $emailVerified = $claims['email_verified'] ?? false;
        if ($emailVerified !== true && $emailVerified !== 'true') {
            return 'email_unverified';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $claims
     * @return array{ok: bool, user_id: int|null, error: string|null}
     */
    private function resolveUser(array $claims): array
    {
        $subject = (string) $claims['sub'];
        $email = strtolower(trim((string) $claims['email']));

        $user = $this->users->findByGoogleSub($subject);
        if ($user === null) {
            $user = $this->users->findByEmail($email);
            if ($user !== null) {
                $existingSubject = $user['google_sub'] ?? null;
                if (is_string($existingSubject) && $existingSubject !== '' && $existingSubject !== $subject) {
                    return $this->failure('account_conflict');
                }
                if ($existingSubject === null || $existingSubject === '') {
                    $this->users->linkGoogleSub((int) $user['id'], $subject);
                    $user = $this->users->findById((int) $user['id']);
                    $linkedSubject = $user['google_sub'] ?? null;
                    if (!is_string($linkedSubject) || $linkedSubject !== $subject) {
                        return $this->failure('account_conflict');
                    }
                }
            }
        }

        if ($user === null) {
            $created = $this->createUser($email, $subject);
            if ($created['error'] !== null) {
                return $this->failure($created['error']);
            }
            if ($created['user_id'] === null) {
                return $this->failure('account_error');
            }
            $user = $this->users->findById($created['user_id']);
            if ($user !== null && $created['created']) {
                $this->sendWelcome($user);
            }
        }

        if ($user === null) {
            return $this->failure('account_error');
        }

        $this->auth->login($user);

        return ['ok' => true, 'user_id' => (int) $user['id'], 'error' => null];
    }

    /** @return array{user_id: int|null, created: bool, error: string|null} */
    private function createUser(string $email, string $subject): array
    {
        $base = $this->usernameFromEmail($email);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $username = $attempt === 1 ? $base : self::suffixedUsername($base, $attempt);
            if ($this->users->usernameExists($username)) {
                continue;
            }

            try {
                $userId = $this->users->createGoogleUser($username, $email, $subject);

                return ['user_id' => $userId, 'created' => true, 'error' => null];
            } catch (PDOException $e) {
                if ((string) $e->getCode() !== '23505') {
                    throw $e;
                }
                $existing = $this->users->findByGoogleSub($subject);
                if ($existing !== null) {
                    return ['user_id' => (int) $existing['id'], 'created' => false, 'error' => null];
                }
                $byEmail = $this->users->findByEmail($email);
                $existingSubject = $byEmail['google_sub'] ?? null;
                if ($byEmail !== null && is_string($existingSubject) && $existingSubject !== ''
                    && $existingSubject !== $subject) {
                    return ['user_id' => null, 'created' => false, 'error' => 'account_conflict'];
                }
            }
        }

        return ['user_id' => null, 'created' => false, 'error' => 'account_error'];
    }

    /** @param array<string, mixed> $user */
    private function sendWelcome(array $user): void
    {
        $username = (string) $user['username'];
        $email = (string) $user['email'];

        try {
            $message = $this->templates->welcomeGoogle($username);
            $this->mailer->send($email, $username, $message['subject'], $message['html'], $message['text']);
        } catch (Throwable $e) {
            error_log('Google welcome email failed: ' . $e->getMessage());
        }
    }

    private function usernameFromEmail(string $email): string
    {
        $local = strstr($email, '@', true);
        $local = is_string($local) ? strtolower($local) : 'user';
        $local = preg_replace('/[^a-z0-9_]+/', '_', $local) ?? '';
        $local = trim($local, '_');
        if (strlen($local) < 3) {
            $local = 'user_' . $local;
        }

        return substr($local, 0, 30);
    }

    private static function suffixedUsername(string $base, int $attempt): string
    {
        $suffix = '_' . $attempt;

        return substr($base, 0, 30 - strlen($suffix)) . $suffix;
    }

    private static function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $value): ?string
    {
        $remainder = strlen($value) % 4;
        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    /** @return array{ok: false, user_id: null, error: string} */
    private function failure(string $error): array
    {
        return ['ok' => false, 'user_id' => null, 'error' => $error];
    }
}
