<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tickets de suporte
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->string('restaurant_slug', 100)->index();
            $t->unsignedBigInteger('opened_by_user_id');
            $t->string('subject', 200);
            $t->string('category', 20)->default('duvida');  // financeiro|tecnico|duvida|sugestao
            $t->string('priority', 10)->default('normal');  // baixa|normal|alta|urgente
            $t->string('status', 20)->default('open');      // open|in_progress|waiting_customer|resolved|closed
            $t->unsignedBigInteger('assigned_admin_id')->nullable();
            $t->timestamp('last_reply_at')->nullable();
            $t->string('last_reply_from', 10)->nullable();  // customer|admin
            $t->unsignedSmallInteger('unread_by_admin')->default(1);
            $t->unsignedSmallInteger('unread_by_customer')->default(0);
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();

            $t->index(['status', 'last_reply_at']);
            $t->index('category');
            $t->index('priority');
            $t->foreign('opened_by_user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // Mensagens da conversa
        Schema::create('support_ticket_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $t->string('from_type', 10); // customer|admin
            $t->unsignedBigInteger('from_user_id');
            $t->text('body');
            $t->boolean('is_internal_note')->default(false); // só visível para super admins
            $t->timestamps();
            $t->index(['ticket_id', 'created_at']);
        });

        // Anexos das mensagens (imagens/prints)
        Schema::create('support_ticket_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained('support_ticket_messages')->cascadeOnDelete();
            $t->string('filename', 255);
            $t->string('path', 500);
            $t->unsignedInteger('size')->default(0);
            $t->string('mime', 100)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_attachments');
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
    }
};
