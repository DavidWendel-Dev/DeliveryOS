<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurant_payment_accounts')) {
            Schema::create('restaurant_payment_accounts', function (Blueprint $table): void {
                $table->id();
                $table->string('restaurant_slug')->index();
                $table->string('provider', 40);
                $table->string('status', 30)->default('disconnected');
                $table->string('auth_type', 20)->default('oauth');
                $table->string('external_account_id')->nullable();
                $table->string('external_account_email')->nullable();
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->text('scope')->nullable();
                $table->timestamp('token_expires_at')->nullable();
                $table->json('metadata')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('connected_at')->nullable();
                $table->timestamp('disconnected_at')->nullable();
                $table->timestamps();

                $table->unique(['restaurant_slug', 'provider'], 'restaurant_payment_accounts_unique_provider');
            });
        }

        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table): void {
                $table->id();
                $table->string('restaurant_slug')->index();
                $table->string('order_id')->index();
                $table->string('provider', 40);
                $table->string('status', 40)->default('pending');
                $table->string('external_id')->nullable()->index();
                $table->decimal('amount', 12, 2)->default(0);
                $table->char('currency', 3)->default('BRL');
                $table->json('request_json')->nullable();
                $table->json('response_json')->nullable();
                $table->timestamps();

                $table->index(['restaurant_slug', 'provider', 'created_at'], 'payment_transactions_lookup_idx');
            });
        }

        if (! Schema::hasTable('payment_webhook_events')) {
            Schema::create('payment_webhook_events', function (Blueprint $table): void {
                $table->id();
                $table->string('provider', 40)->index();
                $table->string('event_id')->index();
                $table->string('restaurant_slug')->nullable()->index();
                $table->string('event_type', 120)->nullable();
                $table->boolean('processed')->default(false);
                $table->timestamp('processed_at')->nullable();
                $table->json('payload_json')->nullable();
                $table->timestamps();

                $table->unique(['provider', 'event_id'], 'payment_webhook_events_unique_provider_event');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('restaurant_payment_accounts');
    }
};
