<?php

namespace App\Jobs;

use App\Services\StatementSendService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendStatementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $idcust;
    public string $usercode;
    public int $batchId;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(string $idcust, string $usercode, int $batchId)
    {
        $this->idcust = $idcust;
        $this->usercode = $usercode;
        $this->batchId = $batchId;
    }

    public function handle(StatementSendService $svc): void
    {
        // Mark running (best-effort)
        $this->safeBatchUpdate(['status' => 'running']);

        // Send work (PDF + email + MSSQL log)
        $res = $svc->sendOne($this->idcust, $this->usercode);
        $status = (string)($res['status'] ?? 'E');

        // Always increment processed (best-effort)
        $this->safeBatchIncrement('processed', 1);

        if ($status === 'C') {
            $this->safeBatchIncrement('completed', 1);
        } else {
            $this->safeBatchIncrement('errors', 1);
        }

        // Mark done if finished (best-effort)
        $batch = null;
        try {
            $batch = DB::connection('mysql')->table('statement_batches')->where('id', $this->batchId)->first();
        } catch (Throwable $e) {
            // ignore
        }

        if ($batch && (int)$batch->processed >= (int)$batch->total) {
            $this->safeBatchUpdate(['status' => 'done']);
        }
    }

    private function safeBatchIncrement(string $field, int $by): void
    {
        try {
            DB::connection('mysql')
                ->table('statement_batches')
                ->where('id', $this->batchId)
                ->increment($field, $by, ['updated_at' => now()]);
        } catch (Throwable $e) {
            // Don't fail the job just because progress tracking failed
        }
    }

    private function safeBatchUpdate(array $data): void
    {
        try {
            $data['updated_at'] = now();
            DB::connection('mysql')
                ->table('statement_batches')
                ->where('id', $this->batchId)
                ->update($data);
        } catch (Throwable $e) {
            // ignore
        }
    }
}

