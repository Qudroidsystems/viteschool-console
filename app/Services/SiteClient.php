<?php

namespace App\Services;

use App\Models\Website;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Signed calls to the public website. Every call, reading too, is a POST to one address with what to do in the body. */
class SiteClient
{
    private const PATH = 'api/console/site';

    public function __construct(private string $url, private string $key) {}

    public static function for(Website $site): self
    {
        return new self($site->url, $site->secret);
    }

    /** Reads a code made under Settings on the website. */
    public static function readCode(string $code): ?array
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! str_starts_with($code, 'VSW1.')) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr(substr($code, 5), '-_', '+/')), true);
        $url = is_string($data['u'] ?? null) ? rtrim($data['u'], '/') : '';
        $key = is_string($data['k'] ?? null) ? $data['k'] : '';
        $host = parse_url($url, PHP_URL_HOST);
        $local = in_array($host, ['localhost', '127.0.0.1'], true);
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match($local ? '#^https?://#i' : '#^https://#i', $url) || strlen($key) < 32) {
            return null;
        }

        return ['url' => $url, 'key' => $key];
    }

    public function ask(string $do, array $with = []): array
    {
        $body = json_encode(['do' => $do] + $with, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $time = (string) time();
        $nonce = Str::random(32);
        try {
            $res = Http::acceptJson()->timeout(40)->connectTimeout(8)->withoutRedirecting()->withHeaders([
                'X-Console-Time' => $time, 'X-Console-Nonce' => $nonce,
                'X-Console-Signature' => Signature::make($this->key, 'POST', self::PATH, $time, $nonce, $body),
                'User-Agent' => 'viteschool-console/1',
            ])->withBody($body, 'application/json')->post($this->url.'/'.self::PATH);
        } catch (ConnectionException) {
            throw new SiteException('The website could not be reached. Nothing was changed. Try again in a minute.', 'offline');
        }

        if ($res->successful() && $res->json('ok') === true) {
            return $res->json();
        }
        $code = $res->json('code');
        $said = is_string($res->json('message')) ? Str::limit($res->json('message'), 250) : '';
        throw match (true) {
            $code === 'bad_key', $code === 'not_connected' => new SiteException('The website no longer accepts this connection. Make a new code there under Settings and connect it again.', $code),
            $code === 'clock' => new SiteException('The website clock and the console clock are more than 10 minutes apart. Correct the wrong one.', $code),
            $code === 'changed' => new SiteException('Someone else changed this after you opened it. What you typed is still below. Saving again replaces their change.', $code),
            $code === 'missing' => new SiteException('That is not on the website any more.', $code),
            $code === 'invalid' => new SiteException($said ?: 'The website did not accept this. Check the fields below.', $code, $this->errors($res->json('errors'))),
            $res->status() === 429 => new SiteException('The website asked us to slow down. Try again in a minute.', 'busy'),
            $res->status() === 413 => new SiteException('That is too large for the website. Use a smaller picture.', 'large'),
            $res->status() === 404 => new SiteException('The website does not have the console update yet. Update the website first.', 'old'),
            $res->redirect() => new SiteException('The website sends visitors on to another address. Make a new code while using that address.', 'moved'),
            is_string($code) && $said !== '' => new SiteException('The website answered: '.$said, $code),
            default => new SiteException('The website has an error (code '.$res->status().'). Nothing may have been saved, so check before you try again.'),
        };
    }

    private function errors(mixed $errors): array
    {
        $out = [];
        foreach (is_array($errors) ? $errors : [] as $field => $messages) {
            // "audiences.0" belongs to the field "audiences"; "values.title" to "title"
            $name = explode('.', preg_replace('/^(values|images)\./', '', (string) $field))[0];
            foreach ((array) $messages as $m) {
                $out[$name][] = (string) $m;
            }
        }

        return $out;
    }
}
