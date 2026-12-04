<table>
  <thead><tr><th>#</th><th>Item</th><th class="r">Qty</th><th>Unit</th><th class="r">Estimasi total</th><th class="r">Harga aktual</th></tr></thead>
  <tbody>
    @foreach ($doc->items as $i => $it)
      <tr><td>{{ $i + 1 }}</td><td>{{ $it->item }}</td><td class="r">{{ rtrim(rtrim(number_format($it->qty, 2, ',', '.'), '0'), ',') }}</td><td>{{ $it->unit }}</td><td class="r">{{ rp($it->estimated_cost) }}</td><td class="r">{{ rp($it->actual_cost) }}</td></tr>
    @endforeach
  </tbody>
  <tfoot><tr><td colspan="4" class="r">Total</td><td class="r">{{ rp($doc->total_estimated) }}</td><td class="r">{{ rp($doc->total_actual) }}</td></tr></tfoot>
</table>
