<?php

namespace App\Services;

use App\Models\City;
use App\Models\State;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;

class LocalCricketLocationService
{
    public const SESSION_KEY = 'local_cricket_location';
    public const COOKIE_KEY = 'cricwire_lc_loc';
    public const COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    /**
     * Resolve effective location using priority:
     * 1. Manually selected location (session or 30-day cookie)
     * 2. Logged-in user profile district & state
     * 3. Server-side IP detected city/district & state (cached, short timeout, graceful failure)
     * 4. All India fallback
     *
     * @return array{state: ?string, district: ?string, state_id: ?int, district_id: ?int, source: string, label: string}
     */
    public function resolve(Request $request, ?User $user = null): array
    {
        // 1. Manual selection (session first, then 30-day cookie)
        $manual = session(self::SESSION_KEY);
        if (!is_array($manual) && $request->cookie(self::COOKIE_KEY)) {
            $decoded = json_decode((string) $request->cookie(self::COOKIE_KEY), true);
            if (is_array($decoded)) {
                $manual = $decoded;
                session([self::SESSION_KEY => $manual]);
            }
        }

        if (is_array($manual) && (!empty($manual['state']) || !empty($manual['district']))) {
            return $this->formatResult(
                $manual['state'] ?? null,
                $manual['district'] ?? null,
                isset($manual['state_id']) ? (int) $manual['state_id'] : null,
                isset($manual['district_id']) ? (int) $manual['district_id'] : null,
                'manual'
            );
        }

        // 2. Logged-in profile district/state
        if ($user && (!empty($user->city) || !empty($user->state))) {
            return $this->formatResult(
                $user->state ?: null,
                $user->city ?: null,
                $user->state_id ? (int) $user->state_id : null,
                $user->city_id ? (int) $user->city_id : null,
                'profile'
            );
        }

        // 3. IP-based city/district detection (non-blocking, cached)
        $ipLoc = $this->detectFromIp($request->ip());
        if ($ipLoc && (!empty($ipLoc['state']) || !empty($ipLoc['district']))) {
            return $this->formatResult(
                $ipLoc['state'] ?? null,
                $ipLoc['district'] ?? null,
                $ipLoc['state_id'] ?? null,
                $ipLoc['district_id'] ?? null,
                'ip'
            );
        }

        // 4. All India fallback
        return [
            'state' => null,
            'district' => null,
            'state_id' => null,
            'district_id' => null,
            'source' => 'all_india',
            'label' => 'All India',
        ];
    }

    public function saveManualLocation(?int $stateId, ?int $districtId): array
    {
        $state = $stateId ? State::find($stateId) : null;
        $city = $districtId ? City::find($districtId) : null;

        $payload = [
            'state' => $state?->name,
            'district' => $city?->name,
            'state_id' => $state?->id,
            'district_id' => $city?->id,
        ];

        session([self::SESSION_KEY => $payload]);
        Cookie::queue(self::COOKIE_KEY, json_encode($payload), self::COOKIE_MINUTES);

        return $this->formatResult(
            $payload['state'],
            $payload['district'],
            $payload['state_id'],
            $payload['district_id'],
            'manual'
        );
    }

    public function clearManualLocation(): void
    {
        session()->forget(self::SESSION_KEY);
        Cookie::queue(Cookie::forget(self::COOKIE_KEY));
    }

    /**
     * Server-side IP geolocation (city/district level only, 1.5s timeout, cached 24h).
     */
    public function detectFromIp(?string $ip): ?array
    {
        if (!$ip || in_array($ip, ['127.0.0.1', '::1'], true) || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        $cacheKey = "lc_ip_geo_{$ip}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return empty($cached['_miss']) ? $cached : null;
        }

        $result = $this->lookupIpGeo($ip);

        // Cache failed lookups too (shorter TTL) so one bad lookup never
        // re-fires a blocking HTTP call on every page request.
        Cache::put($cacheKey, $result ?? ['_miss' => true], $result === null ? 3600 : 86400);

        return $result;
    }

    protected function lookupIpGeo(string $ip): ?array
    {
        try {
            $response = Http::timeout(1.0)
                ->connectTimeout(0.5)
                ->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,countryCode,regionName,city',
                ]);

                if (!$response->ok()) {
                    return null;
                }

                $data = $response->json();
                if (!is_array($data) || ($data['status'] ?? '') !== 'success' || ($data['countryCode'] ?? '') !== 'IN') {
                    return null;
                }

                $regionName = trim((string) ($data['regionName'] ?? ''));
                $cityName = trim((string) ($data['city'] ?? ''));

                $state = $regionName !== ''
                    ? State::whereRaw('LOWER(name) = ?', [mb_strtolower($regionName)])->first()
                    : null;

                $city = null;
                if ($cityName !== '') {
                    $cityQuery = City::whereRaw('LOWER(name) = ?', [mb_strtolower($cityName)]);
                    if ($state) {
                        $cityQuery->where('state_id', $state->id);
                    }
                    $city = $cityQuery->first();
                }

                return [
                    'state' => $state?->name ?: ($regionName ?: null),
                    'district' => $city?->name ?: ($cityName ?: null),
                    'state_id' => $state?->id,
                    'district_id' => $city?->id,
                ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function formatResult(?string $state, ?string $district, ?int $stateId, ?int $districtId, string $source): array
    {
        $parts = array_filter([$district, $state]);
        $label = !empty($parts) ? implode(', ', $parts) : 'All India';

        return [
            'state' => $state,
            'district' => $district,
            'state_id' => $stateId,
            'district_id' => $districtId,
            'source' => $source,
            'label' => $label,
        ];
    }
}
