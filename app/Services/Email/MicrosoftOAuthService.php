<?php

namespace App\Services\Email;

use App\Models\ShipmentLead\EmailAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MicrosoftOAuthService
{
    public const EXCHANGE_IMAP_SCOPE = 'https://ps.outlook.com/.default';

    /**
     * Obtain an OAuth 2.0 access token using Client Credentials flow
     * for Exchange Online IMAP (XOAUTH2).
     */
    public function getAccessToken(EmailAccount $account, bool $forceRefresh = false): string
    {
        $tenantId = trim((string) $account->oauth_tenant_id);
        $clientId = trim((string) $account->oauth_client_id);
        $clientSecret = $account->decrypted_client_secret;

        if ($tenantId === '' || $clientId === '' || $clientSecret === '') {
            throw new \RuntimeException(
                'Microsoft OAuth requires Tenant ID, Client ID, and Client Secret.'
            );
        }

        $cacheKey = 'm365_imap_token_' . sha1($tenantId . '|' . $clientId . '|' . $clientSecret);

        if (!$forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";

        $response = Http::asForm()
            ->timeout(20)
            ->post($tokenUrl, [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'scope' => self::EXCHANGE_IMAP_SCOPE,
                'grant_type' => 'client_credentials',
            ]);

        if (!$response->successful()) {
            $body = $response->json();
            $errorDetail = $body['error_description'] ?? $body['error'] ?? $response->body();
            throw new \RuntimeException(
                "Microsoft OAuth token request failed (HTTP {$response->status()}): {$errorDetail}"
            );
        }

        $data = $response->json();
        $accessToken = $data['access_token'] ?? '';

        if ($accessToken === '') {
            throw new \RuntimeException('Microsoft OAuth response did not contain an access_token.');
        }

        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $ttl = max(60, $expiresIn - 120);
        Cache::put($cacheKey, $accessToken, $ttl);

        return $accessToken;
    }
}
