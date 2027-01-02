<?php

namespace App\Http\Controllers;

use App\Cms\Forms\FormFiles;
use App\Cms\System\BackupService;
use App\Models\AuditLog;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SystemController extends Controller
{
    public function backup(Request $request, string $file, BackupService $backups)
    {
        abort_unless($request->user()->allows('system.manage'), 403);
        $path = $backups->dir().'/'.$file;
        abort_unless(is_file($path), 404);
        AuditLog::record('backup.downloaded', $file);

        return response()->download($path);
    }

    /** Arizaga biriktirilgan fayl. Brauzerda ochilmaydi, doim yuklab olinadi: ichida nima borligi noma'lum. */
    public function file(Request $request, FormSubmission $submission, int $index)
    {
        abort_unless($request->user()->allows('submissions.manage'), 403);
        $file = FormFiles::of($submission)[$index] ?? null;
        abort_unless($file && Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name'], ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }
}
