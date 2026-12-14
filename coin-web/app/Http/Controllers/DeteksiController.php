<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DeteksiController extends Controller
{
    public function index()
    {
        return view('welcome');
    }

    public function prosesAnalisa(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:biasa,premium',
            'camera_image' => 'nullable|string|max:14000000',
            'foto_koin' => 'nullable|file|mimes:jpg,jpeg,png|max:10240',
        ]);

        $pythonUrl = rtrim((string) env('COIN_API_URL', 'http://127.0.0.1:5001'), '/').'/proses';

        try {
            if ($request->filled('camera_image')) {
                $response = Http::asForm()
                    ->timeout(120)
                    ->post($pythonUrl, [
                        'mode' => $request->mode,
                        'camera_image' => $request->camera_image,
                    ]);
            } elseif ($request->hasFile('foto_koin')) {
                $file = $request->file('foto_koin');

                $response = Http::attach(
                    'file_gambar',
                    fopen($file->getRealPath(), 'r'),
                    $file->getClientOriginalName()
                )->timeout(120)->post($pythonUrl, [
                    'mode' => $request->mode,
                ]);
            } else {
                return view('welcome', ['error' => 'Harap ambil foto atau upload gambar!']);
            }

            if (!$response->successful()) {
                return view('welcome', [
                    'error' => 'Layanan deteksi sedang tidak tersedia. Silakan coba lagi.',
                ]);
            }

            $data = $response->json();

            if (($data['status'] ?? null) === 'sukses') {
                return view('welcome', ['hasil_deteksi' => $data]);
            }

            return view('welcome', [
                'error' => 'Gagal: '.($data['pesan'] ?? 'Unknown error'),
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return view('welcome', [
                'error' => 'Tidak dapat terhubung ke layanan deteksi. Silakan coba lagi.',
            ]);
        }
    }
}
