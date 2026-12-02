<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use LogicException;

abstract class Controller
{
    protected function internalApiRequest(Request $request): PendingRequest
    {
        $baseUrl = config('services.internal_api.base_url');
        $host = parse_url($baseUrl, PHP_URL_HOST);

        if (! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new LogicException('INTERNAL_API_URL harus menggunakan host loopback untuk meneruskan sesi login.');
        }

        $client = Http::connectTimeout(2)->timeout(5);
        $cookie = $request->headers->get('Cookie');

        if ($cookie !== null) {
            $client->withHeaders(['Cookie' => $cookie]);
        }

        return $client;
    }
}
