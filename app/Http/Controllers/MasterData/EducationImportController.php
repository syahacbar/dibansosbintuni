<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\EducationImportTemplate;
use App\Http\Controllers\Controller;
use App\Services\MasterData\EducationImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EducationImportController extends Controller
{
    public function __construct(private readonly EducationImportService $service) {}

    private function authorize(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Super Admin'), 403);
    }

    public function create(Request $request, string $type): View
    {
        $this->authorize($request);

        return view('master-data.import', [
            'type' => $type,
            'definition' => $this->service->definition($type),
        ]);
    }

    public function template(Request $request, string $type, string $format): BinaryFileResponse
    {
        $this->authorize($request);
        $definition = $this->service->definition($type);
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        return Excel::download(new EducationImportTemplate($definition['headers']), "template-{$type}.{$format}");
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->authorize($request);
        $definition = $this->service->definition($type);
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,xlsx,xls', 'mimes:csv,txt,xlsx,xls'],
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file yang akan diimpor.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.extensions' => 'Gunakan file CSV, XLSX, atau XLS.',
            'file.mimes' => 'Gunakan file CSV, XLSX, atau XLS yang valid.',
        ]);
        $result = $this->service->import($type, $request->file('file'), $request->boolean('update_existing'));

        return redirect()->route("master-data.{$type}.index")
            ->with('success', "Impor {$definition['title']} berhasil: {$result['created']} data baru, {$result['updated']} data diperbarui.");
    }
}
