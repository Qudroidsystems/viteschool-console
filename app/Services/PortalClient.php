<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Signed calls to one portal's /api/console endpoints (routes/console_api.php on the portal). */
class PortalClient
{
    public function __construct(private string $url, private string $key, private int $timeout = 25) {}

    /** Reads a connection code made on a portal's Module Access page. */
    public static function readCode(string $code): ?array
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! str_starts_with($code, 'VSC1.')) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr(substr($code, 5), '-_', '+/')), true);
        $url = rtrim((string) ($data['u'] ?? ''), '/');
        if (! preg_match('#^https?://[^/\s]+#i', $url) || strlen((string) ($data['k'] ?? '')) < 32) {
            return null;
        }

        return ['url' => $url, 'key' => $data['k']];
    }

    /** The https form of a plain http address. Null when it is https already, or a copy on this computer. */
    public static function secure(?string $url): ?string
    {
        $local = in_array(strtolower((string) parse_url((string) $url, PHP_URL_HOST)), ['localhost', '127.0.0.1'], true);

        return ! $local && preg_match('#^http://#i', (string) $url) ? 'https://'.substr($url, 7) : null;
    }

    public static function keyId(string $key): string
    {
        return substr(hash('sha256', $key), 0, 24);
    }

    public function get(string $what): array
    {
        return $this->call('GET', $what);
    }

    public function post(string $what, array $data = []): array
    {
        return $this->call('POST', $what, $data);
    }

    private function call(string $method, string $what, ?array $data = null): array
    {
        $path = 'api/console/'.$what;
        $body = $data === null ? '' : json_encode((object) $data);
        $time = (string) time();
        $nonce = Str::random(32);

        $http = Http::acceptJson()->timeout($this->timeout)->connectTimeout(8)->withoutRedirecting()->withHeaders([
            'X-Console-Time' => $time, 'X-Console-Nonce' => $nonce,
            'X-Console-Signature' => Signature::make($this->key, $method, $path, $time, $nonce, $body),
            'User-Agent' => 'viteschool-console/1',
        ]);
        if ($body !== '') {
            $http = $http->withBody($body, 'application/json');
        }

        try {
            $res = $http->send($method, $this->url.'/'.$path);
        } catch (ConnectionException $e) {
            $why = Str::contains($e->getMessage(), ['SSL', 'certificate']) ? 'Its security certificate could not be checked.'
                : (Str::contains($e->getMessage(), 'timed out') ? 'It took too long to answer.' : 'Nothing answered at that address.');
            throw new PortalException('The portal could not be reached. '.$why, false);
        }

        if ($res->successful() && $res->json('ok') === true) {
            return $res->json();
        }
        throw match (true) {
            $res->redirect() => new PortalException('The portal sends visitors on to '.Str::limit((string) $res->header('Location'), 80).'. Make a new connection code while using that address.'),
            is_string($res->json('code')) => new PortalException(match ($res->json('code')) {
                'bad_key' => 'The portal no longer accepts this key. Make a new connection code there and paste it in this school\'s settings.',
                'not_connected' => 'The portal has no connection code yet. Make one there under Module Access.',
                'clock' => 'The portal clock and the console clock are more than 10 minutes apart. Correct the wrong one.',
                default => 'The portal answered: '.Str::limit((string) $res->json('message'), 150),
            }),
            $res->status() === 404 => new PortalException('The portal does not have the console files yet. Upload the latest portal update to it.'),
            $res->status() === 429 => new PortalException('The portal asked us to slow down. Try again in a minute.'),
            $res->serverError() => new PortalException('The portal has an error (code '.$res->status().'). Look in storage/logs on the portal.', $res->status() !== 503),
            default => new PortalException('The portal gave an answer the console does not understand (code '.$res->status().').'),
        };
    }
}
