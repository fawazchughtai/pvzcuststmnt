<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Send Statement Batches</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Select2 (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <style>
    body { font-family: Arial; padding: 16px; }
    .select2-container { min-width: 420px; }
  </style>
</head>
<body>
  <h2 style="margin-top:0;">Send Statement Batches</h2>
  <p style="color:#555;">Send statements to all customers by:</p>

  <form id="batchForm" method="POST" action="{{ route('batchsend.execute') }}">
    @csrf

    <!-- 1) Salesperson -->
    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="salesperson" checked>
        Representative (Salesperson)
      </label>
      <div style="margin:8px 0 0 22px;">
        <select name="salesperson" id="salespersonSelect">
          @foreach($salespersons as $sp)
            <option value="{{ $sp->CODESLSP }}">{{ $sp->NAMEEMPL }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <!-- 2) Region -->
    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="region">
        Region / Territory
      </label>
      <div style="margin:8px 0 0 22px;">
        <select name="region" id="regionSelect" disabled>
          @foreach($regions as $r)
            <option value="{{ $r->Region }}">{{ $r->Region }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <!-- 3) Customers (multi-select) -->
    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="customers">
        Customer(s)
      </label>
      <div style="margin:8px 0 0 22px;">
        <!-- multi -->
        <select name="customers[]" id="customersSelect" multiple disabled></select>
        <div style="color:#666; font-size:12px; margin-top:6px;">
          Type to search customers by ID or Name, then pick one or more.
        </div>
      </div>
    </div>

    <!-- 4) Customer Group (single select) -->
    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="group">
        Customer Group
      </label>

      <div style="margin:8px 0 0 22px;">
        <select name="group_id" id="groupSelect" disabled>
          @foreach($groups as $g)
            <option value="{{ $g->IDGRP }}">{{ $g->TEXTDESC }} ({{ $g->IDGRP }})</option>
          @endforeach
        </select>

        <div style="color:#666; font-size:12px; margin-top:6px;">
          Select a customer group to send statements to all customers in that group.
        </div>
      </div>
    </div>

    <!-- 4) All -->
    <div style="margin:10px 0;">
      <label>
        <input type="radio" name="mode" value="all">
        All
      </label>
    </div>

    <!-- <div style="margin-top:16px;">
      <button type="submit" style="padding:8px 14px;">Execute</button>
      <a href="{{ route('index') }}" style="margin-left:10px;">Back</a>
    </div> -->
    <div style="margin-top:14px;">
      <label style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" name="debug_only" value="1">
        Debug only (do not send, just show selected customer IDs)
      </label>
    </div>

    <div style="margin-top:16px;">
      <button type="submit" style="padding:8px 14px;">Execute</button>
      <a href="{{ route('index') }}" style="margin-left:10px;">Back</a>
    </div>
  </form>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script>
    // function updateControls() {
    //   const mode = document.querySelector('input[name="mode"]:checked').value;
    //   const sp = document.getElementById('salespersonSelect');
    //   const rg = document.getElementById('regionSelect');
    //   const cs = document.getElementById('customersSelect');

    //   if (mode === 'salesperson') {
    //     sp.disabled = false;
    //     rg.disabled = true;
    //     cs.disabled = true;
    //   } else if (mode === 'region') {
    //     sp.disabled = true;
    //     rg.disabled = false;
    //     cs.disabled = true;
    //   } else if (mode === 'customers') {
    //     sp.disabled = true;
    //     rg.disabled = true;
    //     cs.disabled = false;
    //   } else { // all
    //     sp.disabled = true;
    //     rg.disabled = true;
    //     cs.disabled = true;
    //   }

    //   // refresh disabled state for select2 widgets
    //   $('#salespersonSelect').prop('disabled', sp.disabled);
    //   $('#regionSelect').prop('disabled', rg.disabled);
    //   $('#customersSelect').prop('disabled', cs.disabled);
    // }

    function updateControls() {
      const mode = document.querySelector('input[name="mode"]:checked').value;
      const sp = document.getElementById('salespersonSelect');
      const rg = document.getElementById('regionSelect');
      const cs = document.getElementById('customersSelect');
      const gp = document.getElementById('groupSelect');

      if (mode === 'salesperson') {
        sp.disabled = false; rg.disabled = true;  cs.disabled = true;  gp.disabled = true;
      } else if (mode === 'region') {
        sp.disabled = true;  rg.disabled = false; cs.disabled = true;  gp.disabled = true;
      } else if (mode === 'customers') {
        sp.disabled = true;  rg.disabled = true;  cs.disabled = false; gp.disabled = true;
      } else if (mode === 'group') {
        sp.disabled = true;  rg.disabled = true;  cs.disabled = true;  gp.disabled = false;
      } else { // all
        sp.disabled = true;  rg.disabled = true;  cs.disabled = true;  gp.disabled = true;
      }

      // refresh disabled state for select2 widgets
      $('#salespersonSelect').prop('disabled', sp.disabled);
      $('#regionSelect').prop('disabled', rg.disabled);
      $('#customersSelect').prop('disabled', cs.disabled);
      $('#groupSelect').prop('disabled', gp.disabled);
    }

    $(function () {
      // Salesperson searchable (single select)
      $('#salespersonSelect').select2({ width: 'resolve' });

      // Region searchable (single select)
      $('#regionSelect').select2({ width: 'resolve' });

      // Customers searchable (multi select, AJAX)
      $('#customersSelect').select2({
        width: 'resolve',
        placeholder: 'Search customers...',
        minimumInputLength: 1,
        ajax: {
          url: "{{ route('api.customers.search') }}",
          dataType: 'json',
          delay: 250,
          data: function (params) {
            return { q: params.term || '' };
          },
          processResults: function (data) {
            // Ensure text is: namecust (idcust)
            const results = (data.results || []).map(function (item) {
              const name = (item.text || '').trim(); // API currently returns namecust in text
              const id = item.id; // idcust (exact)
              return {
                id: id,
                text: name + '  (' + id + ')'
              };
            });
            return { results: results };
          }
        }
      });

      // Group searchable (single select)
      $('#groupSelect').select2({ width: 'resolve' });

      // Confirm dialog when All is chosen
      $('#batchForm').on('submit', function (e) {
        const mode = document.querySelector('input[name="mode"]:checked').value;
        if (mode === 'all') {
          const ok = confirm(
            'You selected "All". This may send statements to a large number of customers.\n\nDo you want to continue?'
          );
          if (!ok) {
            e.preventDefault();
            return false;
          }
        }
      });

      // Radio changes
      document.querySelectorAll('input[name="mode"]').forEach(r => {
        r.addEventListener('change', updateControls);
      });

      updateControls();
    });
  </script>
</body>
</html>
