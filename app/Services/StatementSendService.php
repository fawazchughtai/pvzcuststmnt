<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\File;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class StatementSendService
{
    // private function sanitizeEmailContent(string $text): string
    // {
    //     if ($text === '') {
    //         return $text;
    //     }

    //     // First try to repair common mojibake caused by UTF-8 being read as Windows-1252 / ISO-8859-1
    //     $text = $this->fixCommonMojibake($text);

    //     // Remove specific bad characters / sequences still left behind
    //     $replacements = [
    //         "â€“" => "–",   // en dash
    //         "â€”" => "—",   // em dash
    //         "â€˜" => "‘",
    //         "â€™" => "’",
    //         "â€œ" => "“",
    //         "â€�" => "”",
    //         "â€¦" => "…",
    //         "Â "  => " ",   // NBSP shown as mojibake -> normal space
    //         "Â"   => "",    // stray Â
    //     ];

    //     $text = strtr($text, $replacements);

    //     // Convert any remaining non-breaking spaces to normal spaces
    //     $text = str_replace("\xC2\xA0", ' ', $text);

    //     // Remove invisible control chars except tab/newline/carriage return
    //     $text = preg_replace('/[^\P{C}\t\r\n]/u', '', $text);

    //     // Optional: normalize repeated spaces
    //     $text = preg_replace("/[ \t]+/u", ' ', $text);

    //     return trim($text);
    // }

    private function sanitizeEmailContent(string $text): string
    {
        if ($text === '') {
            return $text;
        }

        // Fix known mojibake sequences only.
        // Order matters: fix longer/double-broken sequences first.
        $replacements = [
            // double-mojibake first
            'Ã¢â‚¬“' => '–',
            'Ã¢â‚¬”' => '—',
            'Ã¢â‚¬˜' => '‘',
            'Ã¢â‚¬™' => '’',
            'Ã¢â‚¬œ' => '“',
            'Ã¢â‚¬\x9d' => '”', // defensive, though uncommon in literal source
            'Ã‚ '     => ' ',
            'Ã‚ '     => ' ',   // NBSP shown badly
            'Ã‚'      => '',

            // single mojibake
            'â€“' => '–',
            'â€”' => '—',
            'â€˜' => '‘',
            'â€™' => '’',
            'â€œ' => '“',
            'â€�' => '”',
            'â€¦' => '…',
            'Â '  => ' ',
            'Â '  => ' ',
            'Â'   => '',
        ];

        $text = strtr($text, $replacements);

        // Also normalize actual non-breaking spaces to normal spaces
        $text = str_replace("\u{00A0}", ' ', $text);

        // Clean repeated spaces but preserve line breaks
        $text = preg_replace('/[ \t]+/u', ' ', $text);

        return trim($text);
    }

    private function fixCommonMojibake(string $text): string
    {
        // If the text already contains typical mojibake markers,
        // reinterpret it from Windows-1252 to UTF-8.
        if (preg_match('/[Ââ€]/u', $text)) {
            $converted = @mb_convert_encoding($text, 'UTF-8', 'Windows-1252');

            if (is_string($converted) && $converted !== '') {
                $text = $converted;
            }
        }

        return $text;
    }



    /**
     * Send statement for a single customer idcust (exact/untrimmed).
     * Returns array: ['status' => 'C'|'E', 'message' => string]
     */
    public function sendOne(string $idcust, string $usercode): array
    {
        $storedFile = 'ST_' . $this->safeFileComponent($idcust) . '.pdf';
        // 1) Load customer from vw_statement (exact match; do NOT trim)
        $cust = DB::connection('cha_sqlsrv')
            ->table('vw_statement')
            ->where('idcust', $idcust)
            ->first();

        if (!$cust) {
            $msg = "Customer not found in vw_statement";
            $this->writeLog($idcust, null, 'E', $msg, 0, 0, 0, $usercode, $storedFile);
            return ['status' => 'E', 'message' => $msg];
        }

        // $toEmail = (string) ($cust->email ?? '');
        // $toEmail = trim($toEmail); // email itself can be trimmed safely

        // // 2) Always log if email invalid/empty
        // if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        //     $msg = "NO VALID EMAIL";
        //     // totals for log from vw_statement_detail debit/credit/amount
        //     [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
        //     $this->writeLog($idcust, null, 'E', $msg, $debits, $credits, $balance, $usercode, $storedFile);
        //     return ['status' => 'E', 'message' => $msg];
        // }
        $rawTo = (string) ($cust->email ?? '');
        $toList = $this->parseEmails($rawTo); // already supports ; and ,

        if (count($toList) === 0) {
            $msg = "NO VALID EMAIL";
            [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
            $this->writeLog($idcust, null, 'E', $msg, $debits, $credits, $balance, $usercode);
            return ['status' => 'E', 'message' => $msg];
        }

        // 3) Fetch template 990
        $tpl = DB::connection('cha_sqlsrv')
            ->table('tblEmailSettings')
            ->where('Template', '990')
            ->first();

        if (!$tpl) {
            $msg = "Email template 990 not found";
            [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
            $this->writeLog($idcust, null, 'E', $msg, $debits, $credits, $balance, $usercode, $storedFile);
            return ['status' => 'E', 'message' => $msg];
        }

        // 4) Fetch company settings (SMTP + address block)
        $settings = DB::connection('cha_sqlsrv')
            ->table('tblsettings')
            ->where('id', 1)
            ->first();

        if (!$settings) {
            $msg = "tblsettings id=1 not found";
            [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
            $this->writeLog($idcust, null, 'E', $msg, $debits, $credits, $balance, $usercode, $storedFile);
            return ['status' => 'E', 'message' => $msg];
        }

        // 5) Build subject/body with placeholders
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $custname = (string) ($cust->namecust ?? '');

        $subject = (string) ($tpl->mailSubject ?? '');
        $bodyHtml = (string) ($tpl->mailBody ?? '');

        // $subject = $this->replacePlaceholders($subject, $custname, $idcust, $now, $usercode);
        // $bodyHtml = $this->replacePlaceholders($bodyHtml, $custname, $idcust, $now, $usercode
        // );

        // $subject = $this->replacePlaceholders($subject, $custname, $idcust, $now, $usercode);
        // $bodyHtml = $this->replacePlaceholders($bodyHtml, $custname, $idcust, $now, $usercode);

        // $subject = $this->sanitizeEmailContent($subject);
        // $bodyHtml = $this->sanitizeEmailContent($bodyHtml);

        $subject = $this->replacePlaceholders($subject, $custname, $idcust, $now, $usercode);
        $bodyHtml = $this->replacePlaceholders($bodyHtml, $custname, $idcust, $now, $usercode);

        $subject = $this->sanitizeEmailContent($subject);
        $bodyHtml = $this->sanitizeEmailContent($bodyHtml);

        // CC/BCC parsing ; and ,
        $cc = $this->parseEmails((string) ($tpl->mailCC ?? ''));
        $bcc = $this->parseEmails((string) ($tpl->mailBCC ?? ''));

        $bcc[] = env('STATEMENT_MONITOR_BCC', 'fred@aiminsight.com');

        // Remove duplicates just in case it already exists in DB
        $bcc = array_values(array_unique($bcc));

        // 6) Generate PDF from scratch and store
        $pdfPath = $this->generatePdf($idcust, $settings);

        // 7) Configure SMTP dynamically from tblsettings and send email
        try {
            $this->sendEmailViaSettings(
                $settings,
                //$toEmail,
                $toList,
                $cc,
                $bcc,
                $subject,
                $bodyHtml,
                $pdfPath,
                $idcust
            );

            // 8) Log success
            [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
            //$this->writeLog($idcust, $bodyHtml, 'C', 'SENT OK', $debits, $credits, $balance, $usercode);
            $this->writeLog($idcust, $subject, 'C', 'SENT OK', $debits, $credits, $balance, $usercode, $storedFile);

            return ['status' => 'C', 'message' => 'SENT OK'];
        } catch (\Throwable $e) {
            [$debits, $credits, $balance] = $this->getTotalsForLog($idcust);
            $msg = mb_substr($e->getMessage(), 0, 255);
            //$this->writeLog($idcust, $bodyHtml, 'E', $msg, $debits, $credits, $balance, $usercode);
            $this->writeLog($idcust, $subject, 'E', $msg, $debits, $credits, $balance, $usercode, $storedFile);
            return ['status' => 'E', 'message' => $msg];
        }
    }

    private function replacePlaceholders(string $text, string $custname, string $idcust, string $now, string $usrName): string
    {
        return str_replace(
            ['%custname%', '%customer_id%', '%date_now%', '%usr_name%'],
            [$custname, $idcust, $now, $usrName],
            $text
        );
    }

    private function parseEmails(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') return [];

        // support ; and ,
        $raw = str_replace(';', ',', $raw);
        $parts = array_map('trim', explode(',', $raw));

        $emails = [];
        foreach ($parts as $p) {
            if ($p !== '' && filter_var($p, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $p;
            }
        }
        return array_values(array_unique($emails));
    }

    private function getTotalsForLog(string $idcust): array
    {
        $totals = DB::connection('cha_sqlsrv')
            ->table('vw_statement_detail')
            ->where('idcust', $idcust)
            ->selectRaw('COALESCE(SUM(debit),0) as debits, COALESCE(SUM(credit),0) as credits, COALESCE(SUM(amount),0) as balance')
            ->first();

        return [
            (float) ($totals->debits ?? 0),
            (float) ($totals->credits ?? 0),
            (float) ($totals->balance ?? 0),
        ];
    }

    private function writeLog(?string $idcust, ?string $emailBody, string $status, string $statusError, float $debits, float $credits, float $balance, string $usercode, ?string $storedFile): void
    {
        DB::connection('cha_sqlsrv')
            ->table('tblstatement_log')
            ->insert([
                'idcust' => $idcust,
                'email' => $emailBody,
                'status' => $status,
                'status_error' => mb_substr($statusError, 0, 255),
                'debits' => $debits,
                'credits' => $credits,
                'balance' => $balance,
                'dateprocess' => now(),
                'usercode' => $usercode,
                'storedfile' => $storedFile,
            ]);
    }

    private function generatePdf(string $idcust, object $settings): string
    {
        $storeDir = rtrim((string) env('CUST_STAT_PDF_STOR', ''), "\\/");

        if ($storeDir === '') {
            throw new \RuntimeException('CUST_STAT_PDF_STOR is not set');
        }

        // ensure directory exists
        if (!File::exists($storeDir)) {
            File::makeDirectory($storeDir, 0775, true);
        }

        // filename MUST be exact idcust (untrimmed) as you require
        //$fileName = 'ST_' . $idcust . '.pdf';
        $fileName = 'ST_' . $this->safeFileComponent($idcust) . '.pdf';

        $fullPath = $storeDir . DIRECTORY_SEPARATOR . $fileName;

        //$logoPath = (string) env('CUST_STAT_PDF_LOGO', '');
        $logoPath = (string) env('CUST_STAT_PDF_LOGO', '');
        $logoBase64 = null;

        if (!empty($logoPath) && file_exists($logoPath)) {
            $imageData = file_get_contents($logoPath);
            $mimeType = mime_content_type($logoPath);
            $logoBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
            $logoPath = $logoBase64;
        }


        // customer header
        $hdr = DB::connection('cha_sqlsrv')
            ->table('vw_statement_header')
            ->where('idcust', $idcust)
            ->first();

        // detail rows (for PDF show currency_* columns)
        $detail = DB::connection('cha_sqlsrv')
            ->table('vw_statement_detail')
            ->where('idcust', $idcust)
            ->orderBy('idcust')
            ->orderBy('sort')
            ->orderBy('document_type')
            ->orderBy('document_number')
            ->get();

        //Pdf::setOptions(['isRemoteEnabled' => true]);
        // $pdf = Pdf::loadView('pdf.statement', [
        //     'settings' => $settings,
        //     'logoPath' => $logoPath,
        //     'idcust' => $idcust,
        //     'header' => $hdr,
        //     'detail' => $detail,
        // ])->setPaper('letter', 'portrait');

        //to enable php in dompdf for dynamic page numbering in footer; also needed for base64 images if used
        $pdf = Pdf::setOptions([
            'isPhpEnabled' => true,
        ])
        ->loadView('pdf.statement', [
            'settings' => $settings,
            'logoPath' => $logoPath,
            'idcust' => $idcust,
            'header' => $hdr,
            'detail' => $detail,
        ])
        ->setPaper('letter', 'portrait');

        // $pdf = Pdf::setOptions([
        //     'isRemoteEnabled' => true,
        //     'isHtml5ParserEnabled' => true,
        // ])
        // ->loadView('pdf.statement', [
        //     'settings' => $settings,
        //     //'logoBase64' => $logoBase64,
        //     'logoPath' => $logoPath,
        //     'idcust' => $idcust,
        //     'header' => $hdr,
        //     'detail' => $detail,
        // ])
        // ->setPaper('letter', 'portrait');

        //To generate PDF page footer's Page number and page count
        // $dompdf = $pdf->getDomPDF();
        // $canvas = $dompdf->getCanvas();

        // $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
        //     $text = "Page $pageNumber of $pageCount";

        //     // Pick a font Dompdf can use
        //     $font = $fontMetrics->getFont("Helvetica", "normal");

        //     // Position near bottom center (in points). Adjust Y as needed.
        //     $size = 9;
        //     $y = $canvas->get_height() - 28; // ~28pt from bottom
        //     $w = $fontMetrics->getTextWidth($text, $font, $size);
        //     $x = ($canvas->get_width() - $w) / 2;

        //     // Draw a horizontal line above the text
        //     $lineY = $canvas->get_height() - 38;
        //     $canvas->line(30, $lineY, $canvas->get_width() - 30, $lineY, [0,0,0], 1);

        //     // Draw the page number text
        //     $canvas->text($x, $y, $text, $font, $size);
        // });


        $pdf->save($fullPath);

        return $fullPath;
    }

    public function generateOnly(string $idcust): string
    {
        $settings = DB::connection('cha_sqlsrv')
            ->table('tblsettings')
            ->where('id', 1)
            ->first();

        if (!$settings) {
            throw new \RuntimeException("tblsettings id=1 not found");
        }

        return $this->generatePdf($idcust, $settings);
    }


    private function safeFileComponent(string $raw): string
    {
        // Replace Windows-illegal filename chars + path separators with underscore
        // Keeps spaces, parentheses, underscores, hyphens, numbers, etc.
        return str_replace(
            ["\\", "/", ":", "*", "?", "\"", "<", ">", "|"],
            "_",
            $raw
        );
    }


    private function sendEmailViaSettings(
        object $settings,
        array $to,
        array $cc,
        array $bcc,
        string $subject,
        string $bodyHtml,
        string $pdfPath,
        string $idcust
    ): void {
        $host = (string) ($settings->email_smtp ?? '');
        $user = (string) ($settings->email_user ?? '');
        $pass = (string) ($settings->email_password ?? '');
        $from = (string) ($settings->email_account ?? '');
        $port = (int) ($settings->email_port ?? 587);

        $enc = (string) ($settings->email_connection ?? '');
        $enc = strtolower(trim($enc)); // tls/ssl

        // Configure Symfony mailer DSN at runtime (Laravel 12 uses Symfony Mailer)
        // Note: username/password must be URL-encoded safely
        $dsnUser = rawurlencode($user);
        $dsnPass = rawurlencode($pass);
        $dsnHost = $host;
        $dsn = "smtp://{$dsnUser}:{$dsnPass}@{$dsnHost}:{$port}";

        // Apply encryption via config options
        config([
            'mail.default' => 'dynamic_smtp',
            'mail.mailers.dynamic_smtp' => [
                'transport' => 'smtp',
                'host' => $host,
                'port' => $port,
                'encryption' => $enc ?: null,
                'username' => $user,
                'password' => $pass,
                'timeout' => null,
                'auth_mode' => null,
            ],
            'mail.from.address' => $from ?: $user,
            'mail.from.name' => 'Customer Statements',
        ]);

        Mail::mailer('dynamic_smtp')->send([], [], function ($message) use ($to, $cc, $bcc, $subject, $bodyHtml, $pdfPath, $idcust) {
            $message->to($to)
                ->subject($subject)
                ->html($bodyHtml);

            if (!empty($cc)) $message->cc($cc);
            if (!empty($bcc)) $message->bcc($bcc);

            $message->attach($pdfPath, [
                'as' => 'ST_' . $idcust . '.pdf',
                'mime' => 'application/pdf',
            ]);
        });
    }
}
