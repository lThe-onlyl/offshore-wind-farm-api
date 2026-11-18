<?php

namespace App\Http\Controllers;

use App\Services\TurbineService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class TurbineController extends Controller
{
    protected $turbineService;

    public function __construct(TurbineService $turbineService)
    {
        $this->turbineService = $turbineService;
    }

    public function index()
    {
        $external = $this->turbineService->fetchExternalTurbines();

        if ($external['error'] || !$external['data']) {
            return response()->json([]);
        }

        $result = [];
        foreach ($external['data'] as $t) {
            $result[] = [
                'id' => $t['id'],
                'name' => $t['name'],
                'location' => $t['location'],
                'status' => $t['status'] ?? 'unknown',
            ];
        }
        return response()->json($result);
    }

    public function status($id)
    {
        $status = $this->turbineService->getTurbineStatus($id);
        if (!$status) {
            abort(404, 'Turbine not found');
        }

        return response()->json($status);
    }

    public function actions($id)
    {
        $action = DB::table('actions')->where('turbine_id', $id)->orderBy('created_at', 'asc')->get();

        return response()->json($action);
    }

    public function control(Request $request, $id)
    {
        $validated = $request->validate([
            'pitch' => 'required|integer|between:-90,90',
            'yaw' => 'required|integer|between:0,360',
        ]);

        DB::table('actions')->insert([
            'turbine_id' => $id,
            'type' => 'control',
            'username' => $request->user()->username,
            'pitch' => $validated['pitch'],
            'yaw' => $validated['yaw'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'success']);
    }

    public function changeState(Request $request, $id, $action)
    {
        $currentData = $this->turbineService->getTurbineStatus($id);
        if (!$currentData)
            abort(404, 'Turbine not found');

        $currentStatus = $currentData['status']['value'];

        $allowedTransition = [
            'started' => ['shutdown'],
            'shutdown' => ['start', 'maintenance'],
            'maintenance' => ['shutdown'],
        ];

        if (!in_array($action, $allowedTransition[$currentStatus] ?? [])) {
            abort(409, "Cannot transition from {$currentStatus} to {$action}");
        }

        $newStatus = $action === 'start' ? 'started' : $action;

        try {
            Http::withToken(env('MOCK_API_TOKEN', 'SECRET_TOKEN_123'))->post(env('MOCK_API_URL', 'http://localhost:4000') . "/turbines/{$id}/status", ['status' => $newStatus]);
        } catch (\Exception $e) {

        }

        DB::table('actions')->insert([
            'turbine_id' => $id,
            'type' => $action,
            'username' => $request->user()->username,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'success']);
    }

    public function logs(Request $request, $id)
    {
        try {
            $response = Http::withToken(env('MOCK_API_TOKEN', 'SECRET_TOKEN_123'))->timeout(3)->get(env('MOCK_API_URL', 'http://localhost:4000') . "/turbines/{$id}/logs");

            if ($response->successful()) {
                $this->parseAndStoreLogs($id, $response->body());
            }


        } catch (\Exception $e) {

        }

        $query = DB::table('logs')->where('turbine_id', $id);

        if ($request->has('levels')) {
            $levels = explode(',', $request->query('levels'));
            $query->whereIn('level', $levels);
        }
        if ($request->has('message')) {
            $query->where('message', 'LIKE', '%' . $request->query('message') . '%');
        }

        $logs = $query->orderBy('timestamp', 'asc')->limit(1000)->get();

        return response()->json([
            'turbineId' => (int) $id,
            'entries' => $logs,
        ]);
    }

    private function parseAndStoreLogs($id, $text)
    {
        $parsedLogs = [];
        $currentLog = null;

        foreach (explode("\n", $text) as $line) {
            $line = rtrim($line, "\r");
            [$date, $level, $message] = array_pad(explode(' ', $line, 3), 3, null);

            $isNewEntry = $message !== null
                && Carbon::hasFormat($date, 'Y-m-d\TH:i:s\Z')
                && str_starts_with($level, '[')
                && str_ends_with($level, ']');

            if ($isNewEntry) {
                if ($currentLog)
                    $parsedLogs[] = $currentLog;

                $currentLog = [
                    'turbine_id' => $id,
                    'timestamp' => Carbon::parse($date)->format('Y-m-d H:i:s'),
                    'level' => strtolower(trim($level, '[]')),
                    'message' => $message,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            } elseif ($currentLog && trim($line) !== '') {
                $currentLog['message'] .= "\n" . $line;
            }
        }

        if ($currentLog)
            $parsedLogs[] = $currentLog;

        if (!empty($parsedLogs)) {
            DB::table('logs')->insertOrIgnore($parsedLogs);
        }
    }
}
