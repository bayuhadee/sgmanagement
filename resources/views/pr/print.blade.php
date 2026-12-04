@extends('layouts.print', ['title' => 'Cetak '.$doc->number])

@section('sheet')
<div class="meta">
  <span><b>Tanggal:</b> {{ tgl($doc->date, true) }}</span><span><b>Departemen:</b> {{ $doc->departmentEnum()->label() }}</span>
  <span><b>Manager:</b> {{ $doc->manager_status->label() }}</span><span><b>Owner:</b> {{ $doc->owner_status->label() }}</span>
  <span><b>Status pembelian:</b> {{ $doc->purchaseLabel()[0] }}</span>
</div>
@include('partials.pr-items', ['doc' => $doc])
<p style="font-size:11pt"><b>Catatan manager:</b> {{ $doc->manager_note ?? '–' }}<br><b>Deskripsi owner:</b> {{ $doc->owner_note ?? '–' }}
  @if ($doc->isCancelled())<br><b>Dibatalkan:</b> {{ tgl($doc->cancelled_at) }} · {{ $doc->cancel_reason }}@endif</p>
@include('partials.signatures', ['first' => 'Diajukan oleh'])
@endsection
