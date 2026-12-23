<?php

namespace App\Http\Controllers;

use App\Services\ZipCodeLookup;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;

class ZipCodeController extends Controller
{
    public function __invoke(string $zipCode, ZipCodeLookup $lookup): JsonResponse
    {
        try {
            $address = $lookup->find($zipCode);
        } catch (HttpClientException $exception) {
            report($exception);
            abort(503);
        }

        abort_if($address === null, 404);

        return response()->json($address);
    }
}
