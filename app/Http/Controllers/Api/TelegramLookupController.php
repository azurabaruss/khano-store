<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TelegramLookupService;
use Illuminate\Http\Request;

class TelegramLookupController extends Controller
{
    /** GET /api/telegram/lookup?username=xxx */
    public function __invoke(Request $request, TelegramLookupService $lookup)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^@?[A-Za-z][A-Za-z0-9_]{3,31}$/'],
        ]);

        $username = ltrim($data['username'], '@');

        return response()->json(['username' => $username] + $lookup->lookup($username));
    }
}