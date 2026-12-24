<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameInstance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MimicaController extends Controller
{
    private const TTL_MINUTES = 30;

    // Mímica: o totem sorteia a palavra e guarda aqui por um tempo curto, devolvendo um código.
    // O celular do mímico abre /mimica/{code} (QR no totem) e vê a palavra — o totem nunca a mostra.
    public function store(Request $request, string $token)
    {
        GameInstance::where('public_token', $token)->firstOrFail();

        $data = $request->validate(['word' => ['required', 'string', 'max:200']]);

        $code = Str::lower(Str::random(8));
        Cache::put("mimica:$code", $data['word'], now()->addMinutes(self::TTL_MINUTES));

        return response()->json(['code' => $code], 201);
    }

    public function show(string $code)
    {
        $word = Cache::get("mimica:$code");
        abort_if($word === null, 404, 'Palavra expirada.');

        return response()->json(['word' => $word]);
    }
}
