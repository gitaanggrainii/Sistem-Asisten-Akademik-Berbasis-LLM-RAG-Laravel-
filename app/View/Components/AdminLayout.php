<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Layout admin: <x-admin-layout title="Dashboard"> */
class AdminLayout extends Component
{
    public function __construct(
        public ?string $title = null,
    ) {}

    public function render(): View
    {
        return view('layouts.admin');
    }
}
