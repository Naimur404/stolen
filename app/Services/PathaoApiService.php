<?php

namespace App\Services;

use App\Models\Outlet;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class PathaoApiService
{
    protected $baseUrl;
    protected $clientId;
    protected $clientSecret;
    protected $username;
    protected $password;
    protected $storeId;

    /**
     * Built with the default account from config/services.php. Pass $overrides
     * (any of the config keys) to talk to Pathao with other credentials.
     */
    public function __construct(array $overrides = [])
    {
        $config = array_merge(config('services.pathao', []), array_filter($overrides, 'filled'));

        $this->baseUrl = rtrim($config['base_url'] ?? '', '/');
        $this->clientId = $config['client_id'] ?? null;
        $this->clientSecret = $config['client_secret'] ?? null;
        $this->username = $config['username'] ?? null;
        $this->password = $config['password'] ?? null;
        $this->storeId = $config['store_id'] ?? null;
    }

    /**
     * Service for an outlet: its own store and, if it has them, its own
     * merchant credentials. Falls back to the default account for anything
     * the outlet leaves empty, or for every value when it does not use its own
     * Pathao settings at all.
     */
    public function forOutlet(?Outlet $outlet): self
    {
        if (!$outlet || !$outlet->use_own_pathao) {
            return $this;
        }

        $overrides = ['store_id' => $outlet->pathao_store_id];

        if ($outlet->hasOwnPathaoCredentials()) {
            $overrides += [
                'client_id' => $outlet->pathao_client_id,
                'client_secret' => $outlet->pathao_client_secret,
                'username' => $outlet->pathao_username,
                'password' => $outlet->pathao_password,
            ];
        }

        return new static($overrides);
    }

    public function getStoreId()
    {
        return (int) $this->storeId;
    }

    // Method to get the access token
    public function getAccessToken()
    {
        // One cached token per credential set, so outlets with their own
        // account never reuse the default account's token (or each other's).
        $cacheKey = 'pathao_access_token_' . md5(implode('|', [
            $this->baseUrl, $this->clientId, $this->clientSecret, $this->username, $this->password,
        ]));

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Request a new access token

        $response = Http::post("{$this->baseUrl}/aladdin/api/v1/issue-token", [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'username' => $this->username,
            'password' => $this->password,
            'grant_type' => 'password',
        ]);

        if ($response->successful()) {
            $accessToken = $response->json('access_token');
            $expiresIn = $response->json('expires_in');

            // Cache the token with an expiry time
            Cache::put($cacheKey, $accessToken, $expiresIn);

            return $accessToken;
        }

        throw new \Exception('Could not retrieve access token');
    }

    // Method to parse the address and get city/zone details
    public function parseAddress($address)
    {
        $response = Http::withToken($this->getAccessToken())
            ->post("{$this->baseUrl}/aladdin/api/v1/address-parser", [
                'address' => $address,
            ]);

        if ($response->successful()) {
            return $response->json()['data'];
        }

        throw new \Exception('Failed to parse address: ' . $response->body());
    }

    // Method to create an order
    public function createOrder($orderData)
    {
        $url = "{$this->baseUrl}/aladdin/api/v1/orders";
        $headers = [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $response = Http::withHeaders($headers)->post($url, $orderData);

        if ($response->successful()) {
            return $response->json();
        }

        throw new \Exception('Failed to create order: ' . $response->body());
    }
}
