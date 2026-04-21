<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerSearchController
{
    public function search(Request $request)
    {
        $q = (string) $request->query('q', '');
        $q = trim($q);

        // limit results per request
        $limit = 30;

        $query = DB::connection('cha_sqlsrv')
            ->table('vw_statement')
            ->select(['idcust', 'namecust'])
            ->whereNotNull('idcust')
            ->where('idcust', '<>', '');

        // Search by idcust or namecust
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($w) use ($like) {
                $w->where('idcust', 'like', $like)
                  ->orWhere('namecust', 'like', $like);
            });
        }

        $rows = $query->orderBy('namecust')
            ->limit($limit)
            ->get();

        // Select2 format
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id' => (string) $r->idcust,     // IMPORTANT: exact/untrimmed is preserved from DB
                'text' => (string) $r->namecust, // label
            ];
        }

        return response()->json([
            'results' => $results,
        ]);
    }
}
