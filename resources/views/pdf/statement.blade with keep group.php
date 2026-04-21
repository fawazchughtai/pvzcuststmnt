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
      page-break-inside: avoid;
      break-inside: avoid;  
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
  // Group rows by currency (handle null/blank)
  $groups = collect($detail)->groupBy(function ($r) {
      $c = (string) ($r->currency ?? '');
      $c = trim($c);
      return $c === '' ? '(No Currency)' : $c;
  });
@endphp

@foreach($groups as $cur => $rows)
  @php
    // currency_rate: display first row’s rate (assumed consistent within group)
    $rate = $rows->first()->currency_rate ?? '';

    // totals per group
    $sumDebit   = $rows->sum(function($x){ return (float)($x->currency_debit ?? 0); });
    $sumCredit  = $rows->sum(function($x){ return (float)($x->currency_credit ?? 0); });
    $sumBalance = $rows->sum(function($x){ return (float)($x->currency_amount ?? 0); });
  @endphp

  <div class="group-block">
    <!-- Group header labels -->
    <div class="group-header">
      <span class="label">Currency:</span> {{ $cur }}
      &nbsp;&nbsp;&nbsp;
      <!-- <span class="label">Currency Rate:</span> {{ $rate }} -->
    </div>

    <!-- Group table -->
    <table>
      <thead>
        <tr>
          <th>Doc Type</th>
          <th>Doc#</th>
          <th>Ord#</th>
          <th>Ref#</th>
          <th>Dated</th>
          <th>Due</th>

          <!-- Hidden columns (currency + currency_rate) -->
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

            <!-- Hidden cells -->
            <td class="col-hidden">{{ $r->currency }}</td>
            <td class="col-hidden">{{ $r->currency_rate }}</td>

            <td style="text-align:right;">{{ number_format((float)($r->currency_debit ?? 0), 2) }}</td>
            <td style="text-align:right;">{{ number_format((float)($r->currency_credit ?? 0), 2) }}</td>
            <td style="text-align:right;">{{ number_format((float)($r->currency_amount ?? 0), 2) }}</td>
          </tr>
        @endforeach
      </tbody>
      
      <tfoot>
        <tr>
          <!-- <td style="text-align:left; font-weight:bold;"><span class="label">Currency:</span> {{ $cur }}</td> -->
          <!-- 6 visible columns before hidden columns -->
          <td colspan="6" style="text-align:right; font-weight:bold;"><div style="text-align:left; font-weight:bold;"><span class="label">Currency:</span> {{ $cur }}</div>Totals:</td>

          <!-- 2 hidden footer cells to match hidden columns -->
          <td class="col-hidden"></td>
          <td class="col-hidden"></td>

          <td style="text-align:right; font-weight:bold;">{{ number_format($sumDebit, 2) }}</td>
          <td style="text-align:right; font-weight:bold;">{{ number_format($sumCredit, 2) }}</td>
          <td style="text-align:right; font-weight:bold;">{{ number_format($sumBalance, 2) }}</td>
        </tr>
      </tfoot>
    </table>
  </div>
@endforeach


</body>
</html>
