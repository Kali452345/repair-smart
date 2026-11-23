<?php

namespace App\Http\Controllers;

use App\Counter\CounterFeed;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RepairLabelController extends Controller
{
    public function __invoke(Request $request, string $shopSlug, string $branchId, string $repairId, CounterFeed $feed): Response
    {
        $format = $request->query('format', '58');
        abort_unless(is_string($format) && in_array($format, ['58', '80', '50', 'a4'], true), 422, 'Choose a supported label size.');
        $shop = Shop::where('slug', $shopSlug)->where('enabled', true)->firstOrFail();
        $label = $feed->label($request->user(), $shop, $branchId, $repairId);

        return response()->view('repairs.label', ['label' => $label, 'format' => $format]);
    }
}
