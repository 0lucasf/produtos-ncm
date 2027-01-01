<?php

namespace App\Http\Controllers;

use App\Models\Ncm;
use App\Models\Produto;
use App\Support\BuscaSemAcento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdutoController extends Controller
{
    public function index(Request $request)
    {
        // Termo malformado (ex.: ?busca[]=x) é ignorado em vez de gerar erro 500.
        $busca = $request->query('busca');
        $busca = is_string($busca) ? $busca : null;

        $produtos = Produto::with('ncm')
            ->when($busca, function ($q, $b) {
                // Sem acento/caixa ("cafe" acha "Café") e %/_ como texto
                // comum, não curinga. No código, ponto digitado sai:
                // "0901.21" encontra o NCM 09012100.
                [$sqlNome, $termo] = BuscaSemAcento::contem('nome_busca', $b);
                $digitos = preg_replace('/\D/', '', $b);
                $q->where(fn ($q) => $q->whereRaw($sqlNome, [$termo])
                    ->when($digitos !== '', fn ($q) => $q->orWhereRaw('INSTR(ncm_codigo, ?) > 0', [$digitos])));
            })
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        return view('produtos.index', compact('produtos', 'busca'));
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
        $q = $request->query('q', '');

        if (! is_string($q)) {
            return response()->json(['erro' => 'Termo de busca inválido.'], 422);
        }

        $termo = trim($q);

        if (mb_strlen($termo) < 2) {
            return response()->json([]);
        }

        // Só dígitos/pontos = busca por código (prefixo). Com letras, é
        // busca na descrição, sem acento/caixa e sem curinga: "cafe"
        // encontra "Café" e "%%" não devolve a tabela inteira.
        $soCodigo = preg_match('/^[\d.\s]+$/', $termo) === 1;
        $digitos = preg_replace('/\D/', '', $termo);
        [$sqlDescricao, $termoBusca] = BuscaSemAcento::contem('descricao_busca', $termo);

        $sugestoes = Ncm::query()
            ->when($soCodigo && $digitos !== '', fn ($q) => $q->where('codigo', 'like', "{$digitos}%"))
            ->when(! $soCodigo, fn ($q) => $q->whereRaw($sqlDescricao, [$termoBusca]))
            ->orderBy('codigo')
            ->limit(15)
            ->get(['codigo', 'descricao']);

        return response()->json($sugestoes);
    }

    private function validar(Request $request): array
    {
        // Aceita NCM com ou sem pontuação (0101.21.00 ou 01012100); guarda só os 8 dígitos.
        // Letras ou qualquer outro formato são recusados aqui, antes de normalizar,
        // e entrada malformada (ex.: array) cai na validação em vez de gerar erro 500.
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'ncm_codigo' => ['required', 'string', 'regex:/\A(\d{8}|\d{4}\.\d{2}\.\d{2})\z/'],
        ], [
            'ncm_codigo.regex' => 'O NCM deve ter 8 dígitos, com ou sem pontuação (ex.: 0101.21.00).',
        ]);

        $dados['ncm_codigo'] = str_replace('.', '', $dados['ncm_codigo']);

        $request->merge(['ncm_codigo' => $dados['ncm_codigo']]);
        $request->validate([
            'ncm_codigo' => [Rule::exists('ncms', 'codigo')],
        ], [
            'ncm_codigo.exists' => 'NCM não encontrado na tabela da Receita Federal.',
        ]);

        return $dados;
    }
}
