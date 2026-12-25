<?php

namespace Pims\Common\Clients;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceApiException;

final class ServiceHttpClient
{
    public function __construct(private Client $client, private Request $incoming)
    {
    }

    public function request(string $service, string $method, string $path, ?string $token = null,
                            ?array $data = null, int $timeout = 5, ?string $stockKey = null): array
    {
        $base = config("services.pims.{$service}_url");
        if (!$base || !str_starts_with($path, '/')) {
            throw new ServiceApiException(503, "Thiếu cấu hình dịch vụ $service.");
        }

        $headers = ['Accept' => 'application/json'];
        if ($stockKey !== null) {
            $headers['X-Pims-Stock-Key'] = $stockKey;
        }
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }
        if ($id = $this->incoming->header('X-Correlation-ID')) {
            $headers['X-Correlation-ID'] = $id;
        }
        $options = [
            'headers' => $headers, 'http_errors' => false, 'allow_redirects' => false,
            'connect_timeout' => 2, 'timeout' => $timeout,
        ];
        if ($data !== null) {
            $options['json'] = $data;
        }
        try {
            $response = $this->client->request($method, rtrim($base, '/').$path, $options);
        } catch (GuzzleException $e) {
            throw new ServiceApiException(503, "Không kết nối được dịch vụ $service.");
        }

        $code = $response->getStatusCode();
        if ($code === 204) {
            return [];
        }
        $payload = json_decode((string) $response->getBody(), true);
        if (!is_array($payload) || $code >= 500 || ($code >= 300 && $code < 400)) {
            throw new ServiceApiException(502, "Dịch vụ $service chưa sẵn sàng.");
        }
        if ($code >= 400) {
            throw new ServiceApiException($code, $payload['message'] ?? 'Yêu cầu không hợp lệ.', $payload['errors'] ?? []);
        }
        return $payload;
    }
}
