<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\PengajuanRequest;
use App\Models\Pengajuan;
use App\Services\Mahasiswa\PengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function __construct(private readonly PengajuanService $pengajuanService) {}

    public function index(Request $request): View
    {
        return view('mahasiswa.pengajuan.index', [
            'missingPrerequisites' => $this->pengajuanService->getMissingPrerequisites($request->user()),
            'pengajuans' => $this->pengajuanService->paginateForUser($request->user()),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('mahasiswa.pengajuan.index');
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $pengajuan = $this->pengajuanService->apply($request->user());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('mahasiswa.pengajuan.index')->with('error', $e->getMessage());
        }

        return redirect()->route('mahasiswa.pengajuan.show', $pengajuan);
    }

    public function show(Request $request, Pengajuan $pengajuan): View
    {
        $this->ensureOwnedByUser($request, $pengajuan);

        return view('mahasiswa.pengajuan.show', [
            'pengajuan' => $pengajuan->load(['periodeBansos', 'jenisBantuan', 'timelines']),
            'missingPrerequisites' => $this->pengajuanService->getMissingPrerequisites($request->user()),
        ]);
    }

    public function edit(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->ensureOwnedByUser($request, $pengajuan);
        abort_unless($pengajuan->canBeEdited(), 403);

        return redirect()->route('mahasiswa.pengajuan.show', $pengajuan);
    }

    public function update(PengajuanRequest $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->ensureOwnedByUser($request, $pengajuan);
        abort_unless($pengajuan->canBeEdited(), 403);

        $this->pengajuanService->updateDraft($pengajuan, $request->validated());

        return redirect()
            ->route('mahasiswa.pengajuan.show', $pengajuan)
            ->with('success', 'Pengajuan berhasil diperbarui.');
    }

    public function submit(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->ensureOwnedByUser($request, $pengajuan);

        try {
            $this->pengajuanService->submit($pengajuan);
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('mahasiswa.pengajuan.show', $pengajuan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('mahasiswa.pengajuan.show', $pengajuan)
            ->with('success', 'Pengajuan bantuan berhasil diajukan.');
    }

    private function ensureOwnedByUser(Request $request, Pengajuan $pengajuan): void
    {
        abort_unless($pengajuan->user_id === $request->user()->id, 403);
    }
}
