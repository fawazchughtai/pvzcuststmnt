<?php

use Illuminate\Support\Facades\Route;
//use Illuminate\Support\Facades\DB;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\BatchSendController;
use App\Http\Controllers\Api\CustomerSearchController;


//Mine
// Entry point: go to index (middleware will enforce auth)
Route::get('/', function () {
    return redirect()->route('index');
});

// Dev-only login page (temporary)
// Route::get('/', function () {
//     return redirect()->route('auth.dev-login');
// });
Route::get('/auth/dev-login', [AuthController::class, 'devLogin'])->name('auth.dev-login');

// Final auth endpoint (dev form uses it now; Scriptcase will use it later)
Route::post('/auth/validate', [AuthController::class, 'validateLogin'])->name('auth.validate');

Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

// Protected routes
Route::middleware(['addon.auth'])->group(function () {

    // // Setup (screen + save)
    // Route::get('/setup/{idcust}', [CustomerController::class, 'setup'])->name('setup');
    // Route::post('/setup/{idcust}', [CustomerController::class, 'setupSave'])->name('setup.save');

    // // Index actions
    // Route::get('/index/open/{idcust}', [CustomerController::class, 'openPdf'])->name('index.open');
    // Route::post('/index/send/{idcust}', [CustomerController::class, 'sendFromIndex'])->name('index.send');

    // Setup uses token now
    Route::get('/setup/{token}', [CustomerController::class, 'setup'])->name('setup');
    Route::post('/setup/{token}', [CustomerController::class, 'setupSave'])->name('setup.save');

    // Open uses token now
    Route::get('/index/open/{token}', [CustomerController::class, 'openPdf'])->name('index.open');
    // Send: no param in URL (POST body contains idcust)
    Route::post('/index/send', [CustomerController::class, 'sendFromIndex'])->name('index.send');


    // Logs API (if not already)
    Route::get('/api/logs', [CustomerController::class, 'logsJson'])->name('api.logs');


    Route::get('/viewlog', [CustomerController::class, 'viewlog'])->name('viewlog');
    Route::get('/api/logs', [CustomerController::class, 'logsJson'])->name('api.logs');

    Route::post('/batchsend/progress/{batchId}', [BatchSendController::class, 'progress'])
    ->name('batchsend.progress');
    Route::match(['GET','POST'], '/batchsend/progress/{batchId}', [BatchSendController::class, 'progress'])
    ->name('batchsend.progress');


    Route::get('/index', [CustomerController::class, 'index'])->name('index');
    Route::get('/api/customers/search', [CustomerSearchController::class, 'search'])
    ->name('api.customers.search');
    // DataTables feed
    Route::get('/api/customers', [CustomerController::class, 'customersJson'])->name('api.customers');

    Route::get('/batchsend', [BatchSendController::class, 'show'])->name('batchsend');
    Route::post('/batchsend/execute', [BatchSendController::class, 'execute'])->name('batchsend.execute');

    //Route::get('/viewlog', [CustomerController::class, 'viewlog'])->name('viewlog');

    // Setup uses path param (no querystring)
    Route::get('/setup/{idcust}', [CustomerController::class, 'setup'])->name('setup');

    
});


// Route::get('/_dbtest2', function () {
//     $u = DB::connection('cha_sqlsrv')
//         ->table('sec_users')
//         ->select('login')
//         ->limit(1)
//         ->first();

//     $c = DB::connection('cha_sqlsrv')
//         ->table('vw_statement')
//         ->select('idcust')
//         ->limit(1)
//         ->first();

//     return response()->json([
//         'sec_users_sample' => $u,
//         'vw_statement_sample' => $c,
//     ]);
// });

// Route::get('/_dbtest', function () {
//     return response()->json([
//         'default_connection' => config('database.default'),
//         'cha_driver' => config('database.connections.cha_sqlsrv.driver'),
//         'cha_host' => config('database.connections.cha_sqlsrv.host'),
//         'cha_db' => config('database.connections.cha_sqlsrv.database'),
//         'pdo_drivers' => \PDO::getAvailableDrivers(),
//     ]);
// });





// Route::get('/', function () {
//     return view('welcome');
// });

// Route::get('/_phpinfo', function () {
//     ob_start();
//     phpinfo();
//     return response(ob_get_clean())->header('Content-Type', 'text/html');
// });

