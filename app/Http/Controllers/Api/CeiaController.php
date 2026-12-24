<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameInstance;
use App\Services\EventRankingService;

class CeiaController extends Controller
{
    // Ranking do "Ceia Sob Ataque": por onda alcançada e inimigos derrotados.
    public function ranking(string $token)
    {
        $instance = GameInstance::where('public_token', $token)->firstOrFail();

        return response()->json([
            'ranking' => EventRankingService::ceiaPerformances($instance->id, 100),
        ]);
    }
}
