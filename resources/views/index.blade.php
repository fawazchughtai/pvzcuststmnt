@extends('layouts.app')

@section('title', 'Customer Statements')

@push('head')
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">

  <style>
    .page-wrap { padding:16px; }

    .link-btn {
      background: none;
      border: none;
      padding: 0;
      margin: 0;
      color: #0a58ca;
      text-decoration: underline;
      cursor: pointer;
      font-size: inherit;
      font-family: inherit;
    }
    .link-btn:disabled {
      color: #999;
      cursor: not-allowed;
      text-decoration: none;
    }

    td.actions-col { white-space: nowrap; }

    /* Allow wrapping only for email column */
    td.wrap-col {
      white-space: normal !important;
      word-break: break-word;
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 14px;
      font-size: 12px;
      font-weight: 600;
    }
    .badge-yes { background-color: #e6f4ea; color: #1e7e34; }
    .badge-no  { background-color: #eef1f5; color: #5a6b7c; }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      display: inline-block;
    }
    .dot-yes { background-color: #28a745; }
    .dot-no  { background-color: #6c757d; }
  </style>
@endpush

@section('content')
<div class="page-wrap">

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
    <div>
      <h2 style="margin:0;">Customer Statements</h2>
      <div style="color:#555;margin-top:4px;">
        Logged in as: <strong>{{ $user['login'] ?? '' }}</strong>
      </div>
    </div>

    <form method="POST" action="{{ route('auth.logout') }}">
      @csrf
      <button type="submit" style="padding:8px 12px;">Logout</button>
    </form>
  </div>

  <!-- <div style="margin:14px 0;display:flex;gap:10px;flex-wrap:wrap;">
    <a href="{{ route('batchsend') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
      Send batch
    </a>
    <a href="{{ route('viewlog') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
      View Log
    </a>
  </div> -->

  <div style="margin:14px 0;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="{{ route('batchsend') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
        Send batch
      </a>
      <a href="{{ route('viewlog') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
        View Log
      </a>
    </div>

    <label style="display:flex;align-items:center;gap:8px;white-space:nowrap;">
      <input type="checkbox" id="skipZeroBalanceSingle" value="1" checked>
      Skip blank/empty balance statements
    </label>
  </div>

  <table id="customersTable" class="display" style="width:100%">
    <thead>
      <tr>
        <th>Customer ID</th>
        <th>Name</th>
        <th>E-mail</th>
        <th>Overridden?</th>
        <th>Actions</th>
      </tr>
    </thead>
  </table>

</div>
@endsection

@push('scripts')
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>

  <script>
    $(function () {
      $.fn.dataTable.ext.errMode = 'none';

      $('#customersTable').on('error.dt', function (e, settings, techNote, message) {
        console.error("DataTables error:", message);
        alert("Failed to load customer list (server connection reset). Please refresh.");
      });

      new DataTable('#customersTable', {
        processing: true,
        serverSide: true,
        deferRender: true,
        autoWidth: false,

        ajax: {
          url: "{{ route('api.customers') }}",
          type: "GET"
        },

        columns: [
          { data: "idcust" },
          { data: "namecust" },
          { data: "email", className: "wrap-col", defaultContent: "" },
          {
            data: "overridden",
            defaultContent: "No",
            render: function (data) {
              const v = (data || "No");
              if (v === "Yes") {
                return `<span class="badge badge-yes"><span class="dot dot-yes"></span> Yes</span>`;
              }
              return `<span class="badge badge-no"><span class="dot dot-no"></span> No</span>`;
            }
          },
          {
            data: null,
            orderable: false,
            searchable: false,
            width: "180px",
            className: "actions-col",
            render: function (data, type, row) {
              const id = row.idcust;
              const tok = row.idcust_token;

              const setupUrl = "{{ url('/setup') }}/" + encodeURIComponent(tok);
              const openUrl  = "{{ url('/index/open') }}/" + encodeURIComponent(tok);

              return `
                <a href="${setupUrl}" style="margin-right:10px;">Setup</a>
                <a href="${openUrl}" target="_blank" style="margin-right:10px;">Open</a>
                <button type="button" class="btn-send link-btn" data-idcust="${id}">Send</button>
              `;
            }
          }
        ],

        pageLength: 25
      });
    });

    // $(document).on('click', '.btn-send', function () {
    //   const idcust = $(this).data('idcust');
    //   const btn = this;

    //   btn.disabled = true;
    //   const oldText = btn.textContent;
    //   btn.textContent = 'Queued...';

    //   fetch("{{ route('index.send') }}", {
    //     method: "POST",
    //     headers: {
    //       "Content-Type": "application/json",
    //       "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    //     },
    //     body: JSON.stringify({ idcust })
    //   })
    //   .then(r => r.json())
    //   .then(j => alert(j.message || 'Queued. Please check View Log.'))
    //   .catch(() => alert('Failed to queue send. Please try again.'))
    //   .finally(() => {
    //     btn.disabled = false;
    //     btn.textContent = oldText;
    //   });
    // });
    $(document).on('click', '.btn-send', function () {
      const idcust = this.getAttribute('data-idcust');
      const skipZeroBalance = document.getElementById('skipZeroBalanceSingle')?.checked ? 1 : 0;
      const btn = this;

      btn.disabled = true;
      const oldText = btn.textContent;
      btn.textContent = 'Queued...';

      fetch("{{ route('index.send') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
          idcust,
          skip_zero_balance: skipZeroBalance
        })
      })
      .then(r => r.json())
      .then(j => alert(j.message || 'Queued. Please check View Log.'))
      .catch(() => alert('Failed to queue send. Please try again.'))
      .finally(() => {
        btn.disabled = false;
        btn.textContent = oldText;
      });
    });
  </script>
@endpush
