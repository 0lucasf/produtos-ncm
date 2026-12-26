<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('produtos.index'));
        $this->get(route('produtos.index'))->assertRedirect(route('login'));
    }

    public function test_pagina_de_login_abre(): void
    {
        $this->get(route('login'))->assertOk();
    }
}
