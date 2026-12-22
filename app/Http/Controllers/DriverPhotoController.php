<?php

namespace App\Http\Controllers;

use App\Http\Requests\DriverPhotoRequest;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverPhotoController extends Controller
{
    /**
     * A foto é um dado pessoal, então só abre para quem entrou no sistema.
     */
    public function show(Driver $driver): StreamedResponse
    {
        abort_unless($driver->photo_path && Storage::exists($driver->photo_path), 404);

        return Storage::response($driver->photo_path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }

    public function update(DriverPhotoRequest $request, Driver $driver): RedirectResponse
    {
        $driver->replacePhoto($request->file('photo'));

        return redirect()->route('drivers.show', ['driver' => $driver] + $request->query())->with('success', 'Foto atualizada.');
    }
}
