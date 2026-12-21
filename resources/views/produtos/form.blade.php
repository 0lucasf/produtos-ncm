@extends('layouts.app', ['titulo' => $produto->exists ? 'Editar produto' : 'Novo produto'])

@section('conteudo')
<div class="card" style="max-width:560px;margin:0 auto">
    <h1>{{ $produto->exists ? 'Editar produto' : 'Novo produto' }}</h1>

    <form method="POST" action="{{ $produto->exists ? route('produtos.update', $produto) : route('produtos.store') }}">
        @csrf
        @if ($produto->exists) @method('PUT') @endif

        <label for="nome">Nome do produto</label>
        <input id="nome" name="nome" value="{{ old('nome', $produto->nome) }}" required autofocus>
        @error('nome') <p class="erro">{{ $message }}</p> @enderror

        <label for="ncm">NCM (digite o código ou parte da descrição)</label>
        <input id="ncm" name="ncm_codigo" value="{{ old('ncm_codigo', $produto->ncm_codigo) }}"
               placeholder="Ex.: 0901 ou café" autocomplete="off" required>
        <div id="sugestoes"></div>
        <p id="ncm-descricao" style="color:#14532d;font-size:14px">{{ $produto->ncm?->descricao }}</p>
        @error('ncm_codigo') <p class="erro">{{ $message }}</p> @enderror

        <p style="margin-top:22px;display:flex;gap:8px">
            <button class="btn" type="submit">Salvar</button>
            <a class="btn btn-sec" href="{{ route('produtos.index') }}">Cancelar</a>
        </p>
    </form>
</div>

<script>
// Sistema de sugestão: busca NCMs conforme o usuário digita.
const campo = document.getElementById('ncm');
const caixa = document.getElementById('sugestoes');
const descricao = document.getElementById('ncm-descricao');
let timer;

campo.addEventListener('input', () => {
    clearTimeout(timer);
    const termo = campo.value.trim();
    if (termo.length < 2) { caixa.style.display = 'none'; return; }

    timer = setTimeout(async () => {
        const resposta = await fetch(`{{ route('ncm.buscar') }}?q=${encodeURIComponent(termo)}`);
        const sugestoes = await resposta.json();

        caixa.innerHTML = '';
        sugestoes.forEach(s => {
            const item = document.createElement('div');
            const codigo = s.codigo.replace(/(\d{4})(\d{2})(\d{2})/, '$1.$2.$3');
            item.textContent = `${codigo} — ${s.descricao}`;
            item.onclick = () => {
                campo.value = s.codigo;
                descricao.textContent = s.descricao;
                caixa.style.display = 'none';
            };
            caixa.appendChild(item);
        });
        caixa.style.display = sugestoes.length ? 'block' : 'none';
    }, 250);
});

document.addEventListener('click', e => {
    if (!caixa.contains(e.target) && e.target !== campo) caixa.style.display = 'none';
});
</script>
@endsection
