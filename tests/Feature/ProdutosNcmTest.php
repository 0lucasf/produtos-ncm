<?php

namespace Tests\Feature;

use App\Models\Ncm;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdutosNcmTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create();

        Ncm::create(['codigo' => '01012100', 'descricao' => 'Cavalos reprodutores de raça pura']);
        Ncm::create(['codigo' => '02011000', 'descricao' => 'Carcaças e meias-carcaças de bovino, frescas ou refrigeradas']);
    }

    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        $this->get(route('produtos.index'))->assertRedirect(route('login'));
    }

    public function test_login_com_credenciais_corretas(): void
    {
        $this->post(route('login'), [
            'email' => $this->usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('produtos.index'));

        $this->assertAuthenticatedAs($this->usuario);
    }

    public function test_login_com_senha_errada_e_recusado(): void
    {
        $this->post(route('login'), [
            'email' => $this->usuario->email,
            'password' => 'senha-errada',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cadastra_produto_com_ncm_pontuado_e_guarda_so_os_digitos(): void
    {
        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => 'Cavalo reprodutor',
                'ncm_codigo' => '0101.21.00',
            ])
            ->assertRedirect(route('produtos.index'));

        $this->assertDatabaseHas('produtos', [
            'nome' => 'Cavalo reprodutor',
            'ncm_codigo' => '01012100',
        ]);
    }

    public function test_recusa_ncm_que_nao_existe_na_tabela(): void
    {
        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => 'Produto qualquer',
                'ncm_codigo' => '99999999',
            ])
            ->assertSessionHasErrors('ncm_codigo');

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_recusa_ncm_sem_oito_digitos(): void
    {
        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => 'Produto qualquer',
                'ncm_codigo' => '0101',
            ])
            ->assertSessionHasErrors('ncm_codigo');

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_cadastra_produto_com_ncm_sem_pontuacao(): void
    {
        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => 'Cavalo reprodutor',
                'ncm_codigo' => '01012100',
            ])
            ->assertRedirect(route('produtos.index'));

        $this->assertDatabaseHas('produtos', [
            'nome' => 'Cavalo reprodutor',
            'ncm_codigo' => '01012100',
        ]);
    }

    public function test_recusa_ncm_com_letras(): void
    {
        foreach (['ABC01012100XYZ', '0101210A', '0101.21.0A', '01012100a'] as $codigo) {
            $this->actingAs($this->usuario)
                ->post(route('produtos.store'), [
                    'nome' => 'Produto qualquer',
                    'ncm_codigo' => $codigo,
                ])
                ->assertSessionHasErrors('ncm_codigo');
        }

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_recusa_ncm_em_formato_malformado(): void
    {
        foreach (['0101-21-00', '0101 21 00', '0101.2100', '0101..21.00', '010121000', ''] as $codigo) {
            $this->actingAs($this->usuario)
                ->post(route('produtos.store'), [
                    'nome' => 'Produto qualquer',
                    'ncm_codigo' => $codigo,
                ])
                ->assertSessionHasErrors('ncm_codigo');
        }

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_entrada_malformada_nao_gera_erro_500(): void
    {
        // Array no lugar de string: validação recusa, sem erro interno.
        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => 'Produto qualquer',
                'ncm_codigo' => ['01012100'],
            ])
            ->assertSessionHasErrors('ncm_codigo');

        $this->actingAs($this->usuario)
            ->post(route('produtos.store'), [
                'nome' => ['Produto qualquer'],
                'ncm_codigo' => '01012100',
            ])
            ->assertSessionHasErrors('nome');

        $this->actingAs($this->usuario)
            ->postJson(route('produtos.store'), [
                'nome' => 'Produto qualquer',
                'ncm_codigo' => ['01012100'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ncm_codigo');

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_recusa_edicao_com_ncm_com_letras_e_mantem_produto(): void
    {
        $produto = Produto::create(['nome' => 'Nome antigo', 'ncm_codigo' => '01012100']);

        $this->actingAs($this->usuario)
            ->put(route('produtos.update', $produto), [
                'nome' => 'Nome novo',
                'ncm_codigo' => '02011000X',
            ])
            ->assertSessionHasErrors('ncm_codigo');

        $this->assertDatabaseHas('produtos', [
            'id' => $produto->id,
            'nome' => 'Nome antigo',
            'ncm_codigo' => '01012100',
        ]);
    }

    public function test_busca_malformada_nao_gera_erro_500(): void
    {
        $this->actingAs($this->usuario)
            ->get('/ncm/buscar?q[]=0101')
            ->assertUnprocessable();

        $this->actingAs($this->usuario)
            ->get('/produtos?busca[]=x')
            ->assertOk();
    }

    public function test_edita_e_exclui_produto(): void
    {
        $produto = Produto::create(['nome' => 'Nome antigo', 'ncm_codigo' => '01012100']);

        $this->actingAs($this->usuario)
            ->put(route('produtos.update', $produto), [
                'nome' => 'Nome novo',
                'ncm_codigo' => '0201.10.00',
            ])
            ->assertRedirect(route('produtos.index'));

        $this->assertDatabaseHas('produtos', [
            'id' => $produto->id,
            'nome' => 'Nome novo',
            'ncm_codigo' => '02011000',
        ]);

        $this->actingAs($this->usuario)
            ->delete(route('produtos.destroy', $produto))
            ->assertRedirect(route('produtos.index'));

        $this->assertDatabaseMissing('produtos', ['id' => $produto->id]);
    }

    public function test_sugestao_de_ncm_por_codigo_e_por_descricao(): void
    {
        $this->actingAs($this->usuario)
            ->getJson(route('ncm.buscar', ['q' => '0101']))
            ->assertOk()
            ->assertJsonFragment(['codigo' => '01012100']);

        $this->actingAs($this->usuario)
            ->getJson(route('ncm.buscar', ['q' => 'bovino']))
            ->assertOk()
            ->assertJsonFragment(['codigo' => '02011000']);
    }

    public function test_sugestao_de_ncm_com_termo_curto_retorna_vazio(): void
    {
        $this->actingAs($this->usuario)
            ->getJson(route('ncm.buscar', ['q' => '0']))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_busca_no_painel_filtra_por_nome(): void
    {
        Produto::create(['nome' => 'Cavalo reprodutor', 'ncm_codigo' => '01012100']);
        Produto::create(['nome' => 'Carne bovina', 'ncm_codigo' => '02011000']);

        $this->actingAs($this->usuario)
            ->get(route('produtos.index', ['busca' => 'Cavalo']))
            ->assertOk()
            ->assertSee('Cavalo reprodutor')
            ->assertDontSee('Carne bovina');
    }

    public function test_busca_e_sugestao_sem_acento_e_sem_curinga(): void
    {
        Ncm::create(['codigo' => '09012100', 'descricao' => 'Café torrado, não descafeinado']);
        Produto::create(['nome' => 'Café torrado 500g', 'ncm_codigo' => '09012100']);
        Produto::create(['nome' => 'Carne bovina', 'ncm_codigo' => '02011000']);

        // Painel: "cafe" sem acento encontra "Café"; "%" não lista tudo.
        $this->actingAs($this->usuario)
            ->get(route('produtos.index', ['busca' => 'cafe']))
            ->assertOk()->assertSee('Café torrado 500g')->assertDontSee('Carne bovina');
        $this->actingAs($this->usuario)
            ->get(route('produtos.index', ['busca' => '%']))
            ->assertOk()->assertDontSee('Café torrado 500g');

        // Sugestão: descrição sem acento; "%%" não devolve a tabela.
        $this->actingAs($this->usuario)
            ->getJson(route('ncm.buscar', ['q' => 'cafe torrado']))
            ->assertOk()->assertJsonFragment(['codigo' => '09012100']);
        $this->actingAs($this->usuario)
            ->getJson(route('ncm.buscar', ['q' => '%%']))
            ->assertOk()->assertExactJson([]);
    }
}
