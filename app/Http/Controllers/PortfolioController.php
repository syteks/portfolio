<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ContentCache;
use Illuminate\Contracts\View\View;

class PortfolioController extends Controller
{
    public function show(ContentCache $cache): View
    {
        return view('app', ['content' => $cache->payload()]);
    }
}
