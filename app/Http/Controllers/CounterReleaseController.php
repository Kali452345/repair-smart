<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class CounterReleaseController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $configured = config('counter.release_path');
        $path = is_string($configured) && $configured !== ''
            ? $configured
            : public_path('build/counter-release.json');

        abort_unless(is_file($path), 404);

        $contents = (string) file_get_contents($path);
        $response = response($contents, 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-cache, private',
        ]);

        $response->setEtag(hash('sha256', $contents));
        $response->setLastModified(CarbonImmutable::createFromTimestamp((int) filemtime($path)));
        $response->isNotModified($request);

        return $response;
    }
}
