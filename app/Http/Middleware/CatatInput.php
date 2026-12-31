<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Catat input planner & Pasuruan ke input_logs. MonitoringController sudah mencatat sendiri. */
class CatatInput
{
    private const CONTROLLER = ['PlannerController', 'SpvPlannerController', 'PasuruanController', 'SpvMonitoringController', 'LogistikController'];
    private const METHOD = '/^(store|update|autosaveRow|simpanInputAwal|updateGudang23|updateTransportLaut|updateMonitoring|updateQtyPgi|import|importPasuruan|importQtyPgi|importDailyAlert)$/';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            $aksi = $request->route()?->getActionName() ?? '';
            if ($request->isMethodSafe() || !auth()->check() || !str_contains($aksi, '@')) return $response;

            [$class, $method] = explode('@', $aksi);
            $class = class_basename($class);
            if (!in_array($class, self::CONTROLLER, true) || !preg_match(self::METHOD, $method)) return $response;

            $gagal = $response->getStatusCode() >= 400
                || ($request->hasSession() && $request->session()->hasAny(['errors', 'error', 'save_error']));
            if ($response instanceof JsonResponse) {
                $d = $response->getData(true);
                $gagal = $gagal || ($d['status'] ?? null) === 'error' || ($d['success'] ?? null) === false;
            }

            $pasuruan = $class === 'PasuruanController' || str_contains($method, 'Pasuruan');
            $id = $request->route('id');
            $sh = $request->input($pasuruan ? 'no_shipment_pasuruan' : 'no_shipment') ?: $request->input('no_shipment');
            if (!$sh && is_numeric($id) && $method !== 'simpanInputAwal') {
                $sh = DB::table($pasuruan ? 'logistik_pengiriman_pasuruan' : 'logistik_pengiriman')
                    ->where('id', $id)->value($pasuruan ? 'no_shipment_pasuruan' : 'no_shipment');
            }

            DB::table('input_logs')->insert([
                'module'        => str_starts_with($method, 'import') ? 'import' : ($pasuruan ? 'pasuruan' : 'planner'),
                'action'        => $method,
                'user_id'       => auth()->id(),
                'logistik_id'   => is_numeric($id) ? $id : null,
                'no_shipment'   => is_scalar($sh) ? $sh : null,
                'status'        => $gagal ? 'failed' : 'success',
                'rows_affected' => $gagal ? 0 : 1,
                'ip'            => $request->ip(),
                'created_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            logger()->error('CATAT INPUT GAGAL: ' . $e->getMessage()); // simpan data tidak boleh ikut gagal
        }

        return $response;
    }
}