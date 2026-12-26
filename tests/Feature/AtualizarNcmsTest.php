<?php

namespace Tests\Feature;

use App\Models\Ncm;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtualizarNcmsTest extends TestCase
{
    use RefreshDatabase;

    private string $arquivo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arquivo = tempnam(sys_get_temp_dir(), 'ncms-').'.json';

        Ncm::create(['codigo' => '01012100', 'descricao' => 'Descrição antiga']);
        Ncm::create(['codigo' => '02011000', 'descricao' => 'Saiu da tabela, sem uso']);
        Ncm::create(['codigo' => '03011000', 'descricao' => 'Saiu da tabela, mas produto usa']);
    }

    protected function tearDown(): void
    {
        @unlink($this->arquivo);

        parent::tearDown();
    }

    private function escreverArquivo(mixed $dados): void
    {
        file_put_contents($this->arquivo, is_string($dados) ? $dados : json_encode($dados));
    }

    public function test_atualiza_sem_apagar_produtos_usuarios_nem_relacionamentos(): void
    {
        $usuario = User::factory()->create();
        $produto = Produto::create(['nome' => 'Peixe vivo', 'ncm_codigo' => '03011000']);

        $this->escreverArquivo([
            ['codigo' => '01012100', 'descricao' => 'Descrição nova'],
            ['codigo' => '04011000', 'descricao' => 'Código novo na tabela'],
            // 02011000 e 03011000 saíram da tabela nova.
        ]);

        $this->artisan('ncm:atualizar', ['--arquivo' => $this->arquivo])
            ->expectsOutputToContain('Novos inseridos: 1')
            ->expectsOutputToContain('Descrições atualizadas: 1')
            ->expectsOutputToContain('Removidos (saíram da tabela e nenhum produto usa): 1')
            ->expectsOutputToContain('Mantidos mesmo fora da tabela nova, porque produtos usam: 03011000')
            ->assertExitCode(0);

        // Inseriu o novo, atualizou a descrição no lugar, removeu só o sem uso.
        $this->assertDatabaseHas('ncms', ['codigo' => '04011000']);
        $this->assertDatabaseHas('ncms', ['codigo' => '01012100', 'descricao' => 'Descrição nova']);
        $this->assertDatabaseMissing('ncms', ['codigo' => '02011000']);
        // O código em uso continua, então o produto e o relacionamento ficam.
        $this->assertDatabaseHas('ncms', ['codigo' => '03011000']);
        $this->assertDatabaseHas('produtos', ['id' => $produto->id, 'ncm_codigo' => '03011000']);
        $this->assertSame('03011000', $produto->fresh()->ncm->codigo);
        $this->assertDatabaseHas('users', ['id' => $usuario->id]);
    }

    public function test_aceita_o_json_oficial_bruto_do_siscomex(): void
    {
        $this->escreverArquivo([
            'Data_Ultima_Atualizacao_NCM' => 'Vigente em 26/12/2026',
            'Ato' => 'Resolução Gecex nº 948/2026',
            'Nomenclaturas' => [
                ['Codigo' => '01', 'Descricao' => 'Animais vivos.'],
                ['Codigo' => '0101.21.00', 'Descricao' => '-- Reprodutores de raça pura'],
                ['Codigo' => '0201.10.00', 'Descricao' => 'Carcaças e meias-carcaças'],
                ['Codigo' => '0301.10.00', 'Descricao' => 'Peixes ornamentais vivos'],
            ],
        ]);

        $this->artisan('ncm:atualizar', ['--arquivo' => $this->arquivo])
            ->expectsOutputToContain('Vigente em 26/12/2026 (Resolução Gecex nº 948/2026)')
            ->expectsOutputToContain('Códigos no arquivo: 3')
            ->assertExitCode(0);

        // Capítulo de 2 dígitos não entra; código pontuado é guardado sem pontos.
        $this->assertDatabaseCount('ncms', 3);
        $this->assertDatabaseHas('ncms', [
            'codigo' => '01012100',
            'descricao' => '-- Reprodutores de raça pura',
        ]);
    }

    public function test_dry_run_nao_grava_nada(): void
    {
        $this->escreverArquivo([
            ['codigo' => '04011000', 'descricao' => 'Código novo na tabela'],
        ]);

        $this->artisan('ncm:atualizar', ['--arquivo' => $this->arquivo, '--dry-run' => true])
            ->expectsOutputToContain('[dry-run] Novos inseridos: 1')
            ->assertExitCode(0);

        $this->assertDatabaseCount('ncms', 3);
        $this->assertDatabaseMissing('ncms', ['codigo' => '04011000']);
    }

    public function test_arquivo_invalido_nao_altera_nada(): void
    {
        foreach ([
            'json quebrado' => '{isto não é json',
            'código com letra' => [['codigo' => '0101210A', 'descricao' => 'X']],
            'código curto' => [['codigo' => '0101', 'descricao' => 'X']],
            'descrição vazia' => [['codigo' => '01012100', 'descricao' => '  ']],
            'duplicado' => [
                ['codigo' => '01012100', 'descricao' => 'Um'],
                ['codigo' => '01012100', 'descricao' => 'Dois'],
            ],
            'lista vazia' => [],
        ] as $dados) {
            $this->escreverArquivo($dados);

            $this->artisan('ncm:atualizar', ['--arquivo' => $this->arquivo])
                ->assertExitCode(1);

            $this->assertDatabaseCount('ncms', 3);
            $this->assertDatabaseHas('ncms', [
                'codigo' => '01012100',
                'descricao' => 'Descrição antiga',
            ]);
        }
    }

    public function test_arquivo_inexistente_falha_sem_alterar(): void
    {
        $this->artisan('ncm:atualizar', ['--arquivo' => '/tmp/nao-existe-ncms.json'])
            ->assertExitCode(1);

        $this->assertDatabaseCount('ncms', 3);
    }

    public function test_rodar_duas_vezes_e_idempotente(): void
    {
        $this->escreverArquivo([
            ['codigo' => '01012100', 'descricao' => 'Descrição antiga'],
            ['codigo' => '02011000', 'descricao' => 'Saiu da tabela, sem uso'],
            ['codigo' => '03011000', 'descricao' => 'Saiu da tabela, mas produto usa'],
        ]);

        foreach ([1, 2] as $vez) {
            $this->artisan('ncm:atualizar', ['--arquivo' => $this->arquivo])
                ->expectsOutputToContain('Novos inseridos: 0')
                ->expectsOutputToContain('Descrições atualizadas: 0')
                ->expectsOutputToContain('Total na tabela ncms: 3')
                ->assertExitCode(0);
        }
    }
}
