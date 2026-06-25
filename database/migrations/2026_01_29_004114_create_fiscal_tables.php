<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFiscalTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Tabela de Tributos (CBS, IBS, PIS, COFINS)
        Schema::create('tributos', function (Blueprint $table) {
            $table->id();
            $table->string('nome'); // Ex: CBS, IBS
            $table->string('codigo')->unique(); // Ex: cbs, ibs
            $table->string('descricao')->nullable();
            $table->enum('tipo_competencia', ['federal', 'estadual', 'municipal']);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        // 2. Regras Tributárias (Configurações de alíquotas e condições)
        Schema::create('regras_tributarias', function (Blueprint $table) {
            $table->id();
            $table->integer('business_id')->unsigned(); // Referência ao tenant
            $table->string('nome'); // Ex: "Regra Padrão CBS - 2026"
            $table->unsignedBigInteger('tributo_id');
            
            $table->decimal('aliquota', 10, 4); // Ex: 26.5000
            $table->string('cst')->nullable(); // Código da Situação Tributária
            $table->string('codigo_beneficio')->nullable(); // Para exceções
            
            $table->date('vigencia_inicio');
            $table->date('vigencia_fim')->nullable();
            
            $table->json('condicoes')->nullable(); // JSON para regras complexas (estado destino, tipo cliente)
            $table->boolean('is_padrao')->default(false); // Se é a regra default para o tributo
            
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tributo_id')->references('id')->on('tributos')->onDelete('cascade');
            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });

        // 3. Vínculo Produto <-> Regra (Personalização por produto)
        Schema::create('produtos_tributacao', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id')->unsigned();
            $table->unsignedBigInteger('regra_tributaria_id');
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('regra_tributaria_id')->references('id')->on('regras_tributarias')->onDelete('cascade');
        });

        // 4. Logs Fiscais para Auditoria
        Schema::create('logs_fiscais', function (Blueprint $table) {
            $table->id();
            $table->integer('business_id')->unsigned();
            $table->string('origem'); // Ex: 'emissao_nfe', 'calculo_carrinho'
            $table->string('referencia_tipo')->nullable(); // Ex: 'transaction', 'product'
            $table->integer('referencia_id')->nullable();
            
            $table->longText('payload_entrada')->nullable(); // JSON payload
            $table->longText('payload_saida')->nullable(); // JSON result
            
            $table->string('status'); // 'sucesso', 'erro'
            $table->text('mensagem_erro')->nullable();
            
            $table->integer('created_by')->unsigned()->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });
        
        // Seed inicial dos tributos da Reforma Tributária
        DB::table('tributos')->insert([
            ['nome' => 'Contribuição sobre Bens e Serviços', 'codigo' => 'cbs', 'tipo_competencia' => 'federal', 'created_at' => now(), 'updated_at' => now()],
            ['nome' => 'Imposto sobre Bens e Serviços', 'codigo' => 'ibs', 'tipo_competencia' => 'estadual', 'created_at' => now(), 'updated_at' => now()], // IBS é compartilhado, mas tecnicamente sub-nacional
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('logs_fiscais');
        Schema::dropIfExists('produtos_tributacao');
        Schema::dropIfExists('regras_tributarias');
        Schema::dropIfExists('tributos');
    }
}
