<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_intents')) {
            Schema::create('payment_intents', function (Blueprint $table): void {
                $table->char('id', 36)->primary();
                $table->string('restaurant_slug')->index();
                $table->char('order_id', 36)->index();
                $table->string('provider', 40); // pix_manual, mercadopago, stripe, mock
                $table->string('status', 30)->default('pending')->index(); // pending, paid, cancelled, expired, failed
                $table->decimal('amount', 10, 2);
                $table->string('currency', 3)->default('BRL');
                $table->string('external_id', 120)->nullable()->index();
                $table->text('qr_code')->nullable();
                $table->text('qr_code_image')->nullable();
                $table->text('checkout_url')->nullable();
                $table->json('payload')->nullable();
                $table->json('provider_response')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('evolution_inbound_logs')) {
            Schema::create('evolution_inbound_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('restaurant_slug')->nullable()->index();
                $table->string('instance_name')->nullable()->index();
                $table->string('remote_jid', 120)->nullable();
                $table->string('message_id', 120)->nullable()->index();
                $table->text('message_text')->nullable();
                $table->json('raw_payload')->nullable();
                $table->string('parse_status', 30)->default('received')->index();
                $table->string('ignore_reason', 80)->nullable();
                $table->unsignedBigInteger('matched_flow_id')->nullable();
                $table->unsignedBigInteger('review_id')->nullable();
                $table->string('final_status', 30)->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evolution_inbound_logs');
        Schema::dropIfExists('payment_intents');
    }
};
