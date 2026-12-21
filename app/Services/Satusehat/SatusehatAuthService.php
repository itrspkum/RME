<?php

namespace App\Services\Satusehat;

use App\Models\HospitalSetting;
use App\Models\SatusehatConfiguration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SatusehatAuthService
{
    public const SANDBOX_AUTH_URL = 'https://api-satusehat-stg.dto.kemkes.go.id/oauth2/v1';

    public const SANDBOX_FHIR_URL = 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1';

    public const PROD_AUTH_URL = 'https://api-satusehat.kemkes.go.id/oauth2/v1';

    public const PROD_FHIR_URL = 'https://api-satusehat.kemkes.go.id/fhir-r4/v1';

    public function getActiveConfig(): SatusehatConfiguration
    {
        $env = strtolower((string) HospitalSetting::getValue('satusehat_env', 'sandbox'));
        $env = in_array($env, ['sandbox', 'production'], true) ? $env : 'sandbox';

        $config = SatusehatConfiguration::query()->where('environment', $env)->first();
        if ($config) {
            return $config;
        }

        return SatusehatConfiguration::query()->create([
            'environment' => $env,
            'organization_id' => '10000001',
            'auth_url' => $env === 'production' ? self::PROD_AUTH_URL : self::SANDBOX_AUTH_URL,
            'fhir_base_url' => $env === 'production' ? self::PROD_FHIR_URL : self::SANDBOX_FHIR_URL,
            'simulation_mode' => true,
            'is_active' => true,
        ]);
    }

    public function getAccessToken(bool $forceRefresh = false): string
    {
        $config = $this->getActiveConfig();

        if (! $forceRefresh && $config->hasValidToken()) {
            return (string) $config->access_token;
        }

        if ($config->simulation_mode) {
            $token = 'sim-token-' . Str::random(32);
            $config->update([
                'access_token' => $token,
                'token_expires_at' => now()->addMinutes(50),
            ]);

            return $token;
        }

        if (empty($config->client_id) || empty($config->client_secret)) {
            throw new RuntimeException('Client ID dan Client Secret SATUSEHAT belum dikonfigurasi.');
        }

        $url = rtrim($config->auth_url, '/') . '/accesstoken?grant_type=client_credentials';

        $response = Http::asForm()
            ->timeout(20)
            ->post($url, [
                'client_id' => $config->client_id,
                'client_secret' => $config->client_secret,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal autentikasi OAuth2 SATUSEHAT: HTTP ' . $response->status() . ' — ' . $response->body());
        }

        $json = $response->json();
        $token = $json['access_token'] ?? null;
        if (! $token) {
            throw new RuntimeException('Respons OAuth2 SATUSEHAT tidak mengandung access_token.');
        }

        $expiresIn = (int) ($json['expires_in'] ?? 3599);
        $config->update([
            'access_token' => $token,
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn - 120)),
        ]);

        return $token;
    }

    /**
     * @return array{ok: bool, mode: string, environment: string, message: string}
     */
    public function testConnection(): array
    {
        $config = $this->getActiveConfig();

        try {
            $token = $this->getAccessToken(true);

            return [
                'ok' => $token !== '',
                'mode' => $config->simulation_mode ? 'Simulation / Dry-Run' : 'Live HTTP API',
                'environment' => strtoupper($config->environment),
                'message' => $config->simulation_mode
                    ? 'Mode simulasi aktif — payload FHIR R4 divalidasi lokal tanpa memanggil server Kemkes.'
                    : 'Koneksi OAuth2 SATUSEHAT berhasil memperoleh Access Token.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'mode' => $config->simulation_mode ? 'Simulation' : 'Live HTTP API',
                'environment' => strtoupper($config->environment),
                'message' => $e->getMessage(),
            ];
        }
    }
}
