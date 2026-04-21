<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StatementSendService;
use App\Jobs\SendStatementJob;


class BatchSendController extends Controller
{
    public function show()
    {
        $salespersons = DB::connection('cha_sqlsrv')
            ->table('vw_chm_salespersons')
            ->select(['CODESLSP', 'NAMEEMPL'])
            ->orderBy('NAMEEMPL')
            ->get();

        $regions = DB::connection('cha_sqlsrv')
            ->table('tblsalespersonmanager')
            ->select('Region')
            ->whereNotNull('Region')
            ->where('Region', '<>', '')
            ->distinct()
            ->orderBy('Region')
            ->get();

        $groups = DB::connection('sage_sqlsrv')
            ->table('ARGRO')
            ->select(['IDGRP', 'TEXTDESC'])
            ->orderBy('TEXTDESC')
            ->get();
            
        return view('batchsend', [
            'salespersons' => $salespersons,
            'regions' => $regions,
            'groups' => $groups,
        ]);
    }

    public function progress(int $batchId)
    {
        $batch = DB::connection('mysql')
            ->table('statement_batches')
            ->where('id', $batchId)
            ->first();

        if (!$batch) {
            return response()->json(['error' => 'Batch not found'], 404);
        }

        return response()->json([
            'batchId' => (int) $batch->id,
            'status' => (string) $batch->status,
            'total' => (int) $batch->total,
            'processed' => (int) $batch->processed,
            'completed' => (int) $batch->completed,
            'errors' => (int) $batch->errors,
        ]);
    }


    // public function progress(Request $request)
    // {
    //     $batchId = (int) $request->session()->get('last_batch_id', 0);
    //     if ($batchId <= 0) {
    //         return response()->json(['error' => 'No batch in session'], 404);
    //     }

    //     $batch = DB::connection('mysql')->table('statement_batches')->where('id', $batchId)->first();
    //     if (!$batch) {
    //         return response()->json(['error' => 'Batch not found'], 404);
    //     }

    //     return response()->json([
    //         'batchId' => $batch->id,
    //         'status' => $batch->status,
    //         'total' => (int) $batch->total,
    //         'processed' => (int) $batch->processed,
    //         'completed' => (int) $batch->completed,
    //         'errors' => (int) $batch->errors,
    //     ]);
    // }

    // public function execute(Request $request, StatementSendService $svc)
    // {
    //     $mode = (string) $request->input('mode', 'all'); // salesperson|region|all
    //     $salesperson = (string) $request->input('salesperson', '');
    //     $region = (string) $request->input('region', '');


    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     // Build base query
    //     $q = DB::connection('cha_sqlsrv')->table('vw_statement')->select(['idcust']);

    //     if ($mode === 'salesperson') {
    //         $q->where('codeslsp1', $salesperson);
    //     } elseif ($mode === 'region') {
    //         $q->where('codeterr', $region);
    //     } else {
    //         // all => no filter
    //     }

    //     $customers = $q->orderBy('idcust')->get();

    //     $results = [
    //         'total' => $customers->count(),
    //         'completed' => 0,
    //         'errors' => 0,
    //         'items' => [],
    //     ];

    //     foreach ($customers as $c) {
    //         $idcust = (string) $c->idcust; // exact
    //         $res = $svc->sendOne($idcust, $usercode);

    //         if ($res['status'] === 'C') $results['completed']++;
    //         else $results['errors']++;

    //         $results['items'][] = [
    //             'idcust' => $idcust,
    //             'status' => $res['status'],
    //             'message' => $res['message'],
    //         ];
    //     }

    //     return view('batchsend_result', ['results' => $results]);
    // }

    // public function execute(Request $request, StatementSendService $svc)
    // {
    //     // Allow long-running batch request (Windows/PHP)
    //     @set_time_limit(0);
    //     @ini_set('max_execution_time', '0');

    //     // (optional) more memory for PDF generation
    //     @ini_set('memory_limit', '512M');


    //     $mode = (string) $request->input('mode', 'all'); // salesperson|region|customers|all
    //     $salesperson = (string) $request->input('salesperson', '');
    //     $region = (string) $request->input('region', '');

