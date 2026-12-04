/* SG Management — interaksi sederhana untuk prototipe (tanpa server) */
(function () {
  var toastEl;
  function toast(msg) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.className = 'toast';
      toastEl.setAttribute('role', 'status');
      document.body.appendChild(toastEl);
    }
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastEl._t);
    toastEl._t = setTimeout(function () { toastEl.classList.remove('show'); }, 2200);
  }

  function setBadge(spec) {
    // spec: "#id|Teks|kelas"
    var p = spec.split('|');
    var el = document.querySelector(p[0]);
    if (el) { el.textContent = p[1]; el.className = 'badge ' + p[2]; }
  }

  function renumber(tbody) {
    Array.prototype.forEach.call(tbody.rows, function (row, i) {
      var c = row.querySelector('.n');
      if (c) c.textContent = String(i + 1);
    });
  }

  document.addEventListener('click', function (e) {
    var t = e.target;

    var seg = t.closest('.seg button');
    if (seg) {
      seg.parentNode.querySelectorAll('button').forEach(function (b) {
        b.setAttribute('aria-pressed', b === seg ? 'true' : 'false');
      });
    }

    var badgeBtn = t.closest('[data-badge]');
    if (badgeBtn) {
      badgeBtn.getAttribute('data-badge').split(';').forEach(setBadge);
    }

    var unlock = t.closest('[data-unlock]');
    if (unlock) {
      var s = document.createElement('span');
      s.className = 'badge bp';
      s.textContent = 'Dibuka s/d ' + unlock.getAttribute('data-unlock');
      unlock.replaceWith(s);
    }

    if (t.closest('#add-item')) {
      var body = document.getElementById('items-body');
      var last = body.rows[body.rows.length - 1];
      var row = last.cloneNode(true);
      row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      body.appendChild(row);
      renumber(body);
      row.querySelector('input').focus();
    }

    var del = t.closest('[data-del-row]');
    if (del) {
      var tb = del.closest('tbody');
      if (tb.rows.length > 1) { del.closest('tr').remove(); renumber(tb); }
      else toast('Minimal 1 item');
    }

    var edit = t.closest('[data-edit]');
    if (edit) {
      var v = JSON.parse(edit.getAttribute('data-edit'));
      document.getElementById('s-title').textContent = v.title;
      document.getElementById('s-date').value = v.date;
      document.getElementById('s-amount').value = v.amount;
      document.getElementById('s-note').value = v.note;
      document.getElementById('s-cancel').hidden = !v.editing;
      document.getElementById('s-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (t.closest('#s-cancel')) {
      document.getElementById('s-title').textContent = 'Input penjualan';
      document.getElementById('s-amount').value = '';
      document.getElementById('s-note').value = '';
      document.getElementById('s-cancel').hidden = true;
    }

    if (t.closest('[data-print]')) window.print();

    var tst = t.closest('[data-toast]');
    if (tst) toast(tst.getAttribute('data-toast'));
  });

  document.addEventListener('change', function (e) {
    var f = e.target.closest('.drop input[type=file]');
    if (!f) return;
    var gal = document.getElementById(f.getAttribute('data-gallery'));
    var files = Array.prototype.slice.call(f.files, 0, 10);
    if (f.files.length > 10) toast('Maksimal 10 foto. Hanya 10 pertama yang dipakai.');
    files.forEach(function (file) {
      var box = document.createElement('div');
      box.className = 'ph-img';
      var img = document.createElement('img');
      img.alt = file.name;
      img.src = URL.createObjectURL(file);
      box.appendChild(img);
      gal.appendChild(box);
    });
  });
})();
