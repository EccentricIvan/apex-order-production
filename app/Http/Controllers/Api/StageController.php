<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Workshop;

class StageController extends Controller
{
    /**
     * Public reference list of the production stages, in workflow order.
     */
    public function __invoke()
    {
        return response()->json(['stages' => Workshop::STAGES]);
    }
}
