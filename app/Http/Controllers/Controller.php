<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    /**
     * Store an optional single uploaded proof or certificate file on the public disk.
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
     * Store single or multiple uploaded files across both `proof` and `proofs[]` inputs.
     *
     * @return array<int, array{path: string, name: string}>
     */
    protected function storeUploadedProofFiles(Request $request, string $folder): array
    {
        $files = [];
        if ($request->hasFile('proof')) {
            $single = $request->file('proof');
            if (is_array($single)) {
                $files = array_merge($files, $single);
            } elseif ($single !== null) {
                $files[] = $single;
            }
        }

        if ($request->hasFile('proofs')) {
            $multi = $request->file('proofs');
            if (is_array($multi)) {
                $files = array_merge($files, $multi);
            } elseif ($multi !== null) {
                $files[] = $multi;
            }
        }

        $stored = [];
        foreach ($files as $file) {
            if (! $file) {
                continue;
            }
            $storedPath = $file->store($folder, 'public');
            if (is_string($storedPath) && $storedPath !== '') {
                $stored[] = [
                    'path' => $storedPath,
                    'name' => $file->getClientOriginalName(),
                ];
            }
        }

        return $stored;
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
