<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas_fiscais', function (Blueprint $table): void {
            $table->id();
            $table->uuid('pedido_id')->nullable()->index();
            $table->unsignedBigInteger('restaurante_id')->nullable()->index();
            $table->string('tipo_documento', 10)->default('nfce')->index();
            $table->string('ref')->unique();
            $table->string('status')->default('pendente')->index();
            $table->string('chave_nfe', 60)->nullable()->index();
            $table->string('numero', 30)->nullable();
            $table->string('serie', 30)->nullable();
            $table->longText('xml')->nullable();
            $table->text('pdf_url')->nullable();
            $table->text('qrcode_url')->nullable();
            $table->json('request_json')->nullable();
            $table->json('response_json')->nullable();
            $table->timestamps();

            $table->index(['restaurante_id', 'created_at']);
            $table->index(['pedido_id', 'tipo_documento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_fiscais');
    }
};
