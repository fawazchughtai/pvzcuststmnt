<?php

// namespace App\Http\Controllers;

// use Illuminate\Http\Request;

// class CustomerController extends Controller
// {
//     //
// }


namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StatementSendService;
use App\Jobs\SendStatementJob;


class CustomerController extends Controller
{
    private function encodeIdcust(string $idcust): string
    {
        // base64url without padding
        return rtrim(strtr(base64_encode($idcust), '+/', '-_'), '=');
    }

    private function decodeIdcust(string $token): string
    {
        $b64 = strtr($token, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad) $b64 .= str_repeat('=', 4 - $pad);

        $decoded = base64_decode($b64, true);
        if ($decoded === false) {
            abort(400, 'Invalid customer token');
        }
        return $decoded;
    }

    public function index(Request $request)
    {
        return view('index', [
            'user' => $request->session()->get('addon_user'),
        ]);
    }

    // DataTables JSON source
    // public function customersJson()
    // {
    //     $rows = DB::connection('cha_sqlsrv')
    //         ->table('vw_statement')
    //         ->select(['idcust', 'namecust', 'email'])
    //         ->orderBy('idcust')
    //         ->get();

    //     return response()->json(['data' => $rows]);
    // }
    // public function customersJson()
    // {
    //     $rows = DB::connection('cha_sqlsrv')
    //         ->table('vw_statement')
    //         ->select(['idcust', 'namecust', 'email','overridden'])
    //         ->orderBy('idcust')
    //         ->get()
    //         ->map(function ($r) {
    //             $r->idcust_token = $this->encodeIdcust((string)$r->idcust);
    //             return $r;
    //         });

    //     return response()->json(['data' => $rows]);
    // }

    // public function customersJson()
    // {
    //     try {
    //         $rows = DB::connection('cha_sqlsrv')
    //             ->table('vw_statement')
    //             ->select(['idcust', 'namecust', 'email', 'overridden'])
    //             ->orderBy('idcust')
    //             ->get()
    //             ->map(function ($r) {
    //                 // Ensure properties exist even if null
    //                 $r->idcust = (string) ($r->idcust ?? '');
    //                 $r->namecust = (string) ($r->namecust ?? '');
    //                 $r->email = (string) ($r->email ?? '');
    //                 $r->overridden = (string) ($r->overridden ?? 'No');

    //                 // Token for safe URLs (handles /, leading spaces, etc.)
    //                 $r->idcust_token = $this->encodeIdcust($r->idcust);
    //                 return $r;
    //             });

