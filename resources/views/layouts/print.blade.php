@extends('layouts.base')

@section('body')
<div class="print-bar">
  <a class="btn sm" href="{{ $back }}">← Kembali</a>
  <button type="button" class="btn sm primary" data-print>Cetak / simpan PDF</button>
</div>
<article class="sheet">
  <div class="hdr">
    <div><b>SG Management</b><p class="muted">{{ $doc->branch->label() }}</p></div>
    <div class="doc"><b>{{ $docLabel }}</b><p>{{ $doc->number }}</p></div>
  </div>
  @yield('sheet')
  <footer><span>Dicetak {{ tgl(now()) }} {{ now()->format('H:i') }} oleh {{ auth()->user()->name }}</span><span>Halaman 1 / 1</span></footer>
</article>
@endsection
