<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserLinkedinAccount;
use App\Models\UserLinkedinPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LinkedInService
{
    /**
     * Build a Quick Share URL (Mode 1 — works without API token).
     */
    public function buildQuickShareUrl(string $content, ?string $shareUrl = null): string
    {
        $fullText = trim($content);
        if (! empty($shareUrl)) {
            $fullText .= "\n\n{$shareUrl}";
        }

        return 'https://www.linkedin.com/feed/?shareActive=true&text='.rawurlencode($fullText);
    }

    /**
     * Resolve effective OAuth credentials (per-user custom app first, fallback to global YOIMO LinkedIn App).
     *
     * @return array{client_id: string, client_secret: string}
     */
    public function resolveOAuthCredentials(?UserLinkedinAccount $account = null): array
    {
        return [
            'client_id' => trim((string) ($account?->client_id ?: config('services.linkedin.client_id', ''))),
            'client_secret' => trim((string) ($account?->client_secret ?: config('services.linkedin.client_secret', ''))),
        ];
    }

    /**
     * Build OAuth 2.0 Authorization URL so each user can log in with their own LinkedIn account.
     */
    public function buildOAuthUrl(?UserLinkedinAccount $account, string $redirectUri, string $state): string
    {
        $creds = $this->resolveOAuthCredentials($account);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $creds['client_id'],
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => 'openid profile w_member_social',
        ]);

        return 'https://www.linkedin.com/oauth/v2/authorization?'.$query;
    }

    /**
     * Exchange OAuth authorization code for an access token & fetch member URN.
     *
     * @return array{ok: bool, message: string}
     */
    public function completeOAuth(UserLinkedinAccount $account, string $code, string $redirectUri): array
    {
        $creds = $this->resolveOAuthCredentials($account);

        try {
            $tokenRes = Http::asForm()->timeout(20)->post('https://www.linkedin.com/oauth/v2/accessToken', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
            ]);

            if (! $tokenRes->successful() || empty($tokenRes->json('access_token'))) {
                return ['ok' => false, 'message' => 'Gagal menukar kode OAuth LinkedIn: '.$tokenRes->body()];
            }

            $accessToken = (string) $tokenRes->json('access_token');
            $profile = $this->fetchMemberProfile($accessToken);

            $account->update([
                'access_token' => $accessToken,
                'linkedin_name' => $profile['name'] ?? $account->linkedin_name,
                'author_urn' => $profile['urn'] ?? $account->author_urn,
                'is_connected' => true,
                'connected_at' => now(),
            ]);

            return ['ok' => true, 'message' => 'Akun LinkedIn berhasil terhubung!'];
        } catch (\Throwable $e) {
            Log::error('LinkedIn OAuth error: '.$e->getMessage());

            return ['ok' => false, 'message' => 'Error OAuth LinkedIn: '.$e->getMessage()];
        }
    }

    /**
     * Fetch authenticated LinkedIn member profile via OpenID userinfo endpoint.
     *
     * @return array{name: ?string, urn: ?string}
     */
    public function fetchMemberProfile(string $accessToken): array
    {
        try {
            $res = Http::withToken($accessToken)->timeout(15)->get('https://api.linkedin.com/v2/userinfo');
            if ($res->successful()) {
                $sub = $res->json('sub');

                return [
                    'name' => $res->json('name'),
                    'urn' => $sub ? (str_starts_with($sub, 'urn:li:') ? $sub : 'urn:li:person:'.$sub) : null,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('LinkedIn userinfo lookup failed: '.$e->getMessage());
        }

        return ['name' => null, 'urn' => null];
    }

    /**
     * Publish directly to LinkedIn UGC Posts API (Mode 2 — Connected Account).
     */
    public function publishDirect(
        User $user,
        string $content,
        ?string $shareUrl = null,
        ?string $visibility = null,
        ?int $projectId = null,
    ): UserLinkedinPost {
        $account = $user->linkedinAccount;
        $vis = $visibility ?: ($account?->default_visibility ?: 'PUBLIC');

        $post = UserLinkedinPost::create([
            'user_id' => $user->id,
            'project_id' => $projectId,
            'mode' => 'direct_api',
            'content' => $content,
            'share_url' => $shareUrl,
            'visibility' => $vis,
            'status' => 'draft',
        ]);

        return $this->publishExistingPost($post);
    }

    /**
     * Publish an existing UserLinkedinPost record via LinkedIn UGC API.
     */
    public function publishExistingPost(UserLinkedinPost $post): UserLinkedinPost
    {
        $user = $post->user;
        $account = $user?->linkedinAccount;
        $vis = $post->visibility ?: ($account?->default_visibility ?: 'PUBLIC');

        if (! $account || ! $account->isReadyForDirectPost()) {
            $post->update([
                'status' => 'failed',
                'error_message' => 'Akun LinkedIn belum terhubung (Login OAuth atau isi Access Token & Author URN di Hub Konfigurasi).',
            ]);

            return $post;
        }

        $authorUrn = str_starts_with($account->author_urn, 'urn:li:')
            ? $account->author_urn
            : 'urn:li:person:'.$account->author_urn;

        $shareUrl = $post->share_url;
        $uploadedAssetUrn = null;

        // If user uploaded an image file, upload it to LinkedIn Assets API first
        if (! empty($post->media_path) && $this->isImagePath($post->media_path) && Storage::disk('public')->exists($post->media_path)) {
            $uploadedAssetUrn = $this->uploadImageAsset(
                accessToken: $account->access_token,
                authorUrn: $authorUrn,
                storagePath: $post->media_path,
            );
        }

        if ($uploadedAssetUrn) {
            $commentary = $post->content;
            if (! empty($shareUrl) && ! str_contains($commentary, $shareUrl)) {
                $commentary .= "\n\n".$shareUrl;
            }
            $shareContent = [
                'shareCommentary' => ['text' => $commentary],
                'shareMediaCategory' => 'IMAGE',
                'media' => [[
                    'status' => 'READY',
                    'media' => $uploadedAssetUrn,
                ]],
            ];
        } else {
            $shareContent = [
                'shareCommentary' => ['text' => $post->content],
                'shareMediaCategory' => ! empty($shareUrl) ? 'ARTICLE' : 'NONE',
            ];

            if (! empty($shareUrl)) {
                $shareContent['media'] = [[
                    'status' => 'READY',
                    'originalUrl' => $shareUrl,
                ]];
            }
        }

        $body = [
            'author' => $authorUrn,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => $shareContent,
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => $vis,
            ],
        ];

        try {
            $response = Http::withToken($account->access_token)
                ->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])
                ->timeout(20)
                ->post('https://api.linkedin.com/v2/ugcPosts', $body);

            if ($response->successful()) {
                $post->update([
                    'status' => 'published',
                    'external_post_id' => $response->header('x-restli-id') ?: ($response->json('id') ?? 'published'),
                    'error_message' => null,
                    'published_at' => now(),
                ]);

                return $post;
            }

            $rawError = $response->body();
            $friendlyError = str_contains($rawError, 'DUPLICATE_POST')
                ? 'Postingan dengan teks yang sama persis sudah terbit di LinkedIn. Ubah sedikit teksnya jika ingin memposting ulang.'
                : $rawError;

            $post->update([
                'status' => 'failed',
                'error_message' => $friendlyError,
            ]);
        } catch (\Throwable $e) {
            Log::error('LinkedIn direct post error: '.$e->getMessage());
            $post->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $post;
    }

    protected function isImagePath(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    protected function uploadImageAsset(string $accessToken, string $authorUrn, string $storagePath): ?string
    {
        try {
            // 1. Register image upload with LinkedIn
            $registerRes = Http::withToken($accessToken)
                ->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])
                ->timeout(20)
                ->post('https://api.linkedin.com/v2/assets?action=registerUpload', [
                    'registerUploadRequest' => [
                        'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
                        'owner' => $authorUrn,
                        'serviceRelationships' => [[
                            'relationshipType' => 'OWNER',
                            'identifier' => 'urn:li:userGeneratedContent',
                        ]],
                    ],
                ]);

            if (! $registerRes->successful()) {
                Log::error('LinkedIn registerUpload failed: '.$registerRes->body());

                return null;
            }

            $assetUrn = $registerRes->json('value.asset');
            $uploadUrl = $registerRes->json('value.uploadMechanism.com\.linkedin\.digitalmedia\.uploading\.MediaUploadHttpRequest.uploadUrl')
                ?? ($registerRes->json('value.uploadMechanism')['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? null);

            if (! $assetUrn || ! $uploadUrl) {
                Log::error('LinkedIn registerUpload missing asset or uploadUrl: '.$registerRes->body());

                return null;
            }

            // 2. Upload binary image bytes to LinkedIn uploadUrl
            $binary = Storage::disk('public')->get($storagePath);
            $mime = Storage::disk('public')->mimeType($storagePath) ?: 'image/jpeg';

            $uploadRes = Http::withToken($accessToken)
                ->withBody($binary, $mime)
                ->timeout(30)
                ->put($uploadUrl);

            if (! $uploadRes->successful()) {
                Log::error('LinkedIn binary image PUT failed: '.$uploadRes->status().' '.$uploadRes->body());

                return null;
            }

            return (string) $assetUrn;
        } catch (\Throwable $e) {
            Log::error('LinkedIn image upload exception: '.$e->getMessage());

            return null;
        }
    }
}