    //         return response()->json(['data' => $rows]);
    //     } catch (\Throwable $e) {
    //         // if you want strict auth checking here:
    //         if (!session()->has('addon_user')) {
    //             return response()->json(['data' => [], 'error' => 'Unauthenticated'], 401);
    //         }
    //         // ALWAYS return JSON so DataTables doesn't say "Invalid JSON response"
    //         return response()->json([
    //             'data' => [],
    //             'error' => 'Failed to load customers: ' . $e->getMessage(),
    //         ], 500);
    //     }
    // }
    public function customersJson(Request $request)
    {
        try {
            // DataTables params
            $draw   = (int) $request->query('draw', 1);
            $start  = (int) $request->query('start', 0);
            $length = (int) $request->query('length', 25);
            if ($length <= 0) $length = 25;
            if ($length > 200) $length = 200; // safety cap

            $search = (string) data_get($request->query('search'), 'value', '');
            $search = trim($search);

            // Total count (no filters)
            $total = DB::connection('cha_sqlsrv')
                ->table('vw_statement')
                ->count();

            // Base query
            $q = DB::connection('cha_sqlsrv')
                ->table('vw_statement')
                ->select(['idcust', 'namecust', 'email', 'overridden']);

            // Filtering (search)
            if ($search !== '') {
                $q->where(function ($qq) use ($search) {
                    $qq->where('idcust', 'like', "%{$search}%")
                    ->orWhere('namecust', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                });
            }

            // Filtered count
            $filtered = (clone $q)->count();

            // Ordering (map DataTables column index -> DB column)
            $orderColIndex = (int) data_get($request->query('order'), '0.column', 0);
            $orderDir      = strtolower((string) data_get($request->query('order'), '0.dir', 'asc'));
            if (!in_array($orderDir, ['asc', 'desc'], true)) $orderDir = 'asc';

            $orderMap = [
                0 => 'idcust',
                1 => 'namecust',
                2 => 'email',
                3 => 'overridden',
            ];
            $orderCol = $orderMap[$orderColIndex] ?? 'idcust';

            $q->orderBy($orderCol, $orderDir);

            // Paging
            $rows = $q->offset($start)->limit($length)->get();

            // Add token field expected by frontend
            $rows = $rows->map(function ($r) {
                $r->idcust = (string) ($r->idcust ?? '');
                $r->namecust = (string) ($r->namecust ?? '');
                $r->email = (string) ($r->email ?? '');
                $r->overridden = (string) ($r->overridden ?? 'No');
                $r->idcust_token = $this->encodeIdcust($r->idcust);
                return $r;
            });

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $total,
                'recordsFiltered' => $filtered,
                'data' => $rows,
            ]);
        } catch (\Throwable $e) {
            // ALWAYS return DataTables-shaped JSON
            return response()->json([
                'draw' => (int) $request->query('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Failed to load customers: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Placeholders for later phases
    public function batchsend()
    {
        return view('placeholder', ['title' => 'Batch Send', 'message' => 'Coming in next phase.']);
    }

    public function viewlog()
    {
        //return view('placeholder', ['title' => 'View Log', 'message' => 'Coming in next phase.']);
        return view('viewlog');
    }

    // public function setup(Request $request, string $idcust)
    // {
    //     $row = DB::connection('cha_sqlsrv')
    //         ->table('vw_statement')
    //         ->where('idcust', $idcust) // exact match, no trim
    //         ->first();

    //     if (!$row) {
    //         abort(404, 'Customer not found');
    //     }

    //     return view('setup', [
    //         'row' => $row,
    //         'user' => $request->session()->get('addon_user'),
    //     ]);
    // }
    public function setup(Request $request, string $token)
    {
        $idcust = $this->decodeIdcust($token);

        $row = DB::connection('cha_sqlsrv')
            ->table('vw_statement')
            ->where('idcust', $idcust)
            ->first();

        if (!$row) abort(404, 'Customer not found');

        return view('setup', [
            'row' => $row,
            'token' => $token,
            'user' => $request->session()->get('addon_user'),
        ]);
    }


    // public function setupSave(Request $request, string $idcust)
    // {
    //     $request->validate([
    //         'email_setup' => ['nullable', 'email', 'max:150'],
    //         'excluded' => ['nullable'],
    //     ]);

    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     // Email can be empty, but if provided must be valid
    //     $request->validate([
    //         'email_setup' => ['nullable', 'string', 'max:150'],
    //         'excluded' => ['nullable'],
    //     ]);

    //     $emailSetup = trim((string) $request->input('email_setup', ''));
    //     if ($emailSetup !== '' && !filter_var($emailSetup, FILTER_VALIDATE_EMAIL)) {
    //         return back()->withErrors(['email_setup' => 'Invalid email format'])->withInput();
    //     }

    //     $excluded = $request->has('excluded') ? 1 : 0;

    //     // UPSERT by PK idcust
    //     $exists = DB::connection('cha_sqlsrv')
    //         ->table('tblstatement_setup')
    //         ->where('idcust', $idcust)
    //         ->exists();

    //     if ($exists) {
    //         DB::connection('cha_sqlsrv')
    //             ->table('tblstatement_setup')
    //             ->where('idcust', $idcust)
    //             ->update([
    //                 'email' => ($emailSetup === '' ? null : $emailSetup),
    //                 'excluded' => $excluded,
    //                 'dateprocess' => now(),
    //                 'usercode' => $usercode,
    //             ]);
    //     } else {
    //         DB::connection('cha_sqlsrv')
    //             ->table('tblstatement_setup')
    //             ->insert([
    //                 'idcust' => $idcust,
    //                 'email' => ($emailSetup === '' ? null : $emailSetup),
    //                 'excluded' => $excluded,
    //                 'dateprocess' => now(),
    //                 'usercode' => $usercode,
    //             ]);
    //     }

    //     // Reload setup page (vw_statement already reflects the change)
    //     //return redirect()->route('setup', ['idcust' => $idcust])->with('ok', 'Saved successfully');
    //     return redirect()->route('index')->with('ok', 'Saved successfully');
    // }
    public function setupSave(Request $request, string $token)
    {
        $idcust = $this->decodeIdcust($token);
        $user = $request->session()->get('addon_user');
        $usercode = (string) ($user['login'] ?? 'UNKNOWN');

        $request->validate([
            // 'email_setup' => ['nullable', 'email', 'max:150'],
            'email_setup' => ['nullable', 'string'], // we validate list manually
            'excluded' => ['nullable'],
        ]);

        $emailSetup = trim((string) $request->input('email_setup', ''));
        // Validate email list: allow empty; support comma/semicolon/newlines
        if ($emailSetup !== '') {
            $normalized = str_replace(["\r\n", "\n", "\r", ";"], [",", ",", ",", ","], $emailSetup);
            $parts = array_filter(array_map('trim', explode(',', $normalized)));

            foreach ($parts as $em) {
                if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
                    return back()
                        ->withErrors(['email_setup' => "Invalid email in list: {$em}"])
                        ->withInput();
                }
            }

            // Optional: store normalized format (comma+space) to keep DB clean
            $emailSetup = implode(', ', $parts);
        }
        
        $excluded = $request->has('excluded') ? 1 : 0;

        $exists = DB::connection('cha_sqlsrv')
            ->table('tblstatement_setup')
            ->where('idcust', $idcust)
            ->exists();

        if ($exists) {
            DB::connection('cha_sqlsrv')
                ->table('tblstatement_setup')
                ->where('idcust', $idcust)
                ->update([
                    'email' => ($emailSetup === '' ? null : $emailSetup),
                    'excluded' => $excluded,
                    'dateprocess' => now(),
                    'usercode' => $usercode,
                ]);
        } else {
            DB::connection('cha_sqlsrv')
                ->table('tblstatement_setup')
                ->insert([
                    'idcust' => $idcust,
                    'email' => ($emailSetup === '' ? null : $emailSetup),
                    'excluded' => $excluded,
                    'dateprocess' => now(),
                    'usercode' => $usercode,
                ]);
        }

        //return redirect()->route('setup', ['token' => $token])->with('ok', 'Saved successfully');
        return redirect()->route('index')->with('ok', 'Saved successfully');
    }


    // public function openPdf(string $idcust, StatementSendService $svc)
    // {
    //     // Generate from scratch (overwrite if exists)
    //     $fullPath = $svc->generateOnly($idcust);

    //     return response()->file($fullPath, [
    //         'Content-Type' => 'application/pdf',
    //     ]);
    // }
    public function openPdf(string $token, StatementSendService $svc)
    {
        $idcust = $this->decodeIdcust($token);

        $fullPath = $svc->generateOnly($idcust);

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
        ]);
    }


    // public function sendFromIndex(Request $request, string $idcust)
    // {
    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     // Create batch row total=1 so progress counters remain consistent
    //     $batchId = DB::connection('mysql')->table('statement_batches')->insertGetId([
    //         'usercode' => $usercode,
    //         'mode' => 'single',
    //         'total' => 1,
    //         'processed' => 0,
    //         'completed' => 0,
    //         'errors' => 0,
    //         'status' => 'queued',
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //     ]);

    //     SendStatementJob::dispatch($idcust, $usercode, $batchId);

    //     return response()->json([
    //         'ok' => true,
    //         'message' => 'Queued. Please check View Log for details.',
    //     ]);
    // }

    // public function sendFromIndex(Request $request)
    // {
    //     $request->validate([
    //         'idcust' => ['required', 'string'],
    //     ]);

    //     $idcust = (string) $request->input('idcust');

    //     $user = $request->session()->get('addon_user');
    //     $usercode = (string) ($user['login'] ?? 'UNKNOWN');

    //     $batchId = DB::connection('mysql')->table('statement_batches')->insertGetId([
    //         'usercode' => $usercode,
    //         'mode' => 'single',
    //         'total' => 1,
    //         'processed' => 0,
    //         'completed' => 0,
    //         'errors' => 0,
    //         'status' => 'queued',
    //         'created_at' => now(),
    //         'updated_at' => now(),
    //     ]);

    //     SendStatementJob::dispatch($idcust, $usercode, $batchId);

    //     return response()->json([
    //         'ok' => true,
    //         'message' => 'Queued. Please check View Log for details.',
    //     ]);
    // }

    public function sendFromIndex(Request $request)
    {
        $request->validate([
            'idcust' => ['required', 'string'],
            'skip_zero_balance' => ['nullable'],
        ]);

        $idcust = (string) $request->input('idcust');
        $skipZeroBalance = (int) $request->input('skip_zero_balance', 0) === 1;

        if ($skipZeroBalance) {
            $hasDetail = DB::connection('cha_sqlsrv')
                ->table('vw_statement_detail')
                ->where('idcust', $idcust)
                ->exists();

            if (!$hasDetail) {
                return response()->json([
                    'ok' => false,
                    'message' => 'PDF detail is empty, No process queued',
                ]);
            }
        }

        $user = $request->session()->get('addon_user');
        $usercode = (string) ($user['login'] ?? 'UNKNOWN');

        $batchId = DB::connection('mysql')->table('statement_batches')->insertGetId([
            'usercode' => $usercode,
            'mode' => 'single',
            'total' => 1,
            'processed' => 0,
            'completed' => 0,
            'errors' => 0,
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        SendStatementJob::dispatch($idcust, $usercode, $batchId);

        return response()->json([
            'ok' => true,
            'message' => 'Queued. Please check View Log for details.',
        ]);
    }


    public function logsJson(Request $request)
    {
        $status = strtoupper(trim((string) $request->query('status', 'ALL')));
        $idcust = (string) $request->query('idcust', '');
        $usercode = (string) $request->query('usercode', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $q = DB::connection('cha_sqlsrv')
            ->table('tblstatement_log')
            ->select([
                'id',
                'idcust',
                'email',
                'status',
                'status_error',
                'debits',
                'credits',
                'balance',
                'dateprocess',
                'usercode',
                'storedfile',
            ]);

        // Filters
        if ($status !== 'ALL' && ($status === 'C' || $status === 'E')) {
            $q->where('status', $status);
        }

        if ($idcust !== '') {
            $q->where('idcust', 'like', '%' . $idcust . '%');
        }

        if ($usercode !== '') {
            $q->where('usercode', 'like', '%' . $usercode . '%');
        }

        // Date range (dateprocess is smalldatetime)
        if ($dateFrom !== '') {
            $q->whereDate('dateprocess', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $q->whereDate('dateprocess', '<=', $dateTo);
        }

        // Limit for safety (can increase later)
        $rows = $q->orderByDesc('dateprocess')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        return response()->json([
            'data' => $rows,
        ]);
    }
}