    //     // multi-select values
    //     $selectedCustomers = $request->input('customers', []);
    //     if (!is_array($selectedCustomers)) {
    //         $selectedCustomers = [];
    //     }

    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     // Build customer idcust collection
    //     if ($mode === 'customers') {
    //         // exact idcust list (untrimmed)
    //         $customers = DB::connection('cha_sqlsrv')
    //             ->table('vw_statement')
    //             ->select(['idcust'])
    //             ->whereIn('idcust', $selectedCustomers)
    //             ->orderBy('idcust')
    //             ->get();
    //     } else {
    //         $q = DB::connection('cha_sqlsrv')
    //             ->table('vw_statement')
    //             ->select(['idcust']);

    //         if ($mode === 'salesperson') {
    //             $q->where('codeslsp1', $salesperson);
    //         } elseif ($mode === 'region') {
    //             $q->where('codeterr', $region);
    //         } else {
    //             // all => no filter
    //         }

    //         $customers = $q->orderBy('idcust')->get();
    //     }

    //     $results = [
    //         'total' => $customers->count(),
    //         'completed' => 0,
    //         'errors' => 0,
    //         'items' => [],
    //     ];

    //     foreach ($customers as $c) {
    //         $idcust = (string) $c->idcust; // exact
    //         $res = $svc->sendOne($idcust, $usercode);

    //         if ($res['status'] === 'C') $results['completed']++;
    //         else $results['errors']++;

    //         $results['items'][] = [
    //             'idcust' => $idcust,
    //             'status' => $res['status'],
    //             'message' => $res['message'],
    //         ];
    //     }

    //     return view('batchsend_result', ['results' => $results]);
    // }

    // public function execute(Request $request)
    // {
    //     $mode = (string) $request->input('mode', 'all'); // salesperson|region|customers|all
    //     $salesperson = (string) $request->input('salesperson', '');
    //     $region = (string) $request->input('region', '');

    //     $selectedCustomers = $request->input('customers', []);
    //     if (!is_array($selectedCustomers)) {
    //         $selectedCustomers = [];
    //     }

    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     // Build customer idcust collection (same as before)
    //     if ($mode === 'customers') {
    //         $customers = DB::connection('cha_sqlsrv')
    //             ->table('vw_statement')
    //             ->select(['idcust'])
    //             ->whereIn('idcust', $selectedCustomers)
    //             ->orderBy('idcust')
    //             ->get();
    //     } else {
    //         $q = DB::connection('cha_sqlsrv')
    //             ->table('vw_statement')
    //             ->select(['idcust']);

    //         if ($mode === 'salesperson') {
    //             $q->where('codeslsp1', $salesperson);
    //         } elseif ($mode === 'region') {
    //             $q->where('codeterr', $region);
    //         } else {
    //             // all => no filter
    //         }

    //         $customers = $q->orderBy('idcust')->get();
    //     }

    //     $total = $customers->count();

    //     // Dispatch one job per customer
    //     foreach ($customers as $c) {
    //         $idcust = (string) $c->idcust; // exact/untrimmed

    //         // Optional: throttle a bit (avoid hammering SMTP)
    //         // ->delay(now()->addSeconds(1)) can be used; but simplest is direct dispatch
    //         SendStatementJob::dispatch($idcust, $usercode);
    //     }

    //     // Return immediately (no timeout)
    //     return view('batchsend_queued', [
    //         'total' => $total,
    //         'mode' => $mode,
    //     ]);
    // }


