<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Import\LegacyImporter;
use App\Services\Import\SqlDumpReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ImportController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Admin/Import', [
            'preview' => $request->session()->get('import_preview'),
            'result' => $request->session()->get('import_result'),
        ]);
    }

    public function preview(Request $request, SqlDumpReader $reader, LegacyImporter $importer)
    {
        $request->validate(['file' => ['required', 'file', 'max:102400']]);

        $file = $request->file('file');
        if (strtolower($file->getClientOriginalExtension()) !== 'sql') {
            return back()->withErrors(['file' => 'Please upload a .sql dump file.']);
        }

        $token = Str::random(40);
        $path = $file->storeAs('imports', $token.'.sql');

        try {
            $tables = $reader->read(Storage::path($path));
            $preview = $importer->preview($tables);
        } catch (\Throwable $e) {
            Storage::delete($path);

            return back()->withErrors(['file' => 'The dump could not be read: '.$e->getMessage()]);
        }

        if (array_sum($preview['counts']) === 0) {
            Storage::delete($path);

            return back()->withErrors(['file' => 'No data from the legacy application was found in this file.']);
        }

        return back()->with('import_preview', $preview + ['token' => $token, 'file_name' => $file->getClientOriginalName()]);
    }

    public function run(Request $request, SqlDumpReader $reader, LegacyImporter $importer)
    {
        $data = $request->validate([
            'token' => ['required', 'alpha_num', 'size:40'],
            'confirm' => ['required', 'in:REPLACE'],
            'with_users' => ['boolean'],
        ], ['confirm.in' => 'Type REPLACE to confirm.']);

        $path = 'imports/'.$data['token'].'.sql';
        if (! Storage::exists($path)) {
            return back()->with('error', 'The uploaded dump has expired. Please upload it again.');
        }

        try {
            $result = $importer->import($reader->read(Storage::path($path)), (bool) ($data['with_users'] ?? false));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Import failed and nothing was changed: '.str($e->getMessage())->limit(200));
        } finally {
            Storage::delete($path);
        }

        return back()->with('import_result', $result)->with('success', 'Database imported successfully.');
    }
}
