<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use RuntimeException;
use SimpleXMLElement;

final class NationalNewsFeed
{
    public function __construct(private readonly Client $http) {}

    public function fetch(): array
    {
        $publisher = config('national_news.publisher_rss');
        $google = config('national_news.google_rss');
        $converter = config('national_news.rss2json_url');
        $sources = [
            'publisher_rss' => [$publisher, null],
            'google_rss' => [$google, 'news.google.com'],
            'rss2json' => [$converter, 'api.rss2json.com'],
        ];
        $diagnostics = [];

        foreach ($sources as $source => [$url, $expectedHost]) {
            $host = $this->host($url);
            if (! $host || ($expectedHost && $host !== $expectedHost)) {
                continue;
            }
            try {
                [$body] = $this->download($url, 512 * 1024, 8);
                $items = $this->items($body, $source);
                if ($items !== []) {
                    return compact('source', 'items', 'diagnostics');
                }
                $diagnostics[$source] = 'tidak ada entri yang valid dan relevan';
            } catch (TransferException) {
                $diagnostics[$source] = 'transfer gagal (koneksi, TLS, timeout, atau batas respons)';
            } catch (RuntimeException $e) {
                $diagnostics[$source] = $e->getMessage();
            }
        }

        return ['source' => null, 'items' => [], 'diagnostics' => $diagnostics];
    }

    private function items(string $body, string $source): array
    {
        if ($source === 'rss2json') {
            $json = json_decode($body, true);
            $entries = ($json['status'] ?? null) === 'ok' ? ($json['items'] ?? null) : null;
            if (! is_array($entries) || ! array_is_list($entries)) {
                throw new RuntimeException('JSON tidak valid');
            }
        } else {
            // No DTD/entity expansion or network resolution.
            if (stripos($body, '<!DOCTYPE') !== false || str_contains($body, "\0")) {
                throw new RuntimeException('RSS tidak valid');
            }
            $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET);
            if (! $xml || $xml->getName() !== 'rss' || ! isset($xml->channel)) {
                throw new RuntimeException('RSS tidak valid');
            }
            $entries = $xml->channel->item;
        }

        $items = [];
        $imageBudget = 12;
        foreach ($entries as $entry) {
            $raw = $entry instanceof SimpleXMLElement ? $this->rssEntry($entry) : $entry;
            if (! is_array($raw)) {
                continue;
            }
            $title = $this->text($raw['title'] ?? null, 350);
            $link = is_string($raw['link'] ?? null) ? explode('#', trim($raw['link']), 2)[0] : '';
            $host = $this->host($link);
            $isGoogle = $host === 'news.google.com';
            $path = parse_url($link, PHP_URL_PATH);
            if ($title === '' || ! $host || ! $path || $path === '/'
                || ($isGoogle && ! preg_match('~^/(?:rss/)?(?:articles|read)/[A-Za-z0-9_-]+$~D', $path))
                || (! $isGoogle && ! in_array($host, config('national_news.article_hosts'), true))
                || ($source === 'publisher_rss' && $isGoogle)
                || ! preg_match('/\b(perikanan|kelautan|budidaya|budi daya|nelayan|akuakultur|tambak|perairan|aquaculture|fisheries|marine)\b/iu',
                    $title.' '.$this->text($raw['description'] ?? null, 1500))) {
                continue;
            }

            // Tracking parameters on Google News are not part of its article ID.
            $key = $isGoogle ? 'google:'.basename($path) : $link;
            if (isset($items[$key])) {
                continue;
            }
            $publisher = $this->text($raw['publisher'] ?? $raw['author'] ?? null, 160);
            if ($publisher === '' && ! $isGoogle) {
                $publisher = $this->text(config('national_news.publisher_name'), 160);
            }
            if ($publisher === '' && $isGoogle && str_contains($title, ' - ')) {
                $publisher = $this->text(substr($title, strrpos($title, ' - ') + 3), 160);
            }
            if ($publisher !== '' && strlen($title) > strlen(' - '.$publisher) && str_ends_with($title, ' - '.$publisher)) {
                $title = substr($title, 0, -strlen(' - '.$publisher));
            }
            $image = null;
            $enclosure = is_array($raw['enclosure'] ?? null) ? $raw['enclosure'] : [];
            $enclosureImage = is_string($enclosure['type'] ?? null) && str_starts_with(strtolower($enclosure['type']), 'image/')
                ? ($enclosure['link'] ?? null) : null;
            foreach ([$raw['thumbnail'] ?? null, $raw['enclosure_image'] ?? $enclosureImage] as $candidate) {
                if ($imageBudget > 0 && in_array($this->host($candidate), config('national_news.image_hosts'), true)) {
                    $imageBudget--;
                    if ($this->validImage($candidate)) {
                        $image = $candidate;
                        break;
                    }
                }
            }
            $items[$key] = [
                'title' => $title,
                'publisher' => $publisher ?: ($isGoogle ? 'Google News' : $host),
                'published_at' => $this->date($raw['pubDate'] ?? null),
                'article_url' => $link,
                'image_url' => $image,
            ];
            if (count($items) >= 30) {
                break;
            }
        }

