<?php

namespace Tests\Unit;

use App\Support\Vite;
use Tests\TestCase;

class ViteUrlTest extends TestCase
{
    private ?string $hotFile = null;

    protected function tearDown(): void
    {
        if ($this->hotFile && is_file($this->hotFile)) {
            unlink($this->hotFile);
        }

        parent::tearDown();
    }

    private function vite(string $contents): Vite
    {
        $this->hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
        file_put_contents($this->hotFile, $contents);

        $vite = new Vite;
        $vite->useHotFile($this->hotFile);

        return $vite;
    }

    public function test_url_do_vite_segue_o_host_da_requisicao(): void
    {
        request()->headers->set('HOST', '10.43.84.178');

        $vite = $this->vite('http://localhost:5180');

        $this->assertSame('http://10.43.84.178:5180', $vite->devServerUrl());
    }

    public function test_host_localhost_e_preservado(): void
    {
        request()->headers->set('HOST', 'localhost');

        $vite = $this->vite('http://localhost:5180');

        $this->assertSame('http://localhost:5180', $vite->devServerUrl());
    }

    public function test_host_ipv6_vem_com_colchetes(): void
    {
        request()->headers->set('HOST', '[::1]:8090');

        $vite = $this->vite('http://localhost:5180');

        $this->assertSame('http://[::1]:5180', $vite->devServerUrl());
    }
}
