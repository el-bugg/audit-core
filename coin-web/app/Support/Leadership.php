<?php

namespace App\Support;

class Leadership
{
    /*
     * Data komite kepemimpinan (Leadership Committee).
     * Foto: simpan file di public/images/team/ lalu sesuaikan path di 'photo'.
     * Kosongkan 'nim' atau tautan sosial ('github'/'linkedin'/'instagram') bila belum ada.
     */
    public static function all(): array
    {
        return [
            [
                'slug' => 'ahmad',
                'name' => 'Ahmad',
                'role' => ['id' => 'Lead Developer & Backend', 'en' => 'Lead Developer & Backend'],
                'nim' => '',
                'jurusan' => ['id' => 'Ilmu Komputer', 'en' => 'Computer Science'],
                'photo' => 'images/team/ahmad.jpg',
                'work' => [
                    'id' => 'Merancang arsitektur sistem, membangun pipeline computer vision (Python, OpenCV, ONNX), dan mesin deteksi koin.',
                    'en' => 'Designed the system architecture, built the computer vision pipeline (Python, OpenCV, ONNX), and the coin detection engine.',
                ],
                'github' => '',
                'linkedin' => '',
                'instagram' => '',
            ],
            [
                'slug' => 'anggil',
                'name' => 'Anggil',
                'role' => ['id' => 'Frontend & UI/UX', 'en' => 'Frontend & UI/UX'],
                'nim' => '',
                'jurusan' => ['id' => 'Ilmu Komputer', 'en' => 'Computer Science'],
                'photo' => 'images/team/anggil.jpg',
                'work' => [
                    'id' => 'Merancang antarmuka dan pengalaman pengguna lalu mengimplementasikannya pada aplikasi web Laravel.',
                    'en' => 'Designed the interface and user experience, then implemented them in the Laravel web application.',
                ],
                'github' => '',
                'linkedin' => '',
                'instagram' => '',
            ],
            [
                'slug' => 'haura',
                'name' => 'Haura',
                'role' => ['id' => 'System Analyst & QA', 'en' => 'System Analyst & QA'],
                'nim' => '',
                'jurusan' => ['id' => 'Ilmu Komputer', 'en' => 'Computer Science'],
                'photo' => 'images/team/haura.jpg',
                'work' => [
                    'id' => 'Menganalisis kebutuhan sistem, menyusun skenario pengujian, dan menjaga kualitas hasil deteksi.',
                    'en' => 'Analyzed system requirements, prepared test scenarios, and safeguarded detection quality.',
                ],
                'github' => '',
                'linkedin' => '',
                'instagram' => '',
            ],
        ];
    }

    public static function find(string $slug): ?array
    {
        foreach (self::all() as $member) {
            if ($member['slug'] === $slug) {
                return $member;
            }
        }

        return null;
    }

    public static function hasPhoto(array $member): bool
    {
        return $member['photo'] !== '' && is_file(public_path($member['photo']));
    }

    public static function initials(string $name): string
    {
        $out = '';
        foreach (preg_split('/\s+/', trim($name)) as $part) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return mb_substr($out, 0, 2);
    }

    public static function translations(array $members): array
    {
        $out = ['id' => [], 'en' => []];
        foreach ($members as $m) {
            foreach (['id', 'en'] as $lang) {
                $out[$lang]["team_role_{$m['slug']}"] = $m['role'][$lang];
                $out[$lang]["team_major_{$m['slug']}"] = $m['jurusan'][$lang];
                $out[$lang]["team_work_{$m['slug']}"] = $m['work'][$lang];
            }
        }

        return $out;
    }
}
