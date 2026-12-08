<?php

namespace App\Http\Controllers;

class LegacyApiController extends Controller
{
    /**
     * Run the JSON API of the ordering system: POST /api?a=<action>.
     *
     * The API writes its JSON reply itself and ends the request.
     */
    public function __invoke(): void
    {
        require resource_path('legacy/api/index.php');
    }
}
