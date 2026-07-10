<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Google\Auth\Credentials\ServiceAccountCredentials;

class PushNotificationService
{
    protected $fcmUrl = 'https://fcm.googleapis.com/v1/projects/{project_id}/messages:send';
    protected $legacyFcmUrl = 'https://fcm.googleapis.com/fcm/send';
    protected $serverKey;
    protected $projectId;
    protected $serviceAccountPath;
    protected $isEnabled;
    protected $useLegacyApi = true; // Switch to false when using Service Account

    public function __construct()
    {
        $settings = Setting::first();
        $this->serverKey = $settings?->fcm_server_key;
        $this->projectId = $settings?->fcm_project_id;
        $this->serviceAccountPath = storage_path('app/firebase/service-account.json');
        $this->isEnabled = $settings?->push_notification_enabled ?? false;
        
        // Use Service Account if file exists and no server key
        if (file_exists($this->serviceAccountPath) && !$this->serverKey) {
            $this->useLegacyApi = false;
        }
    }

    /**
     * Send push notification to a user or control.
     *
     * @param mixed $notifiable User or Control model instance
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param string|null $icon Icon URL
     * @param string|null $image Image URL
     * @param string|null $clickAction URL to open on click
     * @return array Results ['success' => count, 'failed' => count, 'errors' => []]
     */
    public function send(
        $notifiable,
        string $title,
        string $body,
        array $data = [],
        ?string $icon = null,
        ?string $image = null,
        ?string $clickAction = null
    ): array {
        if (!$this->isEnabled) {
            Log::info('Push notifications are disabled');
            return ['success' => 0, 'failed' => 0, 'errors' => ['Push notifications are disabled']];
        }

        if ($this->useLegacyApi && !$this->serverKey) {
            Log::error('FCM server key not configured');
            return ['success' => 0, 'failed' => 0, 'errors' => ['FCM server key not configured']];
        }

        if (!$this->useLegacyApi && !file_exists($this->serviceAccountPath)) {
            Log::error('Service account JSON file not found');
            return ['success' => 0, 'failed' => 0, 'errors' => ['Service account file not found']];
        }

        // Get all active device tokens for this user/control
        $tokens = $notifiable->deviceTokens()->active()->pluck('token')->toArray();

        if (empty($tokens)) {
            Log::info('No device tokens found for notifiable', [
                'type' => get_class($notifiable),
                'id' => $notifiable->id,
            ]);
            return ['success' => 0, 'failed' => 0, 'errors' => ['No device tokens found']];
        }

        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        // Send to all tokens (FCM supports up to 1000 tokens per request)
        $chunks = array_chunk($tokens, 1000);

        foreach ($chunks as $tokenChunk) {
            $result = $this->sendToTokens(
                $tokenChunk,
                $title,
                $body,
                $data,
                $icon,
                $image,
                $clickAction
            );

            $results['success'] += $result['success'];
            $results['failed'] += $result['failed'];
            $results['errors'] = array_merge($results['errors'], $result['errors']);
        }

        return $results;
    }

    /**
     * Send push notification to specific tokens.
     *
     * @param array $tokens FCM tokens
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param string|null $icon Icon URL
     * @param string|null $image Image URL
     * @param string|null $clickAction URL to open on click
     * @return array Results
     */
    public function sendToTokens(
        array $tokens,
        string $title,
        string $body,
        array $data = [],
        ?string $icon = null,
        ?string $image = null,
        ?string $clickAction = null
    ): array {
        if ($this->useLegacyApi) {
            return $this->sendToTokensLegacy($tokens, $title, $body, $data, $icon, $image, $clickAction);
        } else {
            return $this->sendToTokensV1($tokens, $title, $body, $data, $icon, $image, $clickAction);
        }
    }

    /**
     * Send using legacy FCM API (with server key)
     */
    protected function sendToTokensLegacy(
        array $tokens,
        string $title,
        string $body,
        array $data = [],
        ?string $icon = null,
        ?string $image = null,
        ?string $clickAction = null
    ): array {
        $notification = [
            'title' => $title,
            'body' => $body,
        ];

        if ($icon) {
            $notification['icon'] = $icon;
        }

        if ($image) {
            $notification['image'] = $image;
        }

        if ($clickAction) {
            $notification['click_action'] = $clickAction;
        }

        $payload = [
            'registration_ids' => $tokens,
            'notification' => $notification,
            'data' => array_merge($data, [
                'title' => $title,
                'body' => $body,
                'timestamp' => now()->timestamp,
            ]),
            'priority' => 'high',
            'time_to_live' => 86400, // 24 hours
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type' => 'application/json',
            ])->post($this->legacyFcmUrl, $payload);

