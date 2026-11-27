<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Layout tamu: landing & auth.
 * <x-guest-layout title="Masuk" auth> → layout split (branding kiri, form kanan).
 */
class GuestLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public bool $auth = false,
    ) {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
