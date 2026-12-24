<?php

declare(strict_types=1);

/**
 * Cliente cURL server-side exclusivo para a API do gerador principal (https://geradorproxy.online).
 */
final class GeneratorApiClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct(?string $baseUrl = null, ?int $timeout = null)
    {
        $this->baseUrl = rtrim($baseUrl ?? Env::get('GENERATOR_API_BASE_URL', 'https://geradorproxy.online'), '/');
        $this->timeout = $timeout ?? (int) Env::get('GENERATOR_API_TIMEOUT', '20');
    }

    /**
     * Testa se o API Token responde e é aceito pelo gerador principal.
     * Consulta GetKeyInfo com uma chave sentinela: se o token for inválido, a API retorna erro de autenticação/token.
     */
    public function testConnection(string $token): array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return ['ok' => false, 'message' => 'API Token vazio.'];
        }

        $res = $this->getKeyInfo($cleanToken, '__PING_TEST__');

        if (!$res['transport_ok']) {
            return ['ok' => false, 'message' => $res['message']];
        }

        $data = $res['data'];
        $msg = strtolower((string) ($data['message'] ?? ''));

        // Se a API acusar token inválido / não autorizado / HTTP 401/403
        if (
            in_array($res['http_code'], [401, 403], true) ||
            str_contains($msg, 'token') ||
            str_contains($msg, 'inválid') ||
            str_contains($msg, 'invalid') ||
            str_contains($msg, 'autoriz')
        ) {
            return [
                'ok'      => false,
                'message' => $data['message'] ?? 'Token inválido ou não autorizado pelo gerador.',
            ];
        }

        // Caso responda JSON válido (ex: exists=false / chave não encontrada), a autenticação passou
        if (is_array($data) && isset($data['status'])) {
            return [
                'ok'      => true,
                'message' => 'Conexão validada com sucesso em ' . $this->baseUrl,
            ];
        }

        return [
            'ok'      => false,
            'message' => 'Resposta inesperada do servidor do gerador (HTTP ' . $res['http_code'] . ').',
        ];
    }

    /**
     * POST /CreateKeyAPI.php
     */
    public function createKeys(string $token, array $params): array
    {
        $payload = [
            'app_id'   => (int) $params['app_id'],
            'duration' => (int) $params['duration'],
            'unit'     => (string) $params['unit'],
            'quantity' => (int) $params['quantity'],
        ];

        if (!empty($params['prefix'])) {
            $payload['prefix'] = (string) $params['prefix'];
        }
        if (!empty($params['panel_name'])) {
            $payload['panel_name'] = (string) $params['panel_name'];
        }

        return $this->request('POST', '/CreateKeyAPI.php', $token, $payload);
    }

    /**
     * POST /ResetKeyAPI.php
     */
    public function resetKey(string $token, string $key): array
    {
        return $this->request('POST', '/ResetKeyAPI.php', $token, ['key' => $key]);
    }

    /**
     * GET /GetKeyInfo.php?key={CHAVE}
     */
    public function getKeyInfo(string $token, string $key): array
    {
        return $this->request('GET', '/GetKeyInfo.php?key=' . rawurlencode($key), $token);
    }

    private function request(string $method, string $path, string $token, ?array $jsonBody = null): array
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init($url);

        if ($ch === false) {
            return [
                'transport_ok' => false,
                'http_code'    => 0,
                'data'         => null,
                'message'      => 'Falha ao inicializar cURL.',
            ];
        }

        $headers = [
            'Authorization: Bearer ' . trim($token),
            'Accept: application/json',
        ];

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($jsonBody ?? [], JSON_UNESCAPED_UNICODE);
        }

        $opts[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $opts);

        $rawBody = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawBody === false) {
            return [
                'transport_ok' => false,
                'http_code'    => $httpCode,
                'data'         => null,
                'message'      => 'Erro de comunicação com o gerador: ' . ($curlErr ?: 'Timeout/conexão recusada'),
            ];
        }

        $decoded = json_decode((string) $rawBody, true);
        if (!is_array($decoded)) {
            return [
                'transport_ok' => false,
                'http_code'    => $httpCode,
                'data'         => null,
                'message'      => "Resposta inválida do gerador (HTTP {$httpCode}).",
            ];
        }

        return [
            'transport_ok' => true,
            'http_code'    => $httpCode,
            'data'         => $decoded,
            'message'      => (string) ($decoded['message'] ?? ''),
        ];
    }
}