    public function execute(Request $request)
    {
        $mode = (string) $request->input('mode', 'all'); // salesperson|region|customers|all
        $salesperson = (string) $request->input('salesperson', '');
        $region = (string) $request->input('region', '');
        $groupId = (string) $request->input('group_id', '');

        $selectedCustomers = $request->input('customers', []);
        if (!is_array($selectedCustomers)) $selectedCustomers = [];

        $user = $request->session()->get('addon_user');
        $usercode = (string) ($user['login'] ?? 'UNKNOWN');

        $skipZeroBalance = (int) $request->input('skip_zero_balance', 0) === 1;

        $debugOnly = (int) $request->input('debug_only', 0) === 1;

        // Build customer list (same rules as before)
        // if ($mode === 'customers') {
        //     $customers = DB::connection('cha_sqlsrv')
        //         ->table('vw_statement')
        //         ->select(['idcust'])
        //         ->whereIn('idcust', $selectedCustomers)
        //         ->orderBy('idcust')
        //         ->get();
        // } else {
        //     $q = DB::connection('cha_sqlsrv')->table('vw_statement')->select(['idcust']);

        //     if ($mode === 'salesperson') $q->where('codeslsp1', $salesperson);
        //     elseif ($mode === 'region') $q->where('codeterr', $region);

        //     $customers = $q->orderBy('idcust')->get();
        // }
        // Build customer list (same rules as before + group)
        if ($mode === 'customers') {

            $customers = DB::connection('cha_sqlsrv')
                ->table('vw_statement')
                ->select(['idcust'])
                ->whereIn('idcust', $selectedCustomers)
                ->orderBy('idcust')
                ->get();

        } elseif ($mode === 'group') {
            if ($mode === 'group' && $groupId === '') {
                return back()->withErrors(['group_id' => 'Please select a Customer Group.']);
            }
            // 1) Pull customer IDs from Sage ARCUS for this group
            // Use RTRIM so IDs match vw_statement’s idcust format
            $sageIds = DB::connection('sage_sqlsrv')
                ->table('ARCUS')
                ->selectRaw("RTRIM(IDCUST) as idcust")
                ->where('IDGRP', $groupId)
                ->where('SWACTV', 1) // match your vw_statement active filter behavior
                ->orderByRaw("RTRIM(IDCUST)")
                ->pluck('idcust')
                ->toArray();

            // 2) Now use vw_statement to apply excluded/email rules consistently
            // Chunk whereIn to avoid SQL Server parameter limits
            $all = collect();
            foreach (array_chunk($sageIds, 900) as $chunk) {
                $rows = DB::connection('cha_sqlsrv')
                    ->table('vw_statement')
                    ->select(['idcust'])
                    ->whereIn('idcust', $chunk)
                    ->orderBy('idcust')
                    ->get();
                $all = $all->merge($rows);
            }

            // de-dup
            $customers = $all->unique('idcust')->values();

        } else {

            $q = DB::connection('cha_sqlsrv')->table('vw_statement')->select(['idcust']);

            if ($mode === 'salesperson') $q->where('codeslsp1', $salesperson);
            elseif ($mode === 'region') $q->where('codeterr', $region);

            $customers = $q->orderBy('idcust')->get();
        }

        // NEW: only filter when checkbox is checked
        if ($skipZeroBalance) {
            $customers = $this->filterCustomersWithDetail($customers);
        }

        $total = $customers->count();

        if ($debugOnly) {
            $ids = $customers->pluck('idcust')->values();

            return response()->json([
                'debug_only' => true,
                'mode' => $mode,
                'skip_zero_balance' => $skipZeroBalance,
                'total' => (int) $total,
                'first_50' => $ids->take(50),
                'all_ids_up_to_2000' => $ids->take(2000),
            ]);
        }

        // Create batch record in MySQL
        $batchId = DB::connection('mysql')->table('statement_batches')->insertGetId([
            'usercode' => $usercode,
            'mode' => $mode,
            'total' => $total,
            'processed' => 0,
            'completed' => 0,
            'errors' => 0,
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // store batchId in session (no querystrings)
        $request->session()->put('last_batch_id', $batchId);

        // Dispatch jobs
        $delay = 0; // optional throttle
        foreach ($customers as $c) {
            $idcust = (string) $c->idcust;

            SendStatementJob::dispatch($idcust, $usercode, $batchId)
                ->delay(now()->addSeconds($delay));

            $delay += 1; // 1 job/sec (SMTP friendly). Change to 0 if not needed.
        }

        // Show inline progress screen
        return view('batchsend_progress', [
            'batchId' => $batchId,
            'total' => $total,
        ]);
    }


    private function filterCustomersWithDetail($customers)
    {
        $ids = collect($customers)
            ->pluck('idcust')
            ->map(fn ($v) => (string) $v)
            ->values()
            ->all();

        if (empty($ids)) {
            return collect();
        }

        $validIds = collect();

        foreach (array_chunk($ids, 900) as $chunk) {
            $rows = DB::connection('cha_sqlsrv')
                ->table('vw_statement_detail')
                ->select('idcust')
                ->whereIn('idcust', $chunk)
                ->distinct()
                ->get();

            $validIds = $validIds->merge($rows->pluck('idcust'));
        }

        $validLookup = $validIds
            ->map(fn ($v) => (string) $v)
            ->unique()
            ->flip();

        return collect($customers)
            ->filter(function ($c) use ($validLookup) {
                return $validLookup->has((string) $c->idcust);
            })
            ->values();
    }



}
