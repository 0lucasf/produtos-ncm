<?php

namespace App\Http\Controllers;

use App\Models\Ncm;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdutoController extends Controller
{
    public function index(Request $request)
    {
        $produtos = Produto::with('ncm')
            ->when($request->busca, fn ($q, $b) => $q->where('nome', 'like', "%{$b}%")
                ->orWhere('ncm_codigo', 'like', "%{$b}%"))
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        return view('produtos.index', compact('produtos'));
    }

    public function create()
    {
        return view('produtos.form', ['produto' => new Produto]);
    }

    public function store(Request $request)
    {
        Produto::create($this->validar($request));

        return redirect()->route('produtos.index')->with('sucesso', 'Produto cadastrado.');
    }

    public function edit(Produto $produto)
    {
        return view('produtos.form', compact('produto'));
    }

    public function update(Request $request, Produto $produto)
    {
        $produto->update($this->validar($request));

        return redirect()->route('produtos.index')->with('sucesso', 'Produto atualizado.');
    }

    public function destroy(Produto $produto)
    {
        $produto->delete();

        return redirect()->route('produtos.index')->with('sucesso', 'Produto excluído.');
    }

    /** Sugestão/autocomplete de NCM por código ou descrição. */
    public function buscarNcm(Request $request)
    {
        $termo = trim((string) $request->query('q', ''));

        if (mb_strlen($termo) < 2) {
            return response()->json([]);
        }

        $digitos = preg_replace('/\D/', '', $termo);

        $sugestoes = Ncm::query()
            ->when($digitos !== '', fn ($q) => $q->where('codigo', 'like', "{$digitos}%"))
            ->when($digitos === '', fn ($q) => $q->where('descricao', 'like', "%{$termo}%"))
            ->orderBy('codigo')
            ->limit(15)
            ->get(['codigo', 'descricao']);

        return response()->json($sugestoes);
    }

    private function validar(Request $request): array
    {
        // Aceita NCM com ou sem pontuação; guarda só os 8 dígitos.
        $request->merge([
            'ncm_codigo' => preg_replace('/\D/', '', (string) $request->input('ncm_codigo')),
        ]);

        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'ncm_codigo' => ['required', 'digits:8', Rule::exists('ncms', 'codigo')],
        ], [
            'ncm_codigo.exists' => 'NCM não encontrado na tabela da Receita Federal.',
            'ncm_codigo.digits' => 'O NCM deve ter 8 dígitos.',
        ]);
    }
}
