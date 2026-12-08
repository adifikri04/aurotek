<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    /**
     * Store an optional uploaded proof or certificate file on the public disk.
     *
     * @return array{path: string, name: string}|null
     */
    protected function storeUploadedProof(Request $request, string $field, string $folder): ?array
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        $storedPath = $file->store($folder, 'public');

        if (! is_string($storedPath) || $storedPath === '') {
            return null;
        }

        return [
            'path' => $storedPath,
            'name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * Remove a previously stored proof or certificate file if it exists.
     */
    protected function deleteStoredProof(?string $path): void
    {
        if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
