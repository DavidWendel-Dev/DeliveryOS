<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Camada de negócios do sistema de suporte / tickets.
 * Cria tickets, mensagens, controla status e contadores de não lidos.
 */
class SupportService
{
    public const CATEGORIES = [
        'financeiro' => 'Financeiro',
        'tecnico'    => 'Técnico',
        'duvida'     => 'Dúvidas',
        'sugestao'   => 'Sugestões',
    ];

    public const PRIORITIES = [
        'baixa'   => 'Baixa',
        'normal'  => 'Normal',
        'alta'    => 'Alta',
        'urgente' => 'Urgente',
    ];

    public const STATUSES = [
        'open'              => 'Aberto',
        'in_progress'       => 'Em andamento',
        'waiting_customer'  => 'Aguardando cliente',
        'resolved'          => 'Resolvido',
        'closed'            => 'Fechado',
    ];

    /**
     * Cria um ticket + primeira mensagem. Retorna id do ticket.
     */
    public function createTicket(string $slug, int $userId, array $data, array $files = []): int
    {
        return DB::transaction(function () use ($slug, $userId, $data, $files) {
            $ticketId = DB::table('support_tickets')->insertGetId([
                'restaurant_slug'    => $slug,
                'opened_by_user_id'  => $userId,
                'subject'            => $data['subject'],
                'category'           => $data['category'],
                'priority'           => $data['priority'] ?? 'normal',
                'status'             => 'open',
                'last_reply_at'      => now(),
                'last_reply_from'    => 'customer',
                'unread_by_admin'    => 1,
                'unread_by_customer' => 0,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            $messageId = DB::table('support_ticket_messages')->insertGetId([
                'ticket_id'        => $ticketId,
                'from_type'        => 'customer',
                'from_user_id'     => $userId,
                'body'             => $data['body'],
                'is_internal_note' => false,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            $this->saveAttachments($messageId, $ticketId, $files);

            return $ticketId;
        });
    }

    /**
     * Adiciona uma resposta a um ticket existente.
     *
     * @param  string  $fromType  customer|admin
     */
    public function addMessage(int $ticketId, int $userId, string $fromType, string $body, array $files = [], bool $internalNote = false): int
    {
        return DB::transaction(function () use ($ticketId, $userId, $fromType, $body, $files, $internalNote) {
            $messageId = DB::table('support_ticket_messages')->insertGetId([
                'ticket_id'        => $ticketId,
                'from_type'        => $fromType,
                'from_user_id'     => $userId,
                'body'             => $body,
                'is_internal_note' => $internalNote,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            $this->saveAttachments($messageId, $ticketId, $files);

            // Nota interna não muda contadores nem status
            if ($internalNote) return $messageId;

            $update = [
                'last_reply_at'   => now(),
                'last_reply_from' => $fromType,
                'updated_at'      => now(),
            ];

            if ($fromType === 'customer') {
                $update['unread_by_admin'] = DB::raw('unread_by_admin + 1');
                if ($this->getStatus($ticketId) === 'waiting_customer') {
                    $update['status'] = 'in_progress';
                }
            } else { // admin
                $update['unread_by_customer'] = DB::raw('unread_by_customer + 1');
                if ($this->getStatus($ticketId) === 'open') {
                    $update['status'] = 'in_progress';
                }
            }

            DB::table('support_tickets')->where('id', $ticketId)->update($update);

            return $messageId;
        });
    }

    /**
     * Muda status do ticket.
     */
    public function changeStatus(int $ticketId, string $newStatus, ?int $adminId = null): void
    {
        $update = ['status' => $newStatus, 'updated_at' => now()];
        if ($newStatus === 'resolved' || $newStatus === 'closed') {
            $update['closed_at'] = now();
        }
        if ($adminId) $update['assigned_admin_id'] = $adminId;
        DB::table('support_tickets')->where('id', $ticketId)->update($update);
    }

    public function changePriority(int $ticketId, string $priority): void
    {
        DB::table('support_tickets')->where('id', $ticketId)->update([
            'priority'   => $priority,
            'updated_at' => now(),
        ]);
    }

    /**
     * Marca o ticket como lido pelo admin.
     */
    public function markReadByAdmin(int $ticketId): void
    {
        DB::table('support_tickets')->where('id', $ticketId)->update([
            'unread_by_admin' => 0,
            'updated_at' => now(),
        ]);
    }

    /**
     * Marca o ticket como lido pelo cliente.
     */
    public function markReadByCustomer(int $ticketId): void
    {
        DB::table('support_tickets')->where('id', $ticketId)->update([
            'unread_by_customer' => 0,
            'updated_at' => now(),
        ]);
    }

    /**
     * Total de tickets com mensagens não lidas pelo admin.
     */
    public function unreadCountForAdmin(): int
    {
        return (int) DB::table('support_tickets')->where('unread_by_admin', '>', 0)->count();
    }

    /**
     * Total de tickets com mensagens não lidas pelo cliente do restaurante.
     */
    public function unreadCountForRestaurant(string $slug): int
    {
        return (int) DB::table('support_tickets')
            ->where('restaurant_slug', $slug)
            ->where('unread_by_customer', '>', 0)
            ->count();
    }

    private function getStatus(int $ticketId): ?string
    {
        return DB::table('support_tickets')->where('id', $ticketId)->value('status');
    }

    /**
     * @param  UploadedFile[]  $files
     */
    private function saveAttachments(int $messageId, int $ticketId, array $files): void
    {
        if (empty($files)) return;
        $rows = [];
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile || !$file->isValid()) continue;
            if ($file->getSize() > 5 * 1024 * 1024) continue; // 5MB
            $mime = $file->getMimeType();
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'])) continue;

            $stored = $file->store("tickets/{$ticketId}", 'public');
            $rows[] = [
                'message_id' => $messageId,
                'filename'   => $file->getClientOriginalName(),
                'path'       => $stored,
                'size'       => $file->getSize(),
                'mime'       => $mime,
                'created_at' => now(),
            ];
        }
        if ($rows) DB::table('support_ticket_attachments')->insert($rows);
    }
}
