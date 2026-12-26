<?php
namespace App\Services;

use App\Models\Business;
use App\Models\MetaConnection;
use Illuminate\Support\Facades\Http;

class MetaOAuthService
{
    public function configured(): bool
    {
        return (bool) (config('adleadflow.meta.app_id') && config('adleadflow.meta.app_secret'));
    }

    public function redirectUri(): string
    {
        return config('adleadflow.meta.oauth_redirect') ?: url('/meta-connect/oauth/callback');
    }

    public function dialogUrl(string $state): string
    {
        $params = [
            'client_id' => config('adleadflow.meta.app_id'),
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'scope' => implode(',', config('adleadflow.meta.scopes')),
            'response_type' => 'code',
        ];
        return 'https://www.facebook.com/' . config('adleadflow.meta.graph_version') . '/dialog/oauth?' . http_build_query($params);
    }

    private function graph(): string
    {
        return 'https://graph.facebook.com/' . config('adleadflow.meta.graph_version');
    }

    public function friendlyError(?array $error, string $fallback = 'Meta se connect nahi ho paya. Dobara try karo.'): string
    {
        $msg = $error['message'] ?? '';
        $code = $error['code'] ?? null;
        if ($code === 190 || str_contains(strtolower($msg), 'access token')) {
            return 'Facebook login expire ho gaya hai. Connect Facebook se dobara login karo.';
        }
        if ($code === 200 || str_contains(strtolower($msg), 'permission')) {
            return 'Meta permission nahi mili. App review me ads_management aur leads_retrieval approve karwana hoga.';
        }
        if ($code === 17 || $code === 32 || str_contains(strtolower($msg), 'rate limit')) {
            return 'Meta ne thodi der ke liye limit laga di hai. Kuch minute baad try karo.';
        }
        if (str_contains(strtolower($msg), 'ad account')) {
            return 'Ad account me problem hai. Ads Manager me payment method aur account status check karo.';
        }
        return $msg ? ($fallback . ' (' . $msg . ')') : $fallback;
    }

    /** Exchange code -> short token -> long-lived token, fetch assets, save connection. */
    public function handleCallback(Business $business, string $code): MetaConnection
    {
        if (!$this->configured()) {
            throw new \RuntimeException('Meta app ID/secret set nahi hai. Admin ko .env me META_APP_ID aur META_APP_SECRET daalna hoga.');
        }
        $resp = Http::timeout(20)->get($this->graph() . '/oauth/access_token', [
            'client_id' => config('adleadflow.meta.app_id'),
            'client_secret' => config('adleadflow.meta.app_secret'),
            'redirect_uri' => $this->redirectUri(),
            'code' => $code,
        ]);
        if (!$resp->successful() || !$resp->json('access_token')) {
            throw new \RuntimeException($this->friendlyError($resp->json('error')));
        }
        $short = $resp->json('access_token');

        $long = Http::timeout(20)->get($this->graph() . '/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('adleadflow.meta.app_id'),
            'client_secret' => config('adleadflow.meta.app_secret'),
            'fb_exchange_token' => $short,
        ]);
        $token = $long->successful() && $long->json('access_token') ? $long->json('access_token') : $short;
        $expiresIn = $long->json('expires_in') ?: $resp->json('expires_in');

        $assets = $this->fetchAssets($token);

        $conn = $business->metaConnection ?? new MetaConnection(['business_id' => $business->id]);
        $conn->fill([
            'meta_user_id' => $assets['user']['id'] ?? null,
            'meta_user_name' => $assets['user']['name'] ?? null,
            'available_pages' => $assets['pages'],
            'available_ad_accounts' => $assets['ad_accounts'],
            'available_instagram' => $assets['instagram'],
            'scopes' => config('adleadflow.meta.scopes'),
            'token_expires_at' => $expiresIn ? now()->addSeconds((int) $expiresIn) : now()->addDays(60),
            'status' => 'connected',
            'connected_at' => now(),
            'last_sync_status' => 'oauth_connected',
            'last_sync_error' => null,
        ]);
        $conn->access_token = $token;
        // Preselect first assets if nothing chosen yet.
        if (!$conn->page_id && !empty($assets['pages'][0])) {
            $conn->page_id = $assets['pages'][0]['id'];
            $conn->page_name = $assets['pages'][0]['name'] ?? null;
            if (!empty($assets['pages'][0]['access_token'])) $conn->page_access_token = $assets['pages'][0]['access_token'];
        }
        if (!$conn->ad_account_id && !empty($assets['ad_accounts'][0])) {
            $conn->ad_account_id = $assets['ad_accounts'][0]['id'];
        }
        if (!$conn->instagram_id && !empty($assets['instagram'][0])) {
            $conn->instagram_id = $assets['instagram'][0]['id'];
            $conn->instagram_username = $assets['instagram'][0]['username'] ?? $conn->instagram_username;
        }
        $conn->save();
        return $conn->fresh();
    }

    public function fetchAssets(string $token): array
    {
        $get = function (string $path, array $q = []) use ($token) {
            $r = Http::withToken($token)->timeout(20)->get($this->graph() . '/' . $path, $q);
            return $r->successful() ? $r->json() : [];
        };
        $user = $get('me', ['fields' => 'id,name']);
        $pages = $get('me/accounts', ['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 50])['data'] ?? [];
        $adAccounts = $get('me/adaccounts', ['fields' => 'id,name,account_id,currency,account_status', 'limit' => 50])['data'] ?? [];
        $instagram = [];
        foreach ($pages as $p) {
            if (!empty($p['instagram_business_account'])) {
                $instagram[] = [
                    'id' => $p['instagram_business_account']['id'],
                    'username' => $p['instagram_business_account']['username'] ?? null,
                    'page_id' => $p['id'],
                ];
            }
        }
        return ['user' => $user, 'pages' => $pages, 'ad_accounts' => $adAccounts, 'instagram' => $instagram];
    }

    public function disconnect(Business $business): void
    {
        $conn = $business->metaConnection;
        if (!$conn) return;
        $conn->fill([
            'access_token' => null, 'page_access_token' => null, 'status' => 'not_connected',
            'meta_user_id' => null, 'meta_user_name' => null, 'scopes' => null,
            'available_pages' => null, 'available_ad_accounts' => null, 'available_instagram' => null,
            'token_expires_at' => null, 'last_sync_status' => 'disconnected',
        ]);
        // encrypted casts reject null assignment via fill in some versions; set directly
        $conn->access_token = null;
        $conn->page_access_token = null;
        $conn->save();
    }

    public function tokenWarning(?MetaConnection $conn): ?string
    {
        if (!$conn?->token_expires_at) return null;
        if ($conn->token_expires_at->isPast()) return 'Facebook login expire ho gaya hai. Dobara connect karo, warna ad band ho sakta hai.';
        if ($conn->token_expires_at->diffInDays(now()) <= 7) return 'Facebook login ' . $conn->token_expires_at->format('d M') . ' ko expire hoga. Time par dobara connect kar lena.';
        return null;
    }
}
