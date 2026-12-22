<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
class BrandController extends Controller
{
    public function manifest(): JsonResponse
    {
        $icon = config('brand.favicon');
        $url = asset((string) $icon);

        return response()->json([
            'name' => config('brand.name'),
            'short_name' => config('brand.name'),
            'description' => config('brand.tagline'),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#f2f6fc',
            'theme_color' => '#325bd4',
            'icons' => [[
                'src' => $url,
                'sizes' => 'any',
                'type' => $this->mimeType((string) $icon),
                'purpose' => 'any maskable',
            ]],
        ]);
    }

    private function mimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'ico' => 'image/x-icon',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/svg+xml',
        };
    }
}
