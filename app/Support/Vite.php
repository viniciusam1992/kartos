<?php

namespace App\Support;

use Illuminate\Foundation\Vite as BaseVite;

class Vite extends BaseVite
{
    /**
     * O hot file do Vite aponta para localhost:5180. Acessando o app por IP
     * (celular ou outro dispositivo), o localhost do navegador e o do aparelho,
     * nao o do servidor: o JS nao carregava e, com ele, os icones, que sao SVG
     * desenhados pelo JS. Troca o host pelo host da requisicao, mantendo a
     * porta do Vite.
     */
    public function devServerUrl()
    {
        $url = parent::devServerUrl();

        if (! $url) {
            return $url;
        }

        $host = request()->getHost();

        if (! $host) {
            return $url;
        }

        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? 'http';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '';

        // Host IPv6 vem com colchetes do getHost() e precisa deles na URL.
        $formatted = str_contains($host, ':') ? '['.trim($host, '[]').']' : $host;

        return $scheme.'://'.$formatted.$port.$path;
    }
}
