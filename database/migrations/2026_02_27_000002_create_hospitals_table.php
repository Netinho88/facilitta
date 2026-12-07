<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHospitalsTable extends Migration
{
    public function up()
    {
        Schema::create('hospitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nome_oficial');
            $table->enum('tipo', ['publico', 'privado', 'clinica', 'banco_sangue']);
            $table->string('nif', 30)->unique();
            $table->string('licenca_path');
            $table->string('email_institucional');
            $table->string('telefone_institucional', 30);
            $table->string('provincia');
            $table->string('municipio');
            $table->string('bairro')->nullable();
            $table->string('endereco');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('horario_funcionamento')->nullable();
            $table->boolean('atendimento_24h')->default(false);
            $table->boolean('aceita_seguro')->default(false);
            $table->text('descricao_institucional')->nullable();
            $table->string('foto_capa')->nullable();
            $table->string('logotipo')->nullable();
            $table->enum('status', ['pendente', 'aprovado', 'rejeitado'])->default('pendente');
            $table->timestamp('verificado_em')->nullable();
            $table->foreignId('aprovado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('hospitals');
    }
}
