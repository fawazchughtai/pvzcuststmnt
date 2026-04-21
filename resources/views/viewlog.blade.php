@extends('layouts.app')

@section('title', 'View Log')

@push('head')
  <!-- DataTables + jQuery (CDN) -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

  <style>
    .page-wrap { font-family: Arial, sans-serif; padding: 16px; }
    .topbar { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; }
    .filters { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; margin-bottom:12px; }
    .filters label { font-size:12px; color:#555; display:block; }
    .filters input, .filters select { padding:6px; min-width:160px; }
    .btn { padding:7px 12px; cursor:pointer; }
    .muted { color:#666; font-size:12px; }
    td.pre { white-space:pre; } /* keeps leading spaces if any */
    td.wrap { white-space:normal; word-break:break-word; }
    .top-links a { display:inline-block; padding:6px 10px; border:1px solid #ccc; text-decoration:none; }
  </style>
@endpush

@section('content')
<div class="page-wrap">

  <div class="topbar">
    <div>
      <h2 style="margin-top:0;margin-bottom:4px;">Statement Log</h2>
      <div class="muted">Showing results from tblstatement_log (latest first).</div>
    </div>

    <!-- ✅ Top-right link -->
    <div class="top-links">
      <a href="{{ route('index') }}">Back to Index</a>
    </div>
  </div>

  <div class="filters" style="margin-top:12px;">
    <div>
      <label>Date From</label>
      <input type="date" id="date_from">
    </div>
    <div>
      <label>Date To</label>
      <input type="date" id="date_to">
    </div>
    <div>
      <label>Status</label>
      <select id="status">
        <option value="ALL">All</option>
        <option value="C">Complete (C)</option>
        <option value="E">Error (E)</option>
      </select>
    </div>
    <div>
      <label>Customer ID</label>
      <input type="text" id="idcust" placeholder="e.g. DEV000">
    </div>
    <div>
      <label>User</label>
      <input type="text" id="usercode" placeholder="e.g. ABBE">
    </div>

    <div>
      <button class="btn" id="btnSearch" type="button">Search</button>
      <button class="btn" id="btnReset" type="button">Reset</button>
    </div>

    <div style="margin-left:auto;">
      <label style="display:inline-block;">
        <input type="checkbox" id="autoRefresh"> Auto refresh (5s)
      </label>
    </div>
  </div>

  <table id="logTable" class="display" style="width:100%">
    <thead>
      <tr>
        <th>ID</th>
        <th>Date</th>
        <th>Customer ID</th>
        <th>User</th>
        <th>Status</th>
        <th>Email</th>
        <th>Result / Error</th>
        <th>Debits</th>
        <th>Credits</th>
        <th>Balance</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
  <p style="margin-top:14px;">
    <a href="{{ route('index') }}">Back to Index</a>
  </p>
</div>
@endsection

@push('scripts')
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

  <script>
    let table = null;
    let refreshTimer = null;

    function loadTable() {
      if (table) {
        table.ajax.reload(null, false);
        return;
      }

      table = $('#logTable').DataTable({
        pageLength: 25,
        order: [[1, 'desc'], [0, 'desc']],
        ajax: {
          url: "{{ route('api.logs') }}",
          data: function (d) {
            d.status = $('#status').val();
            d.idcust = $('#idcust').val();
            d.usercode = $('#usercode').val();
            d.date_from = $('#date_from').val();
            d.date_to = $('#date_to').val();
          }
        },
        columns: [
          { data: 'id' },
          { data: 'dateprocess' },
          { data: 'idcust' },
          { data: 'usercode' },
          { data: 'status' },
          { data: 'email' },
          { data: 'status_error' },
          { data: 'debits' },
          { data: 'credits' },
          { data: 'balance' }
        ],
        columnDefs: [
          { targets: [2], className: 'pre' },  // idcust keep spaces
          { targets: [6], className: 'wrap' }  // Result/Error wrap (correct column index)
        ]
      });
    }

    function resetFilters() {
      $('#status').val('ALL');
      $('#idcust').val('');
      $('#usercode').val('');
      $('#date_from').val('');
      $('#date_to').val('');
      loadTable();
    }

    $(function () {
      loadTable();

      $('#btnSearch').on('click', function () {
        loadTable();
      });

      $('#btnReset').on('click', function () {
        resetFilters();
      });

      $('#autoRefresh').on('change', function () {
        if (this.checked) {
          refreshTimer = setInterval(function () {
            if (table) table.ajax.reload(null, false);
          }, 5000);
        } else {
          if (refreshTimer) clearInterval(refreshTimer);
          refreshTimer = null;
        }
      });
    });
  </script>
@endpush
