<?php

namespace App\Http\Controllers;

use App\Cms\System\BackupService;
use App\Models\AuditLog;
use Illuminate\Http\Request;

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
}
