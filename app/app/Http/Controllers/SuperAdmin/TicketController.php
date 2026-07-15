<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    /** Lista tickets com filtros e KPIs. */
    public function index(Request $request)
    {
        $q = DB::table('support_tickets as t')
            ->leftJoin('restaurants as r', 'r.slug', '=', 't.restaurant_slug')
            ->leftJoin('users as u', 'u.id', '=', 't.opened_by_user_id')
            ->select('t.*', 'r.name as restaurant_name', 'u.name as opened_by_name', 'u.email as opened_by_email')
            ->orderByDesc('t.last_reply_at');

        if ($s = $request->get('status'))    $q->where('t.status', $s);
        if ($c = $request->get('category'))  $q->where('t.category', $c);
        if ($p = $request->get('priority'))  $q->where('t.priority', $p);
        if ($rq = $request->get('restaurant')) $q->where('t.restaurant_slug', 'like', "%{$rq}%");
        if ($sq = $request->get('search'))   $q->where('t.subject', 'like', "%{$sq}%");
        // Padrão: mostrar só abertos/em progresso
        if (!$request->hasAny(['status', 'category', 'priority', 'restaurant', 'search'])) {
            $q->whereIn('t.status', ['open', 'in_progress', 'waiting_customer']);
        }

        $tickets = $q->paginate(30)->withQueryString();

        $stats = [
            'open'         => DB::table('support_tickets')->whereIn('status', ['open', 'in_progress'])->count(),
            'awaiting'     => DB::table('support_tickets')->where('unread_by_admin', '>', 0)->count(),
            'resolved_today' => DB::table('support_tickets')->where('status', 'resolved')->whereDate('closed_at', today())->count(),
            'urgent'       => DB::table('support_tickets')->where('priority', 'urgente')->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        return view('superadmin.tickets.index', [
            'tickets'   => $tickets,
            'stats'     => $stats,
            'categories'=> SupportService::CATEGORIES,
            'priorities'=> SupportService::PRIORITIES,
            'statuses'  => SupportService::STATUSES,
        ]);
    }

    /** Exibe um ticket com conversa completa e notas internas. */
    public function show(int $id)
    {
        $ticket = DB::table('support_tickets as t')
            ->leftJoin('restaurants as r', 'r.slug', '=', 't.restaurant_slug')
            ->leftJoin('users as u', 'u.id', '=', 't.opened_by_user_id')
            ->where('t.id', $id)
            ->select('t.*', 'r.name as restaurant_name', 'u.name as opened_by_name', 'u.email as opened_by_email')
            ->first();
        if (!$ticket) abort(404);

        // Marca como lido pelo admin ao abrir
        $this->support->markReadByAdmin($id);

        $messages = DB::table('support_ticket_messages as m')
            ->leftJoin('users as u', 'u.id', '=', 'm.from_user_id')
            ->where('m.ticket_id', $id)
            ->orderBy('m.created_at')
            ->select('m.*', 'u.name as from_name')
            ->get();

        $attachmentsByMsg = DB::table('support_ticket_attachments')
            ->whereIn('message_id', $messages->pluck('id'))
            ->get()
            ->groupBy('message_id');

        foreach ($messages as $msg) {
            $msg->attachments = ($attachmentsByMsg[$msg->id] ?? collect())->map(function ($a) {
                $a->url = asset('storage/' . $a->path);
                return $a;
            })->values();
        }

        return view('superadmin.tickets.show', [
            'ticket'   => $ticket,
            'messages' => $messages,
            'categories'=> SupportService::CATEGORIES,
            'priorities'=> SupportService::PRIORITIES,
            'statuses'  => SupportService::STATUSES,
        ]);
    }

    /** Super admin responde ao ticket. */
    public function reply(Request $request, int $id)
    {
        $data = $request->validate([
            'body'      => ['required', 'string', 'min:1', 'max:5000'],
            'internal'  => ['nullable'],
            'attachments.*' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $this->support->addMessage($id, Auth::id(), 'admin', $data['body'], $request->file('attachments', []), $request->boolean('internal'));

        return back()->with('success', $request->boolean('internal') ? 'Nota interna adicionada.' : 'Resposta enviada!');
    }

    public function changeStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,waiting_customer,resolved,closed'],
        ]);
        $this->support->changeStatus($id, $data['status'], Auth::id());
        return back()->with('success', 'Status atualizado.');
    }

    public function changePriority(Request $request, int $id)
    {
        $data = $request->validate([
            'priority' => ['required', 'in:baixa,normal,alta,urgente'],
        ]);
        $this->support->changePriority($id, $data['priority']);
        return back()->with('success', 'Prioridade atualizada.');
    }
}
