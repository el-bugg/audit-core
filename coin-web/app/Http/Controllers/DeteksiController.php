<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DeteksiController extends Controller
{
    public function index()
    {
        // Halaman awal, kirim variabel kosong agar tidak error di view
        return view('welcome');
    }

    public function prosesAnalisa(Request $request)
    {
        // 1. Validasi Input
        $request->validate([
            'mode' => 'required|in:biasa,premium',
            'foto_koin' => 'nullable|image|max:10240',
            'camera_image' => 'nullable|string',
        ]);

        // URL mesin deteksi (lihat config/services.php)
        $pythonUrl = config('services.audit.url');

        try {
            $response = null;

            // KASUS A: INPUT DARI KAMERA (Base64)
            if ($request->filled('camera_image')) {
                $response = Http::timeout(120)->connectTimeout(5)->asForm()->post($pythonUrl, [
                    'mode' => $request->mode,
                    'camera_image' => $request->camera_image,
                ]);
            }
            // KASUS B: INPUT DARI UPLOAD FILE
            elseif ($request->hasFile('foto_koin')) {
                $file = $request->file('foto_koin');
                $photo = fopen($file->getRealPath(), 'r');

                $response = Http::timeout(120)->connectTimeout(5)->attach(
                    'file_gambar', $photo, $file->getClientOriginalName()
                )->post($pythonUrl, [
                    'mode' => $request->mode,
                ]);
            } else {
                return view('welcome', ['error' => 'Harap ambil foto atau upload gambar!']);
            }
        } catch (ConnectionException $e) {
            return view('welcome', ['error' => 'Mesin deteksi tidak dapat dihubungi. Pastikan app.py berjalan di ' . $pythonUrl]);
        } catch (\Exception $e) {
            return view('welcome', ['error' => 'Error sistem saat memproses gambar.']);
        }

        // 2. Cek Hasil
        if (!$response->successful()) {
            return view('welcome', ['error' => 'Gagal memproses gambar (HTTP ' . $response->status() . ').']);
        }

        $data = $response->json();

        if (isset($data['status']) && $data['status'] === 'sukses') {
            // SUKSES: Langsung load view dengan data (Bukan Redirect/Session)
            return view('welcome', ['hasil_deteksi' => $data]);
        }

        return view('welcome', ['error' => 'Gagal: ' . ($data['pesan'] ?? 'Unknown error')]);
    }
}
