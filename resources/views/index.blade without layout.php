<!doctype html>
<html>
<head>
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <meta charset="utf-8">
  <title>Customer Statements</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
  <style>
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
  </style>
  <style>
    td.actions-col {
      white-space: nowrap;
    }
  </style>
  <style>
    /* Allow wrapping only for overridden column */
    td.wrap-col {
      white-space: normal !important;
      word-break: break-word;
    }
  </style>
  <!-- <style>
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 14px;
      font-size: 12px;
      font-weight: 600;
    }

    .badge-yes {
      background-color: #e6f4ea;
      color: #1e7e34;
    }

    .badge-no {
      background-color: #eef1f5;
      color: #5a6b7c;
    }
  </style> -->
  <style>
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 14px;
      font-size: 12px;
      font-weight: 600;
    }

    .badge-yes {
      background-color: #e6f4ea;
      color: #1e7e34;
    }

    .badge-no {
      background-color: #eef1f5;
      color: #5a6b7c;
    }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      display: inline-block;
    }

    .dot-yes {
      background-color: #28a745;
    }

    .dot-no {
      background-color: #6c757d;
    }
  </style>
</head>
<body style="font-family:Arial;padding:16px;">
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

  <div style="margin:14px 0;display:flex;gap:10px;flex-wrap:wrap;">
    <a href="{{ route('batchsend') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
      Send batch
    </a>
    <a href="{{ route('viewlog') }}" style="display:inline-block;padding:8px 12px;border:1px solid #ccc;text-decoration:none;">
      View Log
    </a>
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

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>

  <script>
    // $.fn.dataTable.ext.errMode = 'none';

    // $('#customersTable').on('error.dt', function (e, settings, techNote, message) {
    //   console.error("DataTables error:", message);
    //   alert("Failed to load customer list. Please refresh, or check login/session and server logs.");
    // });

    // $(function () {
    //   new DataTable('#customersTable', {
    //     ajax: { url: "{{ route('api.customers') }}", type: "GET" },
    //     columns: [
    //       { data: "idcust" },
    //       { data: "namecust" },
    //       { data: "email",
    //         className: "wrap-col",
    //         defaultContent: "",
    //        },
    //       { data: "overridden",
    //         defaultContent: "No",
    //         render: function (data) {
    //           if (data === "Yes") {
    //             return `<span class="badge badge-yes"><span class="dot dot-yes"></span> Yes</span>`;
    //           } else {
    //             return `<span class="badge badge-no"><span class="dot dot-no"></span> No</span>`;
    //           }
    //         }
    //       },
    //       {
    //         data: null,
    //         orderable: false,
    //         searchable: false,
    //         width: "180px",
    //         className: "actions-col",
    //         // render: function (data, type, row) {
    //         //   const id = row.idcust;
    //         //   const setupUrl = "{{ url('/setup') }}/" + encodeURIComponent(id);

    //         //   return `
    //         //     <a href="${setupUrl}" style="margin-right:10px;">Setup</a>
    //         //     <span style="margin-right:10px;color:#999;">Open</span>
    //         //     <span style="color:#999;">Send</span>
    //         //   `;
    //         // }
    //         render: function (data, type, row) {
    //           // const id = row.idcust;

    //           // const setupUrl = "{{ url('/setup') }}/" + encodeURIComponent(id);
    //           // const openUrl  = "{{ url('/index/open') }}/" + encodeURIComponent(id);
    //           // const sendUrl  = "{{ url('/index/send') }}/" + encodeURIComponent(id);
    //           const id = row.idcust;
    //           const tok = row.idcust_token;

    //           const setupUrl = "{{ url('/setup') }}/" + encodeURIComponent(tok);
    //           const openUrl  = "{{ url('/index/open') }}/" + encodeURIComponent(tok);

    //           return `
    //             <a href="${setupUrl}" style="margin-right:10px;">Setup</a>
    //             <a href="${openUrl}" target="_blank" style="margin-right:10px;">Open</a>
    //             <button type="button" class="btn-send link-btn" data-idcust="${id}">Send</button>
    //           `;
    //         }

    //       }
    //     ],
    //     pageLength: 25
    //   });
    // });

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


    $(document).on('click', '.btn-send', function () {
      const idcust = $(this).data('idcust');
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
        body: JSON.stringify({ idcust })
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
</body>
</html>
