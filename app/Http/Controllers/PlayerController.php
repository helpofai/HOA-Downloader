<?php

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

namespace App\Http\Controllers;

use App\Services\PlayerEmbedService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PlayerController extends Controller
{
    public function __construct(
        private PlayerEmbedService $playerEmbed,
    ) {}

    /**
     * Render a standalone, iframe-embeddable Pro HLS/MP4 Video Player for API consumers.
     */
    public function show(Request $request): Response
    {
        $token = $request->query('token');
        $payload = is_string($token) && $token !== ''
            ? $this->playerEmbed->resolveToken($token)
            : null;

        if ($payload === null) {
            return response(
                view('player.embed', [
                    'expired' => true,
                    'title' => 'Stream Unavailable',
                    'platform' => 'Player',
                    'poster' => null,
                    'qualities' => [],
                    'autoplay' => false,
                    'showDownload' => false,
                ]),
                404
            );
        }

        return response(
            view('player.embed', [
                'expired' => false,
                'title' => $payload['title'],
                'platform' => $payload['platform'],
                'poster' => $payload['poster'],
                'qualities' => $payload['qualities'],
                'autoplay' => $request->boolean('autoplay'),
                'showDownload' => ! $request->has('download') || $request->boolean('download'),
            ]),
            200
        );
    }
}
