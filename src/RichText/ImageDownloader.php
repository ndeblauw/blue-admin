<?php

namespace Ndeblauw\BlueAdmin\RichText;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

/** Gets images from addresses in stored texts, which can be written by anyone who could edit those texts. */
class ImageDownloader
{
    public function __construct(private PendingImages $pendingImages) {}

    /** The content of the image, or null when it is not an image or may not be requested. */
    public function download(string $url): ?string
    {
        if (preg_match('#^data:image/[\w.+-]+;base64,(.+)$#s', $url, $match) === 1) {
            return $this->imageOrNull((string) base64_decode($match[1]));
        }

        for ($request = 0; $request < 4; $request++) {
            $address = $this->publicAddress($url);

            if ($address === null) {
                return null;
            }

            try {
                $response = $this->request($url, $address);
            } catch (Throwable) {
                return null;
            }

            if (! $response->redirect()) {
                return $response->successful() ? $this->imageOrNull($response->body()) : null;
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));
        }

        return null;
    }

    /** Waits and tries again when the server gets too many requests, which many images on one site can cause. */
    private function request(string $url, string $address): Response
    {
        for ($attempt = 1; ; $attempt++) {
            $response = Http::timeout(20)->connectTimeout(5)->withoutRedirecting()->withOptions([
                // Connects to the address that was checked, whatever the name resolves to later.
                'curl' => [CURLOPT_RESOLVE => [$address]],
                'progress' => fn (int $total, int $downloaded): bool => $downloaded > $this->pendingImages->maximumBytes(),
            ])->get($url);

            if ($response->status() !== 429 || $attempt === 4) {
                return $response;
            }

            Sleep::for(min(120, (int) $response->header('Retry-After') ?: 30))->seconds();
        }
    }

    /** @return ?string The host, port and IP address in the format of curl, or null when the server is not on the internet. */
    private function publicAddress(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || blank($parts['host'] ?? null)) {
            return null;
        }

        $host = trim($parts['host'], '[]');
        $address = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return null;
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return "{$host}:{$port}:{$address}";
    }

    private function imageOrNull(string $content): ?string
    {
        if (strlen($content) > $this->pendingImages->maximumBytes()) {
            return null;
        }

        $type = getimagesizefromstring($content)[2] ?? null;

        return in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true) ? $content : null;
    }
}
