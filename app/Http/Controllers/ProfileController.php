<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function index()
    {
        $peserta = Auth::guard('peserta')->user();

        return view('peserta.profil', compact('peserta'));
    }

    public function update(Request $request)
    {
        $peserta = Auth::guard('peserta')->user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_induk' => ['nullable', 'string', 'max:255'],
            'nama_instansi' => ['nullable', 'string', 'max:255'],
            'jurusan' => ['nullable', 'string', 'max:255'],
            'no_telepon' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('peserta_magang', 'email')
                    ->ignore($peserta->id_peserta, 'id_peserta'),
            ],
            'alamat' => ['nullable', 'string'],
            'kelurahan' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten_kota' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
        ]);

        $peserta->update($validated);

        return back()->with('success', 'Data profil berhasil diperbarui.');
    }

    public function updateFoto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'foto_profil' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ]);

        $peserta = Auth::guard('peserta')->user();
        $pathLama = $peserta->foto_profil;

        try {
            $pathBaru = $validated['foto_profil']->store(
                'foto-profil-peserta',
                'public'
            );
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan foto profil peserta.', [
                'id_peserta' => $peserta->id_peserta,
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'foto_profil' => 'Foto profil gagal disimpan. Foto sebelumnya tetap digunakan.',
            ]);
        }

        $disk = Storage::disk('public');

        if (! $pathBaru || ! $disk->exists($pathBaru)) {
            if ($pathBaru) {
                $disk->delete($pathBaru);
            }

            return back()->withErrors([
                'foto_profil' => 'Foto profil gagal disimpan. Foto sebelumnya tetap digunakan.',
            ]);
        }

        try {
            $peserta->foto_profil = $pathBaru;

            if (! $peserta->save()) {
                $disk->delete($pathBaru);

                return back()->withErrors([
                    'foto_profil' => 'Foto profil gagal diperbarui. Foto sebelumnya tetap digunakan.',
                ]);
            }
        } catch (\Throwable $exception) {
            $disk->delete($pathBaru);
            Log::error('Gagal memperbarui path foto profil peserta.', [
                'id_peserta' => $peserta->id_peserta,
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'foto_profil' => 'Foto profil gagal diperbarui. Foto sebelumnya tetap digunakan.',
            ]);
        }

        if ($pathLama && $pathLama !== $pathBaru) {
            $disk->delete($pathLama);
        }

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto()
    {
        $peserta = Auth::guard('peserta')->user();
        $pathFoto = $peserta->foto_profil;

        if (! $pathFoto) {
            return back()->with('success', 'Foto profil berhasil dihapus.');
        }

        $peserta->foto_profil = null;

        if (! $peserta->save()) {
            return back()->withErrors([
                'foto_profil' => 'Foto profil gagal dihapus.',
            ]);
        }

        Storage::disk('public')->delete($pathFoto);

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Memperbarui kata sandi peserta.
     */
    public function updatePassword(Request $request)
    {
        $peserta = Auth::guard('peserta')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->rules([
                    'regex:/[A-Z]/',
                    'regex:/[a-z]/',
                    'regex:/[0-9]/',
                    'regex:/[\p{P}\p{S}]/u',
                ]),
                'different:current_password',
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        if (! Hash::check($validated['current_password'], $peserta->password)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini yang kamu masukkan salah.',
            ]);
        }

        $peserta->password = $validated['password'];
        $peserta->save();

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
