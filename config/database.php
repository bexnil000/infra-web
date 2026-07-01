<?php
declare(strict_types=1);

/**
 * Cliente REST para Supabase.
 *
 * En Supabase crea el proyecto, ejecuta supabase_schema.sql en el SQL Editor
 * y copia aqui tu Project URL y Service Role Key.
 *
 * IMPORTANTE: esta key vive solo en PHP del servidor. Nunca la pongas en JS.
 */
const SUPABASE_URL = 'https://TU-PROYECTO.supabase.co';
const SUPABASE_SERVICE_ROLE_KEY = 'TU_SERVICE_ROLE_KEY';

function supabase_is_configured(): bool
{
    return SUPABASE_URL !== 'https://TU-PROYECTO.supabase.co'
        && SUPABASE_SERVICE_ROLE_KEY !== 'TU_SERVICE_ROLE_KEY';
}

function supabase_url(string $table, array $query = []): string
{
    $baseUrl = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . rawurlencode($table);

    if (!$query) {
        return $baseUrl;
    }

    return $baseUrl . '?' . http_build_query($query);
}

function supabase_headers(array $extra = []): array
{
    return array_merge([
        'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
        'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
        'Content-Type: application/json',
        'Accept: application/json',
    ], $extra);
}

function supabase_request(string $method, string $table, array $query = [], ?array $payload = null, array $extraHeaders = []): array
{
    if (!supabase_is_configured()) {
        throw new RuntimeException('Supabase no esta configurado. Edita config/database.php con SUPABASE_URL y SUPABASE_SERVICE_ROLE_KEY.');
    }

    $url = supabase_url($table, $query);
    $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE);
    $headers = supabase_headers($extraHeaders);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $responseBody = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false) {
            throw new RuntimeException('Error de conexion con Supabase: ' . $error);
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);

        $responseBody = file_get_contents($url, false, $context);
        $statusCode = 0;

        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $statusCode = (int) $matches[1];
        }

        if ($responseBody === false) {
            throw new RuntimeException('Error de conexion con Supabase.');
        }
    }

    $decoded = $responseBody === '' ? [] : json_decode($responseBody, true);

    if ($statusCode < 200 || $statusCode >= 300) {
        $message = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? $responseBody) : $responseBody;
        throw new RuntimeException('Supabase respondio con error: ' . $message);
    }

    return is_array($decoded) ? $decoded : [];
}

function supabase_select(string $table, array $filters = [], string $select = '*', ?int $limit = null, array $extraQuery = []): array
{
    $query = array_merge(['select' => $select], $extraQuery);

    foreach ($filters as $column => $value) {
        $query[$column] = 'eq.' . $value;
    }

    if ($limit !== null) {
        $query['limit'] = (string) $limit;
    }

    return supabase_request('GET', $table, $query);
}

function supabase_select_one(string $table, array $filters = [], string $select = '*', array $extraQuery = []): ?array
{
    $rows = supabase_select($table, $filters, $select, 1, $extraQuery);
    return $rows[0] ?? null;
}

function supabase_insert(string $table, array $data): ?array
{
    $rows = supabase_request('POST', $table, [], $data, ['Prefer: return=representation']);
    return $rows[0] ?? null;
}

function supabase_update(string $table, array $filters, array $data): array
{
    $query = [];

    foreach ($filters as $column => $value) {
        $query[$column] = 'eq.' . $value;
    }

    return supabase_request('PATCH', $table, $query, $data, ['Prefer: return=representation']);
}

function supabase_delete(string $table, array $filters): void
{
    $query = [];

    foreach ($filters as $column => $value) {
        $query[$column] = 'eq.' . $value;
    }

    supabase_request('DELETE', $table, $query);
}