            if ($response->successful()) {
                $result = $response->json();
                
                // Handle invalid tokens
                if (isset($result['results'])) {
                    foreach ($result['results'] as $index => $tokenResult) {
                        if (isset($tokenResult['error'])) {
                            $token = $tokens[$index];
                            $this->handleFailedToken($token, $tokenResult['error']);
                        }
                    }
                }

                return [
                    'success' => $result['success'] ?? 0,
                    'failed' => $result['failure'] ?? 0,
                    'errors' => [],
                ];
            } else {
                Log::error('FCM request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'success' => 0,
                    'failed' => count($tokens),
                    'errors' => ['FCM request failed: ' . $response->status()],
                ];
            }
        } catch (\Exception $e) {
            Log::error('Push notification exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => 0,
                'failed' => count($tokens),
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Send using FCM API V1 (with service account)
     */
    protected function sendToTokensV1(
        array $tokens,
        string $title,
        string $body,
        array $data = [],
        ?string $icon = null,
        ?string $image = null,
        ?string $clickAction = null
    ): array {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        try {
            $accessToken = $this->getAccessToken();

            if (!$accessToken) {
                return [
                    'success' => 0,
                    'failed' => count($tokens),
                    'errors' => ['Failed to get access token'],
                ];
            }

            $url = str_replace('{project_id}', $this->projectId, $this->fcmUrl);

            // FCM V1 requires sending to one token at a time
            foreach ($tokens as $token) {
                $notification = [
                    'title' => $title,
                    'body' => $body,
                ];

                if ($icon) {
                    $notification['image'] = $icon;
                }

                $message = [
                    'message' => [
                        'token' => $token,
                        'notification' => $notification,
                        'data' => $this->stringifyDataValues(array_merge($data, [
                            'title' => $title,
                            'body' => $body,
                            'click_action' => $clickAction ?? '/',
                            'timestamp' => (string) now()->timestamp,
                        ])),
                        'webpush' => [
                            'fcm_options' => [
                                'link' => $clickAction ?? url('/'),
                            ],
                        ],
                    ],
                ];

                if ($image) {
                    $message['message']['notification']['image'] = $image;
                }

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ])->post($url, $message);

                if ($response->successful()) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                    $error = $response->json()['error']['message'] ?? 'Unknown error';
                    $results['errors'][] = $error;

                    // Handle specific errors
                    if (str_contains($error, 'NOT_FOUND') || str_contains($error, 'INVALID_ARGUMENT')) {
                        $this->handleFailedToken($token, 'NotRegistered');
                    }

                    Log::warning('FCM V1 send failed for token', [
                        'token' => substr($token, 0, 20) . '...',
                        'error' => $error,
                    ]);
                }
            }

            return $results;

        } catch (\Exception $e) {
            Log::error('FCM V1 exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => 0,
                'failed' => count($tokens),
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Get OAuth2 access token from service account
     */
    protected function getAccessToken(): ?string
    {
        try {
            $serviceAccount = json_decode(file_get_contents($this->serviceAccountPath), true);

            if (!$serviceAccount) {
                Log::error('Failed to parse service account JSON');
                return null;
            }

            // Create JWT
            $now = time();
            $payload = [
                'iss' => $serviceAccount['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            $header = [
                'alg' => 'RS256',
                'typ' => 'JWT',
            ];

            $segments = [
                $this->base64UrlEncode(json_encode($header)),
                $this->base64UrlEncode(json_encode($payload)),
            ];

            $signingInput = implode('.', $segments);

            $signature = '';
            openssl_sign(
                $signingInput,
                $signature,
                $serviceAccount['private_key'],
                OPENSSL_ALGO_SHA256
            );

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            // Exchange JWT for access token
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                return $response->json()['access_token'];
            }

            Log::error('Failed to get access token', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Access token exception', [
                'message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Base64 URL encode
     */
    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Send push notification to multiple users/controls.
     *
     * @param array $notifiables Array of User or Control models
     * @param string $title Notification title
     * @param string $body Notification body
     * @param array $data Additional data payload
     * @param string|null $icon Icon URL
     * @param string|null $image Image URL
     * @param string|null $clickAction URL to open on click
     * @return array Combined results
     */
    public function sendToMultiple(
        array $notifiables,
        string $title,
        string $body,
        array $data = [],
        ?string $icon = null,
        ?string $image = null,
        ?string $clickAction = null
    ): array {
        $combinedResults = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($notifiables as $notifiable) {
            $result = $this->send($notifiable, $title, $body, $data, $icon, $image, $clickAction);
            $combinedResults['success'] += $result['success'];
            $combinedResults['failed'] += $result['failed'];
            $combinedResults['errors'] = array_merge($combinedResults['errors'], $result['errors']);
        }

        return $combinedResults;
    }

    /**
     * Send test notification.
     *
     * @param string $token Device token
     * @return array Result
     */
    public function sendTest(string $token): array
    {
        return $this->sendToTokens(
            [$token],
            'Test Notification',
            'This is a test push notification from ' . config('app.name'),
            ['test' => 'true', 'type' => 'test'],
            asset('assets/images/logo-icon.png'),
            null,
            url('/')
        );
    }

    /**
     * Handle failed token (deactivate or delete).
     *
     * @param string $token FCM token
     * @param string $error Error message
     * @return void
     */
    protected function handleFailedToken(string $token, string $error): void
    {
        $deviceToken = DeviceToken::where('token', $token)->first();

        if (!$deviceToken) {
            return;
        }

        // These errors mean the token is permanently invalid
        $permanentErrors = [
            'NotRegistered',
            'InvalidRegistration',
            'MismatchSenderId',
        ];

        if (in_array($error, $permanentErrors)) {
            Log::info('Deleting invalid token', ['token' => $token, 'error' => $error]);
            $deviceToken->delete();
        } else {
            Log::warning('Deactivating token due to error', ['token' => $token, 'error' => $error]);
            $deviceToken->deactivate();
        }
    }

    /**
     * Register or update device token.
     *
     * @param mixed $notifiable User or Control model
     * @param string $token FCM token
     * @param array $deviceInfo Device information
     * @return DeviceToken
     */
    public function registerToken($notifiable, string $token, array $deviceInfo = []): DeviceToken
    {
        return DeviceToken::updateOrCreate(
            [
                'tokenable_type' => get_class($notifiable),
                'tokenable_id' => $notifiable->id,
                'token' => $token,
            ],
            [
                'device_type' => $deviceInfo['device_type'] ?? 'web',
                'browser' => $deviceInfo['browser'] ?? null,
                'os' => $deviceInfo['os'] ?? null,
                'device_name' => $deviceInfo['device_name'] ?? null,
                'ip_address' => request()->ip(),
                'last_used_at' => now(),
                'is_active' => true,
            ]
        );
    }

    /**
     * Unregister device token.
     *
     * @param string $token FCM token
     * @return bool
     */
    public function unregisterToken(string $token): bool
    {
        return DeviceToken::where('token', $token)->delete() > 0;
    }

    /**
     * Check if push notifications are enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        if (!$this->isEnabled) {
            return false;
        }
        
        // Check if using legacy API with server key OR modern API with service account
        return ($this->useLegacyApi && !empty($this->serverKey)) || 
               (!$this->useLegacyApi && file_exists($this->serviceAccountPath));
    }

    /**
     * Get FCM configuration for frontend.
     *
     * @return array|null
     */
    public function getConfig(): ?array
    {
        if (!$this->isEnabled) {
            return null;
        }

        $settings = Setting::first();

        if (!$settings) {
            return null;
        }

        return [
            'apiKey' => $settings->fcm_api_key,
            'authDomain' => $settings->fcm_project_id . '.firebaseapp.com',
            'projectId' => $settings->fcm_project_id,
            'storageBucket' => $settings->fcm_project_id . '.appspot.com',
            'messagingSenderId' => $settings->fcm_sender_id,
            'appId' => $settings->fcm_app_id,
            'measurementId' => $settings->fcm_measurement_id,
        ];
    }

    /**
     * Convert all data values to strings (Firebase requirement).
     *
     * @param array $data
     * @return array
     */
    protected function stringifyDataValues(array $data): array
    {
        $stringified = [];
        
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $stringified[$key] = $value ? 'true' : 'false';
            } elseif (is_array($value)) {
                $stringified[$key] = json_encode($value);
            } elseif (is_null($value)) {
                $stringified[$key] = '';
            } else {
                $stringified[$key] = (string) $value;
            }
        }
        
        return $stringified;
    }
}
