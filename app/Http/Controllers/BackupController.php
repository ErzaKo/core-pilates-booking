<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Downloaded every night by GitHub Actions in the private backups repository,
 * which encrypts the copy before storing it. Needs the secret BACKUP_TOKEN.
 */
class BackupController extends Controller
{
    public function __invoke(Request $request, DatabaseBackup $backup): JsonResponse
    {
        $token = (string) config('backup.token');

        // No token configured, or a wrong one: behave as if the page didn't exist.
        abort_if(strlen($token) < 32, 404);
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 404);

        return response()
            ->json($backup->export())
            ->header('Cache-Control', 'no-store');
    }
}
