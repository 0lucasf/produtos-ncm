@extends('layouts.app', ['titulo' => 'Login'])

@section('conteudo')
<div class="card" style="max-width:420px;margin:40px auto">
    <h1>Login</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <p class="erro">{{ $message }}</p> @enderror

        <label for="password">Senha</label>
        <input id="password" type="password" name="password" required>
        @error('password') <p class="erro">{{ $message }}</p> @enderror

        <p style="margin-top:20px"><button class="btn" type="submit" style="width:100%">Entrar</button></p>
    </form>
    <p style="color:#5b6b7a;font-size:14px">Acesso: admin@admin.com / admin123</p>
</div>
@endsection
