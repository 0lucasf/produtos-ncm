<?php

namespace Database\Seeders;

use App\Models\Produto;
use App\Models\User;
use App\Support\BuscaSemAcento;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuário único de acesso (sem CRUD de usuário).
        User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            ['name' => 'Admin', 'password' => Hash::make('admin123')]
        );

        // NCMs da base oficial da Receita Federal / Portal Único Siscomex,
        // baixados de:
        // https://portalunico.siscomex.gov.br/classif/api/publico/nomenclatura/download/json
        // (arquivo já filtrado com os códigos de 8 dígitos em database/seeders/ncms.json)
        $ncms = json_decode(file_get_contents(database_path('seeders/ncms.json')), true);

        foreach (array_chunk($ncms, 500) as $lote) {
            DB::table('ncms')->insertOrIgnore(array_map(fn ($ncm) => [
                'codigo' => $ncm['codigo'],
                'descricao' => $ncm['descricao'],
                'descricao_busca' => BuscaSemAcento::normalizar($ncm['descricao']),
            ], $lote));
        }

        $this->command->info('NCMs importados: '.DB::table('ncms')->count());

        // Produtos de exemplo
        foreach ([
            ['nome' => 'Café torrado e moído 500g', 'ncm_codigo' => '09012100'],
            ['nome' => 'Açúcar refinado 1kg', 'ncm_codigo' => '17019900'],
            ['nome' => 'Camiseta de algodão', 'ncm_codigo' => '61091000'],
        ] as $produto) {
            if (DB::table('ncms')->where('codigo', $produto['ncm_codigo'])->exists()) {
                Produto::firstOrCreate(['nome' => $produto['nome']], $produto);
            }
        }
    }
}
