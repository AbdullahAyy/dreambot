<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Services\LogFileReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ErrorLogController extends Controller
{
    private const PER_PAGE = 30;

    public function index(Request $request, LogFileReader $logs): View
    {
        $files = $logs->listFiles();
        $selectedFile = $request->string('file')->toString() ?: ($files[0]['filename'] ?? null);
        $level = $request->string('level')->toString() ?: null;

        $entries = $selectedFile ? $logs->readEntries($selectedFile, $level) : [];

        $page = (int) $request->input('page', 1);
        $paginated = new LengthAwarePaginator(
            array_slice($entries, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($entries),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('superadmin.error-logs.index', [
            'files' => $files,
            'selectedFile' => $selectedFile,
            'level' => $level,
            'entries' => $paginated,
        ]);
    }

    public function clear(Request $request, LogFileReader $logs): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string'],
        ]);

        $logs->clear($validated['file']);

        return redirect()
            ->route('superadmin.error-logs.index', ['file' => $validated['file']])
            ->with('status', 'Log dosyası temizlendi.');
    }
}