        $items = array_values($items);
        usort($items, static fn (array $a, array $b) => $b['published_at'] <=> $a['published_at']);

        return $items;
    }

    private function rssEntry(SimpleXMLElement $item): array
    {
        $media = $item->children('http://search.yahoo.com/mrss/');

        return [
            'title' => (string) $item->title,
            'link' => (string) $item->link,
            'description' => (string) $item->description,
            'publisher' => (string) $item->source,
            'pubDate' => (string) $item->pubDate,
            'thumbnail' => (string) ($media->thumbnail->attributes()?->url ?? ''),
            'enclosure_image' => str_starts_with(strtolower((string) ($item->enclosure['type'] ?? '')), 'image/')
                ? (string) $item->enclosure['url'] : null,
        ];
    }

    private function validImage(string $url): bool
    {
        try {
            [$body, $type] = $this->download($url, 2 * 1024 * 1024, 3);
            $info = @getimagesizefromstring($body);

            return in_array($type, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)
                && ($info['mime'] ?? null) === $type && $info[0] > 0 && $info[1] > 0
                && $info[0] <= 4096 && $info[1] <= 4096;
        } catch (TransferException|RuntimeException) {
            return false;
        }
    }

    private function download(string $url, int $limit, int $timeout): array
    {
        $buffer = Utils::streamFor();
        $written = 0;
        $sink = FnStream::decorate($buffer, ['write' => static function (string $chunk) use ($buffer, $limit, &$written) {
            $written += strlen($chunk);
            if ($written > $limit) {
                throw new RuntimeException('respons terlalu besar');
            }

            return $buffer->write($chunk);
        }]);
        $response = $this->http->get($url, [
            'sink' => $sink,
            'verify' => true,
            'allow_redirects' => false,
            'http_errors' => false,
            'timeout' => $timeout,
            'connect_timeout' => min(2, $timeout),
            'decode_content' => false,
            'headers' => ['Accept-Encoding' => 'identity'],
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException('HTTP '.$response->getStatusCode());
        }
        $body = (string) $response->getBody();
        if (strlen($body) > $limit) {
            throw new RuntimeException('respons terlalu besar');
        }

        return [$body, strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]))];
    }

    private function host(mixed $url): ?string
    {
        if (! is_string($url) || strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? null) === 'https' && ($parts['port'] ?? 443) === 443
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && preg_match('/^(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*$/D', $host) ? $host : null;
    }

    private function text(mixed $value, int $limit): string
    {
        if (! is_string($value)) {
            return '';
        }

        return mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), 0, $limit);
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/\b\d{4}\b/', $value)) {
            return null;
        }
        try {
            $date = CarbonImmutable::parse($value, 'UTC');
            $errors = DateTimeImmutable::getLastErrors();

            return $errors === false ? $date->utc()->toIso8601String() : null;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
