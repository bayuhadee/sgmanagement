<div class="sign">
  <div><span>{{ $first }}</span><span>{{ $doc->creator?->name }}<br>Operator</span></div>
  <div><span>Disetujui</span><span>{{ $doc->managerUser?->name ?? '..................' }}<br>Manager</span></div>
  <div><span>Disetujui</span><span>{{ $doc->ownerUser?->name ?? '..................' }}<br>Owner</span></div>
</div>
