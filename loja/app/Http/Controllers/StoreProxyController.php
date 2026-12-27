<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Client;

class StoreProxyController extends Controller
{
    /** Strip UTF-8 BOM bytes emitted by the SG dev server, then json_decode. */
    private function decodeBody($body): ?array
    {
        $raw = ltrim(str_replace("\xEF\xBB\xBF", '', (string) $body));
        return json_decode($raw, true) ?: null;
    }

    /**
     * Em produção, verificar o certificado TLS do SG (previne MITM).
     * Em local/testing, desactivar para permitir certificados auto-assinados.
     */
    private function tlsVerify(): bool
    {
        return app()->isProduction();
    }

    protected function getToken(): ?string
    {
        // Cache do token OAuth por 50 minutos (tokens tipicamente duram 1 hora)
        if (Cache::has('sg_oauth_token')) {
            return Cache::get('sg_oauth_token');
        }

        $sg = rtrim(config('services.sg.url', env('SG_URL', '')) , '/');
        $tokenPath = env('SG_OAUTH_TOKEN_PATH', '/api/oauth/token');
        $clientId = config('services.sg.client_id');
        $clientSecret = config('services.sg.client_secret');

        if (! $sg || ! $clientId || ! $clientSecret) return null;

        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);
        try {
            $res = $http->post($tokenPath, [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ],
                'http_errors' => false,
                'timeout' => 4,
            ]);
            $body = $this->decodeBody($res->getBody());
            $token = $body['access_token'] ?? null;
            if ($token) {
                Cache::put('sg_oauth_token', $token, now()->addMinutes(50));
            }
            return $token;
        } catch (\Exception $e) {
            return null;
        }
    }

    /** Parâmetros de filtragem permitidos no endpoint de planos. */
    private const PLANS_ALLOWED_PARAMS = ['page', 'per_page', 'search', 'categoria', 'velocidade', 'activo', 'tipo'];

    public function plans(Request $request)
    {
        // Comunicação real com o sistema de gestão (API principal em PROJECTO)
        // A API de planos do sistema expõe /api/planos (PlanoController@index).
        // Aqui fazemos apenas um proxy HTTP, sem simulações nem mocks.

        $sg = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')) , '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);

        try {
            $res = $http->get('/api/planos', [
                'query' => $request->only(self::PLANS_ALLOWED_PARAMS),
                'http_errors' => false,
                'timeout' => 4,
            ]);

            return response($res->getBody(), $res->getStatusCode())
                ->header('Content-Type', $res->getHeaderLine('Content-Type') ?: 'application/json');
        } catch (\Exception $e) {
            // Em caso de falha na comunicação, devolve erro explícito (sem esconder o problema)
            return response()->json([
                'success' => false,
                'error' => 'sg_unreachable',
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    // Chave fixa do cache de planos — permite limpeza directa pelo endpoint de bust
    private const PLAN_CACHE_KEY = 'sg_plan_templates';

    public function planTemplates(Request $request)
    {
        // Proxy para o catálogo público de templates de planos (familiares/empresariais)
        // Chave fixa (sem MD5 de params) para que o SG consiga invalidar via bustPlanCache()
        $cached = Cache::get(self::PLAN_CACHE_KEY);
        if ($cached !== null) {
            return response($cached, 200)
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        $sg = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')) , '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);

        try {
            $res = $http->get('/api/plan-templates', [
                // plan-templates é um catálogo estático — sem parâmetros do utilizador
                'http_errors' => false,
                'timeout' => 4,
            ]);

            $clean = ltrim(str_replace("\xEF\xBB\xBF", '', (string) $res->getBody()));

            if ($res->getStatusCode() === 200) {
                Cache::put(self::PLAN_CACHE_KEY, $clean, now()->addMinutes(10));
            }

            return response($clean, $res->getStatusCode())
                ->header('Content-Type', 'application/json')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'sg_unreachable',
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Endpoint interno chamado pelo SG após criar/editar/apagar um plano.
     * Limpa o cache local para forçar nova busca ao SG na próxima visita.
     */
    public function bustPlanCache(Request $request)
    {
        $secret = env('LOJA_INTERNAL_SECRET', '');
        if (empty($secret) || $request->header('X-Internal-Secret') !== $secret) {
            return response()->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        Cache::forget(self::PLAN_CACHE_KEY);

        return response()->json(['ok' => true]);
    }

    public function equipmentCatalog(Request $request)
    {
        // Proxy para o catálogo público de equipamentos à venda (gerido no SG)
        // Cache de 10 minutos para evitar chamadas repetidas ao SG
        $cacheKey = 'sg_equipment_catalog_' . md5(serialize($request->query()));
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response($cached, 200)->header('Content-Type', 'application/json');
        }

        $sg = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')) , '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);

        try {
            $res = $http->get('/api/equipment-catalog', [
                'query' => $request->only(['page', 'per_page', 'search', 'categoria', 'marca']),
                'http_errors' => false,
                'timeout' => 4,
            ]);

            $clean = ltrim(str_replace("\xEF\xBB\xBF", '', (string) $res->getBody()));

            if ($res->getStatusCode() === 200) {
                Cache::put($cacheKey, $clean, now()->addMinutes(10));
            }

            return response($clean, $res->getStatusCode())
                ->header('Content-Type', 'application/json');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'sg_unreachable',
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    /** Campos permitidos no payload de sincronização de ordens com o SG. */
    private const ORDER_SYNC_ALLOWED = [
        'nome', 'email', 'contato', 'nif', 'template_id',
        'loja_request_id', 'appointment_id', 'notas', 'morada',
    ];

    public function sendOrder(Request $request)
    {
        $token = $this->getToken();
        if (! $token) return response()->json(['error' => 'no_token'], 500);

        $payload = $request->only(self::ORDER_SYNC_ALLOWED);
        $sg = rtrim(config('services.sg.url', env('SG_URL', '')) , '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);
        $res = $http->post('/api/orders/sync', [
            'headers' => [
                'Authorization' => "Bearer $token",
                'Accept' => 'application/json',
            ],
            'json' => $payload,
            'http_errors' => false,
        ]);
        return response($res->getBody(), $res->getStatusCode())->header('Content-Type', $res->getHeaderLine('Content-Type'));
    }

    /**
     * lookupClienteSG
     * ───────────────
     * Searches the SG's clientes table by phone number.
     * Used as a fallback by the loja checkout form when the client is not found
     * in the local family_plan_requests table (e.g. existing SG clients who never
     * used the loja before).
     *
     * @return array ['found' => bool, 'name' => string, 'email' => string, 'nif' => string]
     */
    public function lookupClienteSG(string $phone): array
    {
        $apiToken = config('services.sg.api_token');
        if (! is_string($apiToken) || $apiToken === '') {
            throw new \RuntimeException('SG_API_TOKEN não configurado');
        }

        $sg = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')), '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);

        $headers = ['Accept' => 'application/json'];
        $headers['X-API-TOKEN'] = $apiToken;

        try {
            $res = $http->get('/api/cliente-lookup', [
                'headers'     => $headers,
                'query'       => ['phone' => $phone],
                'http_errors' => false,
                'timeout'     => 6,
            ]);

            if ($res->getStatusCode() !== 200) {
                throw new \RuntimeException('SG client lookup returned HTTP ' . $res->getStatusCode());
            }
            $body = $this->decodeBody($res->getBody());
            if (! is_array($body) || ! array_key_exists('found', $body)) {
                throw new \RuntimeException('SG client lookup returned invalid JSON');
            }
            return $body;
        } catch (\Throwable $e) {
            \Log::warning('lookupClienteSG: SG unavailable', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * syncJanela
     * ──────────
     * Called by FamilyPlanRequestAdminController when admin confirms a payment.
     * POSTs to /api/janela-autovenda on the SG to find/create the client
     * and extend (or initialise) their plan window.
     *
     * @param  array  $data  Keys: nome, email, contato, nif, template_id, loja_request_id
     * @return array  ['success' => bool, 'data' => [...] | null, 'error' => string|null]
     */
    /**
     * Devolve o número actual de clientes activos consultado ao SG.
     * Cache de 30 minutos no servidor. Usado de forma assíncrona pela página inicial.
     */
    public function activeClients(): \Illuminate\Http\JsonResponse
    {
        $cacheKey = 'sg_active_clients_count';
        if (Cache::has($cacheKey)) {
            return response()->json(['count' => Cache::get($cacheKey)]);
        }

        $sg      = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')), '/');
        $apiPath = config('services.sg.active_clients_path', '/api/stats/active-clients');
        $headers = ['Accept' => 'application/json'];
        $apiToken = config('services.sg.api_token');
        if ($apiToken) {
            $headers['X-API-TOKEN'] = $apiToken;
        }

        try {
            $res = (new Client(['timeout' => 4, 'verify' => $this->tlsVerify()]))->get($sg . $apiPath, [
                'headers'     => $headers,
                'http_errors' => false,
            ]);
            if ($res->getStatusCode() === 200) {
                $raw   = ltrim(str_replace("\xEF\xBB\xBF", '', (string) $res->getBody()));
                $body  = json_decode($raw, true);
                $count = $body['active_clients'] ?? $body['count'] ?? $body['total']
                      ?? ($body['data']['count'] ?? null)
                      ?? ($body['data']['active_clients'] ?? null);
                if (is_numeric($count) && $count >= 0) {
                    $count = (int) $count;
                    Cache::put($cacheKey, $count, now()->addMinutes(30));
                    return response()->json(['count' => $count]);
                }
            }
        } catch (\Throwable $e) {
            // SG inacessível — devolve null silenciosamente
        }

        return response()->json(['count' => null]);
    }

    public function syncJanela(array $data): array
    {
        $sg = rtrim(config('services.sg.url', env('SG_URL', 'http://127.0.0.1:8000')), '/');
        $http = new Client(['base_uri' => $sg, 'verify' => $this->tlsVerify()]);

        $headers = ['Accept' => 'application/json'];
        $apiToken = config('services.sg.api_token');
        if ($apiToken) {
            $headers['X-API-TOKEN'] = $apiToken;
        }

        try {
            $res = $http->post('/api/janela-autovenda', [
                'headers'     => $headers,
                'json'        => $data,
                'http_errors' => false,
                'timeout'     => 12,
            ]);

            $body = $this->decodeBody($res->getBody());

            if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                return ['success' => true, 'data' => $body, 'error' => null];
            }

            \Log::error('syncJanela: SG returned error', [
                'status' => $res->getStatusCode(),
                'body'   => $body,
                'data'   => $data,
            ]);

            return [
                'success' => false,
                'data'    => $body,
                'error'   => $body['message'] ?? 'SG returned HTTP ' . $res->getStatusCode(),
            ];
        } catch (\Exception $e) {
            \Log::error('syncJanela: could not reach SG', ['error' => $e->getMessage(), 'data' => $data]);
            return ['success' => false, 'data' => null, 'error' => 'sg_unreachable: ' . $e->getMessage()];
        }
    }
}
