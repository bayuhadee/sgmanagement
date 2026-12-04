/* SG Management — interaksi ringan di browser (tanpa build tool) */
(function () {
  'use strict';

  function fmt(v) {
    var d = String(v).replace(/\D/g, '');
    return d ? Number(d).toLocaleString('id-ID') : '';
  }
  function num(v) {
    return Number(String(v || '').replace(/\D/g, '')) || 0;
  }

  // Format ribuan otomatis di input uang
  document.addEventListener('input', function (e) {
    var el = e.target;
    if (el.matches('.money input')) {
      var pos = el.value.length - el.selectionStart;
      el.value = fmt(el.value);
      try { el.setSelectionRange(el.value.length - pos, el.value.length - pos); } catch (_) {}
    }
    if (el.closest('#items-body')) recalcItems();
  });

  // Hitung total PR
  function recalcItems() {
    var body = document.getElementById('items-body');
    if (!body) return;
    var est = 0, act = 0;
    body.querySelectorAll('tr').forEach(function (row) {
      est += num(row.querySelector('[data-est]').value);
      act += num(row.querySelector('[data-act]').value);
    });
    var e = document.getElementById('total-est'), a = document.getElementById('total-act');
    if (e) e.textContent = 'Rp ' + est.toLocaleString('id-ID');
    if (a) a.textContent = 'Rp ' + act.toLocaleString('id-ID');
    var warn = document.getElementById('threshold-warn');
    if (warn) warn.hidden = est < Number(warn.getAttribute('data-threshold'));
  }

  function renumber(body) {
    Array.prototype.forEach.call(body.rows, function (row, i) {
      row.querySelector('.n').textContent = String(i + 1);
      row.querySelectorAll('[name]').forEach(function (inp) {
        inp.name = inp.name.replace(/items\[\d+\]/, 'items[' + i + ']');
      });
    });
  }

  document.addEventListener('click', function (e) {
    var t = e.target;

    if (t.closest('#add-item')) {
      var body = document.getElementById('items-body');
      var row = body.rows[body.rows.length - 1].cloneNode(true);
      row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      body.appendChild(row);
      renumber(body);
      recalcItems();
      row.querySelector('input').focus();
    }

    var del = t.closest('[data-del-row]');
    if (del) {
      var tb = del.closest('tbody');
      if (tb.rows.length > 1) { del.closest('tr').remove(); renumber(tb); recalcItems(); }
    }

    var edit = t.closest('[data-edit]');
    if (edit) {
      var v = JSON.parse(edit.getAttribute('data-edit'));
      var form = document.getElementById('s-form');
      form.action = v.action;
      form.querySelector('[name=_method]').value = v.method;
      document.getElementById('s-title').textContent = v.title;
      document.getElementById('s-date').value = v.date;
      document.getElementById('s-date').readOnly = v.method === 'PUT';
      document.getElementById('s-amount').value = v.amount;
      document.getElementById('s-note').value = v.note;
      document.getElementById('s-cancel').hidden = v.method !== 'PUT';
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
      document.getElementById('s-amount').focus();
    }

    if (t.closest('#s-cancel')) {
      var f = document.getElementById('s-form');
      f.action = f.getAttribute('data-store');
      f.querySelector('[name=_method]').value = 'POST';
      document.getElementById('s-title').textContent = 'Input penjualan';
      document.getElementById('s-date').readOnly = false;
      document.getElementById('s-amount').value = '';
      document.getElementById('s-note').value = '';
      t.closest('#s-cancel').hidden = true;
    }

    if (t.closest('[data-print]')) window.print();
  });

  // Konfirmasi sebelum aksi penting
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Pratinjau foto sebelum upload + batas jumlah foto
  document.addEventListener('change', function (e) {
    var f = e.target.closest('.drop input[type=file]');
    if (!f) return;
    var max = Number(f.getAttribute('data-max') || 10);
    var gal = document.getElementById(f.getAttribute('data-gallery'));
    var note = document.getElementById(f.getAttribute('data-gallery') + '-note');
    gal.querySelectorAll('.preview').forEach(function (n) { n.remove(); });
    if (f.files.length > max) {
      alert('Maksimal ' + max + ' foto lagi untuk dokumen ini. Pilih ulang.');
      f.value = '';
      return;
    }
    Array.prototype.forEach.call(f.files, function (file) {
      var box = document.createElement('div');
      box.className = 'ph-img preview';
      var img = document.createElement('img');
      img.alt = file.name;
      img.src = URL.createObjectURL(file);
      box.appendChild(img);
      gal.appendChild(box);
    });
    if (note) note.textContent = f.files.length + ' foto baru dipilih, tersimpan saat formulir dikirim.';
  });

  recalcItems();
})();
