@extends('layouts.print', ['title' => 'Cetak '.$doc->number])

@section('sheet')
<table class="kv"><tbody>
  <tr><th>Tanggal</th><td>{{ tgl($doc->date, true) }}</td></tr>
  <tr><th>Departemen</th><td>{{ $doc->departmentEnum()->label() }}</td></tr>
  <tr><th>Dilaporkan oleh</th><td>{{ $doc->creator?->name }}</td></tr>
  <tr><th>Judul masalah</th><td>{{ $doc->title }}</td></tr>
  <tr><th>Deskripsi</th><td>{!! nl2br(e($doc->description)) !!}</td></tr>
  <tr><th>Urgensi</th><td>{{ $doc->urgency?->label() ?? '–' }}</td></tr>
  <tr><th>Status manager</th><td>{{ $doc->statusLabel()[0] }}@if ($doc->manager_at) · {{ $doc->managerUser?->name }} · {{ tgl($doc->manager_at) }}@endif</td></tr>
  <tr><th>Catatan manager</th><td>{{ $doc->manager_note ?? '–' }}</td></tr>
  <tr><th>Status owner</th><td>{{ $doc->owner_status?->label() ?? '–' }}@if ($doc->owner_at) · {{ tgl($doc->owner_at) }}@endif</td></tr>
  <tr><th>Catatan owner</th><td>{{ $doc->owner_note ?? '–' }}</td></tr>
  @if ($doc->isCancelled())<tr><th>Dibatalkan</th><td>{{ tgl($doc->cancelled_at) }} · {{ $doc->cancel_reason }}</td></tr>@endif
</tbody></table>
@endsection
