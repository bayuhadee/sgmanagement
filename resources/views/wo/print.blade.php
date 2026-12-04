@extends('layouts.print', ['title' => 'Cetak '.$doc->number])

@section('sheet')
<table class="kv"><tbody>
  <tr><th>Tanggal</th><td>{{ tgl($doc->date, true) }}</td></tr>
  <tr><th>Departemen</th><td>{{ $doc->departmentEnum()->label() }}</td></tr>
  <tr><th>Jenis WO</th><td>{{ $doc->type->label() }}</td></tr>
  <tr><th>Deskripsi</th><td>{!! nl2br(e($doc->description)) !!}</td></tr>
  <tr><th>Estimasi biaya</th><td>{{ rp($doc->estimated_cost) }}</td></tr>
  <tr><th>Harga aktual</th><td>{{ rp($doc->actual_cost) }}</td></tr>
  <tr><th>Status pengerjaan</th><td>{{ $doc->workLabel()[0] }}</td></tr>
  <tr><th>Status manager</th><td>{{ $doc->manager_status->label() }}@if ($doc->manager_at) · {{ tgl($doc->manager_at) }}@endif @if ($doc->manager_note) · "{{ $doc->manager_note }}"@endif</td></tr>
  <tr><th>Status owner</th><td>{{ $doc->owner_status->label() }}@if ($doc->owner_at) · {{ tgl($doc->owner_at) }}@endif @if ($doc->owner_note) · "{{ $doc->owner_note }}"@endif</td></tr>
  @if ($doc->isCancelled())<tr><th>Dibatalkan</th><td>{{ tgl($doc->cancelled_at) }} · {{ $doc->cancel_reason }}</td></tr>@endif
</tbody></table>
@include('partials.signatures', ['first' => 'Dibuat oleh'])
@endsection
