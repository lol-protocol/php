<?php

declare(strict_types=1);

namespace App\Support\Operacion\Apm;

use App\Support\Nucleo\ServiceLocator;

/**
 * Sampling, sending the payload and reading the configuration.
 *
 * Part of App\Support\Operacion\APM (its constants and state): it only holds the methods.
 */
trait Envio
{
    public function flush(): void
    {
        if (!$this->enabled || (empty($this->transactions) && empty($this->errors))) {
            return;
        }

        $payload = [
            'service' => $this->config['service_name'],
            'environment' => $this->config['environment'],
            'transactions' => array_values($this->transactions),
            'errors' => $this->errors,
            'timestamp' => microtime(true),
        ];

        $this->send($payload);
        $this->transactions = [];
        $this->errors = [];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function send(array $payload): void
    {
        if (empty($this->config['endpoint'])) {
            return;
        }

        $url = parse_url($this->config['endpoint']);
        if ($url === false || !isset($url['host'])) {
            return;
        }

        $isSecure = ($url['scheme'] ?? 'http') === 'https';
        $port = $url['port'] ?? ($isSecure ? 443 : 80);
        $path = ($url['path'] ?? '/') . (isset($url['query']) ? '?' . $url['query'] : '');
        $body = (string)json_encode($payload);

        $socket = @fsockopen(($isSecure ? 'ssl://' : '') . $url['host'], (int)$port, $errno, $errstr, 2);
        if ($socket === false) {
            ServiceLocator::getInstance()->getLogger()->warning('APM send failed', [
                'endpoint' => $this->config['endpoint'],
                'error' => $errstr,
            ]);
            return;
        }

        // Fire-and-forget: write the request and close without waiting for a
        // response, so exporting metrics never adds latency to the request
        // that triggered this flush.
        $request = "POST {$path} HTTP/1.1\r\n" .
            "Host: {$url['host']}\r\n" .
            "Content-Type: application/json\r\n" .
            "Authorization: Bearer {$this->config['api_key']}\r\n" .
            "Content-Length: " . strlen($body) . "\r\n" .
            "Connection: Close\r\n\r\n" .
            $body;

        fwrite($socket, $request);
        fclose($socket);
    }

    private function shouldSample(): bool
    {
        // En [0, 1): con tasa 0 nunca da verdadero y con tasa 1 siempre (mt_rand(0, 1000) / 1000 llegaba a 1 y a 0 con la misma
        // probabilidad que a cualquier otro milésimo, y con el <= muestreaba un poco de más).
        return mt_rand() / (mt_getrandmax() + 1) < $this->config['sample_rate'];
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getConfig(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }
}
