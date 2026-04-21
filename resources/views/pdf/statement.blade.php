<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    .row { width: 100%; }
    .left { float:left; width: 60%; }
    .right { float:right; width: 40%; text-align:right; }
    .clear { clear:both; }
    .box { margin-top: 10px; }
    table { width:100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #333; padding: 4px; }
    th { background: #eee; }
  </style>
  <style>
    /* ...existing styles... */

    /* Keep a whole currency group together if it fits */
    .group-block {
      /* page-break-inside: avoid; */
      /* break-inside: avoid;   */
      margin-top: 12px;
    }

    /* Optional: force each new group to start on a new page (NOT requested)
      .group-block { page-break-before: always; }
    */

    /* Hide currency + currency_rate columns but keep in markup */
    .col-hidden {
      display: none;
    }

    /* Group header labels */
    .group-header {
      margin-top: 10px;
      margin-bottom: 6px;
      padding: 6px 8px;
      border: 1px solid #999;
      background: #f6f6f6;
      font-size: 11px;
    }
    .group-header .label {
      font-weight: bold;
    }
  </style>
  <style>
    /* ...your existing styles... */

    thead { display: table-header-group; }
    /* keep totals at end, not repeated */
    /* tfoot { display: table-row-group; }  */
  </style>
  <style>
    @page {
      margin: 22mm 12mm 18mm 12mm; 
      /* margin: 22mm 12mm 22mm 12mm; */

    }

    .page-footer {
      position: fixed;
      left: 0;
      right: 0;
      bottom: -12mm; /* place inside the @page bottom margin area */
      height: 12mm;
      font-size: 10px;
      color: #333;
    }

    .page-footer .line {
      border-top: 1px solid #333;
      width: 100%;
      margin-bottom: 4px;
    }

    .page-footer .pagenum {
      text-align: center;
    }
  </style>

</head>
<body>

  <!-- Top header -->
  <div class="row">
    <div class="left">
      @if(!empty($logoPath))
        <img src="{{ $logoPath }}" style="height:60px;">
      @else
        <div style="height:60px;"></div>
      @endif

      <div>
        <strong>{{ $settings->companyname ?? '' }}</strong><br>
        {{ $settings->street ?? '' }}<br>
        {{ $settings->city ?? '' }} {{ $settings->state ?? '' }} {{ $settings->zipcode ?? '' }}<br>
        Phone: {{ $settings->phone ?? '' }} &nbsp; Fax: {{ $settings->fax ?? '' }}
      </div>
    </div>

    <div class="right">
      <h2 style="margin:0;">Customer Statement</h2>
      <div style="margin:0;">Print Date: {{ \Carbon\Carbon::now()->format('m-d-Y H:i:s') }}</div>
    </div>
    <div class="clear"></div>
  </div>

  <!-- Customer block -->
  <div class="box">

    <div style="font-weight:bold;">To:</div>
    <div>{{ $header->namecust ?? '' }}</div>
    <div>{{ $header->idcust ?? '' }}</div>
    <div>{{ $header->street1 ?? '' }} {{ $header->street2 ?? '' }}</div>
    <div>{{ $header->city ?? '' }}</div>
    <div>{{ $header->state ?? '' }} {{ $header->zip ?? '' }} {{ $header->country ?? '' }}</div>
  </div>

  <!-- Detail table -->
  <!-- <table>
    <thead>
      <tr>
        <th>Doc Type</th>
        <th>Doc#</th>
        <th>Ord#</th>
        <th>Ref#</th>
        <th>Dated</th>
        <th>Due</th>
        <th>Cur.</th>
        <th>Debit</th>
        <th>Credit</th>
        <th>Balance</th>
      </tr>
    </thead>
    <tbody>
      @foreach($detail as $r)
        <tr>
          <td>{{ $r->document_type }}</td>
          <td>{{ $r->document_number }}</td>
          <td>{{ $r->ordernumber }}</td>
          <td>{{ $r->reference }}</td>
          <td>{{ $r->date_doc }}</td>
          <td>{{ $r->date_due }}</td>
          <td>{{ $r->currency }}</td>
          <td style="text-align:right;">{{ number_format((float)$r->currency_debit, 2) }}</td>
          <td style="text-align:right;">{{ number_format((float)$r->currency_credit, 2) }}</td>
          <td style="text-align:right;">{{ number_format((float)$r->currency_amount, 2) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table> -->

@php
  $groups = collect($detail)->groupBy(function ($r) {
      $c = (string) ($r->currency ?? '');
      $c = trim($c);
      return $c === '' ? '(No Currency)' : $c;
  });
@endphp

@foreach($groups as $cur => $rows)
  @php
    $rate = $rows->first()->currency_rate ?? '';

    $sumDebit   = $rows->sum(fn($x) => (float)($x->currency_debit ?? 0));
    $sumCredit  = $rows->sum(fn($x) => (float)($x->currency_credit ?? 0));
    $sumBalance = $rows->sum(fn($x) => (float)($x->currency_amount ?? 0));
  @endphp
  <div class="group-header">
    <span class="label">Currency:</span> {{ $cur }}
    &nbsp;&nbsp;&nbsp;
    <!-- <span class="label">Currency Rate:</span> {{ $rate }} -->
  </div>

  <table>
    <thead>
      <!-- ✅ Repeating group header row -->
      <!-- <tr>
        <th colspan="11" style="text-align:left; background:#f6f6f6;">
          <strong>Currency:</strong> {{ $cur }}
          &nbsp;&nbsp;&nbsp;
          <strong>Currency Rate:</strong> {{ $rate }}
        </th>
      </tr> -->

      <!-- Column captions row -->
      <tr>
        <th>Doc Type</th>
        <th>Doc#</th>
        <th>Ord#</th>
        <th>Ref#</th>
        <th>Dated</th>
        <th>Due</th>

        <!-- hidden columns exist but not visible -->
        <!-- <th style="display:none;">Cur.</th>
        <th style="display:none;">Cur Rate</th> -->
        <th class="col-hidden">Cur.</th>
        <th class="col-hidden">Cur Rate</th>


        <th>Debit</th>
        <th>Credit</th>
        <th>Balance</th>
      </tr>
    </thead>

    <tbody>
      @foreach($rows as $r)
        <tr>
          <td>{{ $r->document_type }}</td>
          <td>{{ $r->document_number }}</td>
          <td>{{ $r->ordernumber }}</td>
          <td>{{ $r->reference }}</td>
          <td>{{ $r->date_doc }}</td>
          <td>{{ $r->date_due }}</td>

          <!-- <td style="display:none;">{{ $r->currency }}</td>
          <td style="display:none;">{{ $r->currency_rate }}</td> -->

          <td class="col-hidden">{{ $r->currency }}</td>
          <td class="col-hidden">{{ $r->currency_rate }}</td>

          <td style="text-align:right;">{{ number_format((float)($r->currency_debit ?? 0), 2) }}</td>
          <td style="text-align:right;">{{ number_format((float)($r->currency_credit ?? 0), 2) }}</td>
          <td style="text-align:right;">{{ number_format((float)($r->currency_amount ?? 0), 2) }}</td>
        </tr>
      @endforeach
    </tbody>
<!-- 
    <tfoot>
      <tr>
        <td colspan="6" style="text-align:right; font-weight:bold;">Totals:</td>

        <td class="col-hidden"></td>
        <td class="col-hidden"></td>

        <td style="text-align:right; font-weight:bold;">{{ number_format($sumDebit, 2) }}</td>
        <td style="text-align:right; font-weight:bold;">{{ number_format($sumCredit, 2) }}</td>
        <td style="text-align:right; font-weight:bold;">{{ number_format($sumBalance, 2) }}</td>
      </tr>
    </tfoot> -->
    <tfoot>
      <tr>
        <!-- Left side: Currency/Rate -->
        <td colspan="3" style="text-align:left; font-weight:bold;">
          Currency: {{ $cur }} 
          <!-- &nbsp;&nbsp; Rate: {{ $rate }} -->
        </td>

        <!-- Right side label -->
        <td colspan="3" style="text-align:right; font-weight:bold;">
          Totals:
        </td>

        <!-- Hidden cells to keep structure -->
        <td class="col-hidden"></td>
        <td class="col-hidden"></td>

        <!-- Totals -->
        <td style="text-align:right; font-weight:bold;">{{ number_format($sumDebit, 2) }}</td>
        <td style="text-align:right; font-weight:bold;">{{ number_format($sumCredit, 2) }}</td>
        <td style="text-align:right; font-weight:bold;">{{ number_format($sumBalance, 2) }}</td>
      </tr>
    </tfoot>

  </table>
@endforeach

<!-- <div class="page-footer">
  <div class="line"></div>
  <div class="pagenum">
    Page {PAGE_NUM} of {PAGE_COUNT}
  </div>
</div> -->

<!-- <div class="page-footer">
  <div class="line"></div>
  <div class="pagenum">
    Page <span class="page-number"></span> of <span class="page-count"></span>
  </div>
</div> -->

<!-- <script type="text/php">
if (isset($pdf) && isset($fontMetrics)) {
    $font = $fontMetrics->getFont("Helvetica", "normal");
    $size = 9;

    // Draw line across page
    $lineY = $pdf->get_height() - 38;
    $pdf->line(30, $lineY, $pdf->get_width() - 30, $lineY, array(0,0,0), 1);

    // Page text (Dompdf provides these variables)
    $text = "Page $PAGE_NUM of $PAGE_COUNT";

    $textWidth = $fontMetrics->getTextWidth($text, $font, $size);
    $x = ($pdf->get_width() - $textWidth) / 2;
    $y = $pdf->get_height() - 28;

    $pdf->text($x, $y, $text, $font, $size);
}
</script> -->

<script type="text/php">
if (isset($pdf) && isset($fontMetrics)) {
    $font = $fontMetrics->getFont("Helvetica", "normal");
    $size = 9;

    $w = $pdf->get_width();
    $h = $pdf->get_height();

    // Line across the page (all pages)
    $lineY = $h - 38;
    $pdf->page_line(30, $lineY, $w - 30, $lineY, array(0,0,0), 1);

    // Page text (all pages) - Dompdf replaces these tokens
    $text = "Page {PAGE_NUM} of {PAGE_COUNT}";

    // Center text approximately
    // (Tokens are replaced later; exact centering is hard, but this is visually centered enough)
    $textWidth = $fontMetrics->getTextWidth("Page 000 of 000", $font, $size);
    $x = ($w - $textWidth) / 2;
    $y = $h - 28;

    $pdf->page_text($x, $y, $text, $font, $size, array(0,0,0));
}
</script>



</body>
</html>
