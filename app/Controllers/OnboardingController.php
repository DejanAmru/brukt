<?php

namespace App\Controllers;

class OnboardingController extends BaseController
{
    public function splash()
    {
        $hasOnboarded = $this->request->getCookie('brukt_onboarded') === '1';

        return view('onboarding/splash', [
            'title'       => 'Brukt',
            'redirectUrl' => $hasOnboarded ? base_url('beranda') : base_url('onboarding'),
        ]);
    }

    public function index()
    {
        if ($this->request->getCookie('brukt_onboarded') === '1') {
            return redirect()->to('/beranda');
        }

        return view('onboarding/index', [
            'title' => 'Selamat Datang di Brukt',
        ]);
    }

    public function selesai()
    {
        // Simpan cookie selama 1 tahun agar onboarding tidak muncul berulang
        $this->response->setCookie([
            'name'     => 'brukt_onboarded',
            'value'    => '1',
            'expire'   => 60 * 60 * 24 * 365,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        return redirect()->to('/beranda')->withCookies();
    }
}