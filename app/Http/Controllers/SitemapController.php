<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            route('home') => '1.0',
            route('features') => '0.9',
            route('pricing') => '0.9',
            route('compare') => '0.9',
            route('docs') => '0.9',
            route('about') => '0.7',
            route('legal') => '0.7',
            route('contact') => '0.6',
        ];
        $entries = collect($pages)->map(function (string $priority, string $url) {
            return '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'
                .'<changefreq>weekly</changefreq><priority>'.$priority.'</priority></url>';
        })->implode('');

        return response(
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$entries.'</urlset>',
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8']
        );
    }
}
