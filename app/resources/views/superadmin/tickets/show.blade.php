@extends('superadmin.layout')

@section('title', 'Ticket #' . $ticket->id)
@section('page-title', $ticket->subject)
@section('page-sub', 'Ticket #' . $ticket->id . ' · ' . $ticket->restaurant_name)

@push('head')
<style>
  .conv-grid { display: grid; grid-template-columns: 1fr 320px; gap: 16px; }
  @media (max-width: 1000px) { .conv-grid { grid-template-columns: 1fr; } }
  .messages { max-height: 500px; overflow-y: auto; padding: 4px; }
  .msg { display: flex; margin-bottom: 12px; }
  .msg.customer { justify-content: flex-start; }
  .msg.admin { justify-content: flex-end; }
  .msg-bubble { max-width: 75%; padding: 10px 14px; border-radius: 12px; white-space: pre-wrap; font-size: 13px; line-height: 1.5; }
  .msg.customer .msg-bubble { background: var(--card2); color: var(--t1); }
  .msg.admin .msg-bubble { background: var(--orange); color: #fff; }
  .msg-meta { font-size: 10px; color: var(--t3); margin-top: 4px; }
  .msg.admin .msg-meta { text-align: right; }
  .internal-note { background: #FEF3C7 !important; color: #92400E !important; border: 1px dashed #F59E0B; }
  .internal-note::before { content: '🔒 Nota interna (invisível ao cliente): '; font-weight: 700; }
  .attach { display: inline-block; margin: 6px 4px 0 0; }
  .attach img { max-width: 150px; max-height: 150px; border-radius: 6px; }
  .sidebar-info { display: flex; flex-direction: column; gap: 12px; }
  .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed var(--border); font-size: 12px; }
  .info-row:last-child { border-bottom: 0; }
  .info-row .l { color: var(--t3); }
  .info-row .v { color: var(--t1); font-weight: 600; }
  .pill { font-size: 11px; padding: 2px 8px; border-radius: 999px; font-weight: 600; }
  .pill.open { background: rgba(37,99,235,.12); color: #2563EB; }
  .pill.in_progress { background: rgba(180,83,9,.12); color: #B45309; }
  .pill.waiting_customer { background: rgba(220,38,38,.12); color: #DC2626; }
  .pill.resolved { background: rgba(5,150,105,.12); color: #059669; }
  .pill.closed { background: rgba(100,116,139,.12); color: #64748B; }
  .pill.p-baixa { background: rgba(5,150,105,.12); color: #059669; }
  .pill.p-normal { background: rgba(37,99,235,.12); color: #2563EB; }
  .pill.p-alta { background: rgba(180,83,9,.12); color: #B45309; }
  .pill.p-urgente { background: rgba(220,38,38,.18); color: #DC2626; }
</style>
@endpush

@section('content')

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any()) <div class="alert alert-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div> @endif

<div style="margin-bottom:12px;">
  <a href="{{ route('superadmin.tickets.index') }}" style="color:var(--t3);font-size:13px;text-decoration:none;">← Voltar aos tickets</a>
</div>

<div class="conv-grid">

  <div>
    <div class="card">
      <div class="card-h">
        <h3>💬 Conversa</h3>
        <span class="card-sub">{{ count($messages) }} mensagem(ns)</span>
      </div>
      <div class="card-b">
        <div class="messages">
          @foreach($messages as $m)
            <div class="msg {{ $m->from_type }}">
              <div style="max-width:75%;">
                <div class="msg-bubble {{ $m->is_internal_note ? 'internal-note' : '' }}">{{ $m->body }}</div>
                @if(count($m->attachments))
                  <div style="margin-top:6px;">
                    @foreach($m->attachments as $a)
                      <a href="{{ $a->url }}" target="_blank" class="attach"><img src="{{ $a->url }}" alt=""></a>
                    @endforeach
                  </div>
                @endif
                <div class="msg-meta">
                  {{ $m->from_type === 'customer' ? '👤 ' . ($m->from_name ?? 'Cliente') : '🛠️ ' . ($m->from_name ?? 'Suporte') }}
                  · {{ \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}
                </div>
              </div>
            </div>
          @endforeach
        </div>

        @if($ticket->status !== 'closed')
          <form method="POST" action="{{ route('superadmin.tickets.reply', $ticket->id) }}" enctype="multipart/form-data" style="margin-top:16px;border-top:1px solid var(--border);padding-top:16px;">
            @csrf
            <textarea name="body" required rows="4" class="input" placeholder="Escreva sua resposta..." style="resize:vertical;"></textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:8px;flex-wrap:wrap;">
              <div style="display:flex;gap:12px;align-items:center;">
                <input type="file" name="attachments[]" accept="image/*" multiple style="font-size:12px;">
                <label style="font-size:12px;display:flex;align-items:center;gap:6px;cursor:pointer;">
                  <input type="checkbox" name="internal" value="1">
                  <span>🔒 Nota interna (só admin vê)</span>
                </label>
              </div>
              <button type="submit" class="btn btn-primary">Enviar resposta</button>
            </div>
          </form>
        @else
          <div style="margin-top:16px;text-align:center;padding:20px;background:var(--card2);border-radius:8px;color:var(--t3);">
            Ticket fechado. Reabra para poder responder.
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="sidebar-info">
    <div class="card">
      <div class="card-h"><h3>Informações</h3></div>
      <div class="card-b">
        <div class="info-row"><span class="l">Restaurante</span><span class="v">{{ $ticket->restaurant_name }}</span></div>
        <div class="info-row"><span class="l">Slug</span><span class="v" style="font-family:ui-monospace,monospace;font-size:11px;">{{ $ticket->restaurant_slug }}</span></div>
        <div class="info-row"><span class="l">Aberto por</span><span class="v">{{ $ticket->opened_by_name }}</span></div>
        <div class="info-row"><span class="l">E-mail</span><span class="v" style="font-size:11px;">{{ $ticket->opened_by_email }}</span></div>
        <div class="info-row"><span class="l">Categoria</span><span class="v">{{ $categories[$ticket->category] ?? $ticket->category }}</span></div>
        <div class="info-row"><span class="l">Aberto em</span><span class="v">{{ \Carbon\Carbon::parse($ticket->created_at)->format('d/m/Y H:i') }}</span></div>
        <div class="info-row"><span class="l">Última resposta</span><span class="v">{{ $ticket->last_reply_at ? \Carbon\Carbon::parse($ticket->last_reply_at)->diffForHumans() : '—' }}</span></div>
        <div style="margin-top:10px;">
          <a href="{{ url('/admin/' . $ticket->restaurant_slug) }}" target="_blank" class="btn btn-secondary" style="width:100%;font-size:12px;">🔗 Ver painel do restaurante</a>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-h"><h3>Ações</h3></div>
      <div class="card-b">
        <form method="POST" action="{{ route('superadmin.tickets.status', $ticket->id) }}" style="margin-bottom:12px;">
          @csrf
          <label style="font-size:12px;color:var(--t3);">Status atual: <span class="pill {{ $ticket->status }}">{{ $statuses[$ticket->status] ?? $ticket->status }}</span></label>
          <select name="status" class="input" style="margin-top:6px;">
            @foreach($statuses as $k => $l)
              <option value="{{ $k }}" @selected($ticket->status === $k)>{{ $l }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-secondary" style="width:100%;margin-top:8px;">Atualizar status</button>
        </form>

        <form method="POST" action="{{ route('superadmin.tickets.priority', $ticket->id) }}">
          @csrf
          <label style="font-size:12px;color:var(--t3);">Prioridade atual: <span class="pill p-{{ $ticket->priority }}">{{ $priorities[$ticket->priority] ?? $ticket->priority }}</span></label>
          <select name="priority" class="input" style="margin-top:6px;">
            @foreach($priorities as $k => $l)
              <option value="{{ $k }}" @selected($ticket->priority === $k)>{{ $l }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-secondary" style="width:100%;margin-top:8px;">Atualizar prioridade</button>
        </form>
      </div>
    </div>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const m = document.querySelector('.messages');
  if (m) m.scrollTop = m.scrollHeight;
});
</script>

@endsection
