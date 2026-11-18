<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TurbineService
{
    public function fetchExternalTurbines()
    {
        try {
            $url = env('MOCK_API_URL', 'http://localhost:4000') . '/turbines';
            $token = env('MOCK_API_TOKEN', 'SECRET_TOKEN_123');

            $response = Http::withToken($token)->timeout(3)->get($url);

            if ($response->successful()) {
                return [
                    'data' => $response->json('data'),
                    'timestamp' => $response->json('timestamp'),
                    'error' => false,
                ];
            }
        } catch (\Exception $e) {
        }

        return ['data' => null, 'timestamp' => null, 'error' => true];
    }

    public function getTurbineStatus($id)
    {
        $external = $this->fetchExternalTurbines();
        $turbineData = null;
        $isLive = false;

        if (!$external['error'] && is_array($external['data'])) {
            foreach ($external['data'] as $t) {
                if (isset($t['id']) && $t['id'] == $id) {
                    $turbineData = $t;
                    $isLive = true;
                    break;
                }
            }
        }

        if ($isLive && $turbineData) {
            $now = now();

            $rpm = $turbineData['rpm'] ?? 0;
            $activeAlert = DB::table('alerts')
                ->where('turbine_id', $id)
                ->where('type', 'HighRPM')
                ->where('status', 'firing')
                ->first();


            if ($rpm > 60) {
                if (!$activeAlert) {
                    DB::table('alerts')->insert([
                        'turbine_id' => $id,
                        'type' => 'HighRPM',
                        'status' => 'firing',
                        'acknowledged' => 'unacknowledged',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            } else {
                if ($activeAlert) {
                    DB::table('alerts')->where('id', $activeAlert->id)->update([
                        'status' => 'resolved',
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach ($turbineData as $key => $value) {
                if (!in_array($key, ['id', 'name', 'location'])) {
                    DB::table('turbine_caches')->updateOrInsert(
                        ['turbine_id' => $id, 'field_name' => $key],
                        ['value' => $value, 'updated_at' => $now],
                    );
                }
            }

            return $this->formatStatusResponse($id, $turbineData, $now, 'live');
        }

        $cachedFields = DB::table('turbine_caches')->where('turbine_id', $id)->get();

        if ($cachedFields->isEmpty()) {
            return null;
        }

        $cachedData = [];
        $lastUpdated = null;
        foreach ($cachedFields as $field) {
            $cachedData[$field->field_name] = $field->value;
            $lastUpdated = $field->updated_at;
        }

        return $this->formatStatusResponse($id, $cachedData, $lastUpdated, 'cached');
    }

    private function formatStatusResponse($id, $data, $lastUpdated, $freshness)
    {
        $fields = ['rpm', 'powerMw', 'yaw', 'pitch', 'temperature', 'status'];
        $result = [
            'id' => (int) $id,
            'name' => 'Turbine ' . $id,
            'freshness' => $freshness,
            'lastUpdated' => $lastUpdated ? Carbon::parse($lastUpdated)->toIso8601String() : now()->toIso8601String(),
        ];

        foreach ($fields as $field) {
            $val = $data[$field] ?? null;

            if ($val !== null) {
                if (in_array($field, ['rpm', 'yaw', 'pitch'])) {
                    $val = (int) $val;
                } elseif (in_array($field, ['powerMw', 'temperature'])) {
                    $val = (float) $val;
                }
            }

            $fieldFreshness = ($val === null) ? 'missing' : $freshness;

            $result[$field] = [
                'value' => $val,
                'freshness' => $fieldFreshness,
                'lastUpdated' => $result['lastUpdated']
            ];
        }

        return $result;
    }
}
