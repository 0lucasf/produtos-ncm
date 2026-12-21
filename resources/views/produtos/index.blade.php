@extends('layouts.app', ['titulo' => 'Painel de Produtos'])

@section('conteudo')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h1>Painel de Produtos</h1>
        <a class="btn" href="{{ route('produtos.create') }}">Novo produto</a>
    </div>

    <form method="GET" style="display:flex;gap:8px;margin-bottom:16px">
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Buscar por nome ou NCM...">
        <button class="btn btn-sec" type="submit">Buscar</button>
    </form>

    <table>
        <thead>
            <tr><th>Nome</th><th>NCM</th><th>Descrição do NCM</th><th>Ações</th></tr>
        </thead>
        <tbody>
        @forelse ($produtos as $produto)
            <tr>
                <td>{{ $produto->nome }}</td>
                <td>{{ $produto->ncm_formatado }}</td>
                <td>{{ $produto->ncm?->descricao }}</td>
                <td>
                    <div class="acoes">
                        <a class="btn btn-sec" href="{{ route('produtos.edit', $produto) }}">Editar</a>
                        <form method="POST" action="{{ route('produtos.destroy', $produto) }}"
                              onsubmit="return confirm('Excluir este produto?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-del" type="submit">Excluir</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Nenhum produto cadastrado.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p>{{ $produtos->links() }}</p>
</div>
@endsection
