<?php

use App\Support\BuscaSemAcento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Texto normalizado (sem acento, minúsculas) para a busca e a
        // sugestão encontrarem "Café"/"Açúcar" digitando "cafe"/"acucar".
        // Mantido pelos mutators dos models; aqui preenchemos o que já
        // existe (a tabela ncms tem mais de 10 mil linhas, vai em lotes).
        Schema::table('produtos', function (Blueprint $table) {
            $table->string('nome_busca')->nullable()->index();
        });
        Schema::table('ncms', function (Blueprint $table) {
            $table->string('descricao_busca')->nullable()->index();
        });

        // Uma transação só: sem ela, cada update das 10 mil linhas é um
        // fsync separado no SQLite e a migration demora minutos.
        DB::transaction(function () {
            DB::table('produtos')->orderBy('id')->chunkById(500, function ($produtos) {
                foreach ($produtos as $produto) {
                    DB::table('produtos')->where('id', $produto->id)
                        ->update(['nome_busca' => BuscaSemAcento::normalizar($produto->nome)]);
                }
            });
            DB::table('ncms')->orderBy('id')->chunkById(1000, function ($ncms) {
                foreach ($ncms as $ncm) {
                    DB::table('ncms')->where('id', $ncm->id)
                        ->update(['descricao_busca' => BuscaSemAcento::normalizar($ncm->descricao)]);
                }
            });
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropIndex(['nome_busca']);
            $table->dropColumn('nome_busca');
        });
        Schema::table('ncms', function (Blueprint $table) {
            $table->dropIndex(['descricao_busca']);
            $table->dropColumn('descricao_busca');
        });
    }
};
