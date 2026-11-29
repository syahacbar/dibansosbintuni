<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\JenisPenerima;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\ProfileRequest;
use App\Models\Distrik;
use App\Models\Fakultas;
use App\Models\Kampung;
use App\Models\PerguruanTinggi;
use App\Models\ProgramStudi;
use App\Services\Mahasiswa\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    public function edit(Request $request): View
    {
        $profile = $this->profileService->getOrCreateForUser($request->user());
        if (! $request->boolean('edit') && ! $request->session()->has('errors')) {
            return view('mahasiswa.profile-show', ['profile' => $profile->load(['programStudi.fakultas.perguruanTinggi', 'distrik', 'kampung'])]);
        }

        return view('mahasiswa.profile', [
            'profile' => $profile,
            'programStudis' => ProgramStudi::with('fakultas.perguruanTinggi')->orderBy('nama')->get(),
            'perguruanTinggis' => PerguruanTinggi::orderBy('nama')->get(),
            'fakultasList' => Fakultas::with('perguruanTinggi')->orderBy('nama')->get(),
            'distriks' => Distrik::orderBy('nama')->get(),
            'kampungs' => Kampung::with('distrik')->orderBy('nama')->get(),
            'jenisPenerimas' => JenisPenerima::cases(),
            'studyCityGroups' => collect(json_decode(file_get_contents(resource_path('data/indonesia-regencies.json')), true, 512, JSON_THROW_ON_ERROR)['data'])
                ->groupBy('province')->map(fn ($rows) => $rows->pluck('name')->all())->all(),
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        foreach (['tanggal_lahir', 'tanggal_masuk_kuliah'] as $field) {
            if (! empty($data[$field])) {
                $data[$field] = \Carbon\Carbon::createFromFormat('!d-m-Y', $data[$field])->format('Y-m-d');
            }
        }
        $this->profileService->update($request->user(), $data);

        return redirect()
            ->route('mahasiswa.profile.edit')
            ->with('success', 'Profil mahasiswa berhasil diperbarui.');
    }
}
