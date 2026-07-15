<?php

namespace App\Http\Controllers;

use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints de suporte usados pelo painel do dono do restaurante.
 * Todos exigem que o usuário logado seja dono do restaurante ({slug}).
 */
class RestaurantSupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    /** Lista os tickets do restaurante. */
    public function index(Request $request, string $slug)
    {
        $this->authorizeOwner($slug);

        $q = DB::table('support_tickets')
            ->where('restaurant_slug', $slug)
            ->orderByDesc('last_reply_at');

        if ($status = $request->get('status')) $q->where('status', $status);
        $tickets = $q->limit(200)->get();

        return response()->json([
            'tickets' => $tickets,
            'unread'  => $this->support->unreadCountForRestaurant($slug),
            'stats'   => [
                'open'       => DB::table('support_tickets')->where('restaurant_slug', $slug)->whereIn('status', ['open', 'in_progress'])->count(),
                'waiting'    => DB::table('support_tickets')->where('restaurant_slug', $slug)->where('status', 'waiting_customer')->count(),
                'resolved'   => DB::table('support_tickets')->where('restaurant_slug', $slug)->where('status', 'resolved')->count(),
                'total'      => DB::table('support_tickets')->where('restaurant_slug', $slug)->count(),
            ],
        ]);
    }

    /** Mostra um ticket com todas as mensagens visíveis para o cliente. */
    public function show(string $slug, int $id)
    {
        $this->authorizeOwner($slug);

        $ticket = DB::table('support_tickets')->where('id', $id)->where('restaurant_slug', $slug)->first();
        if (!$ticket) abort(404);

        $this->support->markReadByCustomer($id);

        $messages = DB::table('support_ticket_messages as m')
            ->leftJoin('users as u', 'u.id', '=', 'm.from_user_id')
            ->where('m.ticket_id', $id)
            ->where('m.is_internal_note', false) // esconde notas internas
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

        return response()->json(['ticket' => $ticket, 'messages' => $messages]);
    }

    /** Cria um novo ticket. */
    public function store(Request $request, string $slug)
    {
        $this->authorizeOwner($slug);

        $data = $request->validate([
            'subject'  => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'in:financeiro,tecnico,duvida,sugestao'],
            'priority' => ['nullable', 'string', 'in:baixa,normal,alta,urgente'],
            'body'     => ['required', 'string', 'min:5'],
            'attachments.*' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $id = $this->support->createTicket($slug, Auth::id(), $data, $request->file('attachments', []));

        return response()->json(['ok' => true, 'ticket_id' => $id]);
    }

    /** Envia uma nova mensagem em um ticket existente. */
    public function reply(Request $request, string $slug, int $id)
    {
        $this->authorizeOwner($slug);

        $ticket = DB::table('support_tickets')->where('id', $id)->where('restaurant_slug', $slug)->first();
        if (!$ticket) abort(404);
        if (in_array($ticket->status, ['closed'])) {
            return response()->json(['ok' => false, 'error' => 'Este ticket foi fechado.'], 400);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:5000'],
            'attachments.*' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $this->support->addMessage($id, Auth::id(), 'customer', $data['body'], $request->file('attachments', []));

        return response()->json(['ok' => true]);
    }

    /** Cliente marca ticket como resolvido/reabre. */
    public function changeStatus(Request $request, string $slug, int $id)
    {
        $this->authorizeOwner($slug);
        $ticket = DB::table('support_tickets')->where('id', $id)->where('restaurant_slug', $slug)->first();
        if (!$ticket) abort(404);

        $data = $request->validate([
            'status' => ['required', 'in:resolved,open'], // cliente só pode resolver ou reabrir
        ]);

        $this->support->changeStatus($id, $data['status']);
        return response()->json(['ok' => true]);
    }

    private function authorizeOwner(string $slug): void
    {
        $user = Auth::user();
        if (!$user || $user->restaurant_slug !== $slug) abort(403);
    }
}
