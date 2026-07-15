<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adiciona campos ao `orders` para operação do PDV profissional:
 * - manual_discount / manual_discount_reason: desconto aplicado pelo dono
 * - cash_session_id: vincula venda à sessão de caixa aberta
 * - sold_by_user_id / sold_by_name / sold_by_role: quem realizou a venda
 * - bill_number: número da comanda física (modo comanda numerada)
 * - receipt_channel: modo do PDV (mesa|balcao|delivery|comanda|qr)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'manual_discount')) {
                $table->decimal('manual_discount', 12, 2)->default(0)->after('coupon_discount');
            }
            if (! Schema::hasColumn('orders', 'manual_discount_reason')) {
                $table->string('manual_discount_reason', 200)->nullable()->after('manual_discount');
            }
            if (! Schema::hasColumn('orders', 'cash_session_id')) {
                $table->unsignedBigInteger('cash_session_id')->nullable()->index()->after('table_label');
            }
            if (! Schema::hasColumn('orders', 'sold_by_user_id')) {
                $table->unsignedBigInteger('sold_by_user_id')->nullable()->after('cash_session_id');
            }
            if (! Schema::hasColumn('orders', 'sold_by_name')) {
                $table->string('sold_by_name', 120)->nullable()->after('sold_by_user_id');
            }
            if (! Schema::hasColumn('orders', 'sold_by_role')) {
                $table->string('sold_by_role', 30)->nullable()->after('sold_by_name');
            }
            if (! Schema::hasColumn('orders', 'bill_number')) {
                $table->string('bill_number', 30)->nullable()->index()->after('sold_by_role');
            }
            if (! Schema::hasColumn('orders', 'receipt_channel')) {
                // mesa | balcao | delivery | comanda_numerada | qr_mesa | loja_online
                $table->string('receipt_channel', 30)->nullable()->after('bill_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['manual_discount','manual_discount_reason','cash_session_id','sold_by_user_id','sold_by_name','sold_by_role','bill_number','receipt_channel'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
