<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_paginas_legais_abrem_para_visitante(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee(__('app.legal.privacy'))
            ->assertSee('Lei Geral de Proteção de Dados');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee(__('app.legal.terms'))
            ->assertSee('Cada usuário cria e administra os próprios');
    }

    public function test_pagina_sobre_nao_exibe_dados_pessoais(): void
    {
        $this->get(route('legal.about'))
            ->assertOk()
            ->assertSee(__('app.legal.about_project'))
            ->assertDontSee('Criado por')
            ->assertDontSee('Vinícius A. M.')
            ->assertDontSee('Contato')
            ->assertDontSee('viniciusam1992@proton.me')
            ->assertDontSee('github.com/viniciusam1992"');
    }
}
