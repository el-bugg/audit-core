# AuditCore Engine v2 — Deteksi & Identifikasi Koin (Fase 1) — Design

Tanggal: 2026-12-23
Status: Disetujui (siap untuk implementation plan)

## 1. Latar & tujuan

AuditCore saat ini: Laravel (upload/kamera → POST `/proses`) + engine Flask/OpenCV klasik (contour, ORB+FLANN, watershed premium, FSRCNN super-res) dengan 6 foto referensi dan fallback radius piksel.

Tujuan pengembangan (visi produk):

1. Koin berhimpitan/bersentuhan saat ini tergabung menjadi satu koin besar — harus dipisah per koin.
2. Deteksi koin seluruh dunia (langka s.d. beredar) — katalog multi-negara.
3. Koin langka → objek koleksi / estimasi nilai / jual-beli; koin beredar → hitung uang.
4. Hitung uang saja terlalu sederhana — nilai tambahnya adalah identifikasi tiap koin + ringkasan hitung/koleksi.

Visi ini dipecah menjadi 4 sub-proyek (roadmap):

| Fase | Isi | Status dokumen ini |
|---|---|---|
| 1. Engine v2 | Pemisahan koin berhimpitan + identifikasi koin Indonesia berbasis katalog (embedding) | **Dokumen ini** |
| 2. Katalog dunia | DB katalog multi-negara, pipeline data, ekspansi galeri embedding tanpa training ulang | Di luar cakupan |
| 3. Mode produk | Jalur hasil Hitung Uang vs Koleksi, akun & koleksi pribadi pengguna | Di luar cakupan |
| 4. Valuasi & jual-beli | Estimasi harga, tautan marketplace luar, (akhir) marketplace penuh | Di luar cakupan |

## 2. Keputusan yang disepakati

- Target: produk nyata/publik; semua fitur 1–4 dicakup secara bertahap; Fase 1 fokus koin Indonesia lalu diperluas ke dunia.
- Boleh menambah metode/model baru di engine Python; tetap jalan di CPU tanpa layanan berbayar.
- Pemisahan koin: **hybrid** — preprocessing klasik + detector DL ringan (YOLO) + fallback klasik.
- Pengenalan koin: **embedding retrieval** terhadap galeri katalog (tambah koin = tambah foto referensi, tanpa training ulang), dengan penolakan koin tak dikenal.
- Data referensi: hybrid — gambar koin dikumpulkan sendiri/bertahap, metadata (negara, nominal, tahun, jenis) dari sumber publik/input manual.
- Data latih detector: foto asli + augmentasi sintetis.
- Input: upload & kamera; satu frame bisa berisi 1 koin atau banyak koin berhimpitan, jumlah dideteksi otomatis.

## 3. Arsitektur & komponen (Fase 1)

Engine Python di `api/` dipecah menjadi modul dengan batas jelas:

- `api/app.py` — lapisan HTTP. Endpoint `POST /proses` tetap kompatibel dengan view sekarang (`status`, `metode`, `data_rinci`, `img_final`) dan menambah `koin` + `ringkasan`.
- `api/detector.py` — `detect(image) -> list[Detection(bbox, mask, skor)]`.
  - Utama: YOLO-seg ringan ONNX (`api/models/coin_detector.onnx`, ~10–15 MB, 1 kelas `coin`) via `onnxruntime`, input 640×640 letterbox, konf conf 0.25 dan NMS IoU 0.5 (dapat diubah lewat env `ENGINE_DET_CONF`, `ENGINE_DET_IOU`).
  - Fallback otomatis ke pipeline klasik yang sudah ada bila file model tidak ada/rusak/gagal dimuat. `metode` mencantumkan `(fallback klasik)`.
- `api/recognizer.py` — `identify(crop) -> Identification(coin_id, confidence, metode, alternatif)` atau `tidak_dikenal`.
  - Vektor embedding dari CNN ringan ONNX (`api/models/coin_embedder.onnx`); baseline MobileNetV3-Small pretrained, diganti ResNet-50 bila target akurasi tidak tercapai. Model dapat diganti tanpa mengubah antarmuka.
  - Cosine similarity (mean-centered terhadap galeri, diambil maksimum atas 8 rotasi query 45°) ke galeri katalog; ambang `ENGINE_MATCH_THRESHOLD` (env, default 0.42, dikalibrasi lewat `ml/calibrate.py`). Di bawah ambang → `tidak_dikenal`.
  - Skor ORB yang ada dipakai sebagai pembanding/fallback bila embedding tidak tersedia.
- `api/catalog.py` + `api/catalog/coins.json` + `api/catalog/images/<coin_id>/` — katalog koin dan foto referensi. Galeri vektor dibangun saat startup dan di-cache ke `api/catalog/gallery.npz` (dibangun ulang jika `coins.json`/gambar lebih baru).
- `ml/` (offline, tidak masuk Docker):
  - `ml/synthetic.py` — generator foto latih sintetis.
  - `ml/train_detector.py` — training YOLO + export ONNX ke `api/models/coin_detector.onnx`.
  - `ml/requirements-train.txt` — dependensi training (`ultralytics`, `torch`) terpisah dari runtime.

Laravel: `DeteksiController` hampir tidak berubah — meneruskan `koin` dan `ringkasan` ke view. Tidak ada perubahan skema DB Laravel di Fase 1.

Batas modul: `detector` tidak tahu katalog; `recognizer` tidak tahu Flask; katalog cukup JSON; tiap modul dites terpisah.

### Skema katalog (`api/catalog/coins.json`)

```json
{
  "versi": 1,
  "koin": [
    {
      "id": "id-idr-500-2016",
      "negara": "Indonesia",
      "mata_uang": "IDR",
      "nominal": 500,
      "tahun": "2016",
      "jenis": "beredar",
      "bahan": "Aluminium",
      "nama": "500 Rupiah Melati",
      "gambar": ["id-idr-500-2016/001.jpg", "id-idr-500-2016/002.jpg"]
    }
  ]
}
```

- `id` unik; `jenis` salah satu dari `beredar` atau `langka`; `tahun` boleh `null` bila varian desain tidak terikat tahun.
- Validasi saat startup: entri tanpa `id` unik / `jenis` tidak valid / gambar tidak ditemukan → entri dilewati dengan log warning, tidak crash.

## 4. Alur data

1. Foto (upload multipart atau kamera base64) → Laravel (validasi yang ada) → Flask `/proses`.
2. Decode → preprocessing: jika lebar < 1000 px → super-res FSRCNN; CLAHE ringan untuk normalisasi cahaya.
3. `detector.detect` → instance koin terpisah (bbox + mask), termasuk yang berhimpitan.
4. Per koin: crop dengan mask (latar diabaikan) → `recognizer.identify` → kandidat teratas + confidence; di bawah ambang → `tidak_dikenal`.
5. Lookup katalog → metadata (negara, mata uang, nominal, tahun, jenis).
6. `ringkasan`: jumlah koin, total nilai per mata uang (hanya koin `beredar` yang dikenali), jumlah koin langka.
7. Gambar anotasi (`img_final`, base64): kotak + label per koin (nominal, atau `?` untuk tak dikenal).
8. JSON → Laravel → view.

## 5. Kontrak response

```json
{
  "status": "sukses",
  "metode": "YOLO-seg + Embedding",
  "ringkasan": {
    "jumlah_koin": 5,
    "total": [{ "mata_uang": "IDR", "nilai": 1700 }],
    "langka": 1
  },
  "koin": [
    {
      "index": 1,
      "bbox": [0, 0, 0, 0],
      "coin_id": "id-idr-500-2016",
      "negara": "Indonesia",
      "mata_uang": "IDR",
      "nominal": 500,
      "tahun": "2016",
      "jenis": "beredar",
      "confidence": 0.91,
      "metode": "embedding"
    },
    {
      "index": 2,
      "bbox": [0, 0, 0, 0],
      "coin_id": null,
      "jenis": "tidak_dikenal",
      "confidence": 0.22,
      "metode": "embedding"
    }
  ],
  "img_final": "data:image/jpeg;base64,...",
  "data_rinci": []
}
```

- `data_rinci` tetap dikirim dengan format yang view sekarang pakai (dipetakan dari `koin`) agar tampilan lama tidak rusak.
- `metode` contoh: `YOLO-seg + Embedding`, `Klasik (fallback) + Embedding`, `YOLO-seg + ORB (fallback)`.

## 6. Penanganan error

- Model hilang/rusak/onnxruntime gagal → catch + log, otomatis pipeline klasik; `metode` menandai `(fallback klasik)`.
- Tidak ada koin terdeteksi → `status: "gagal"`, pesan jelas ("Tidak ada koin terdeteksi.").
- Koin tak dikenal → tidak menebak: `jenis: "tidak_dikenal"`, `coin_id: null`, tidak dihitung ke total, tampil `?`.
- Koin `langka` → tidak masuk total uang, dihitung di `ringkasan.langka`.
- Katalog gagal dimuat → engine tetap jalan dengan galeri kosong (semua koin `tidak_dikenal`), log warning, tidak crash.
- Gambar invalid → HTTP 400 `{"status":"gagal","pesan":"File gambar tidak dapat dibaca"}` (sudah ada).
- Timeout Laravel 120 s / connect 5 s (sudah ada).

## 7. Data & training

- Potongan gambar koin per jenis diambil dari `api/catalog/images/` (latar di-mask bila perlu).
- `ml/synthetic.py`: 1–15 koin per frame, posisi acak (termasuk tumpang tindih & berdempetan), rotasi, skala, variasi cahaya/blur/noise, latar beragam (meja, kayu, kain, kertas) → label format YOLO segmentasi.
- `ml/train_detector.py`: latih YOLOv8n-seg dari data sintetis + ±50–100 foto nyata berlabel manual; foto nyata di-hold-out untuk validasi; export ONNX ke `api/models/coin_detector.onnx`.

## 8. Pengujian & target penerimaan

Unit (pytest di `api/tests/`):
- Validasi katalog (entri buruk dilewati, warning tercatat).
- Geometri label data sintetis.
- Math pencarian galeri: query gambar sama → id benar; query berbeda → `tidak_dikenal`.
- Bentuk response + kompatibilitas `data_rinci`.
- Jalur fallback: model dihapus → pipeline klasik dipakai dan response tetap `sukses`.

Integrasi: POST `/proses` (multipart & base64) untuk kasus: 1 koin, beberapa koin berhimpitan, campuran dikenal/tidak dikenal, tidak ada koin, gambar invalid (400).

E2E lewat Laravel + regresi view lama (scan biasa/premium tetap jalan).

Target penerimaan (foto nyata hold-out):
- Detektor: akurasi jumlah koin tepat ≥ 95% untuk koin tunggal/terpisah; ≥ 85% untuk 2–6 koin dengan tumpang tindih sedang; mAP@0.5 ≥ 0.85.
- Pengenalan: top-1 ≥ 90% untuk koin Indonesia di katalog (cahaya wajar); penolakan koin tak dikenal ≥ 80%.
- Performa: ≤ ±3 detik/foto di CPU 2 vCPU; fallback klasik tetap berfungsi tanpa model.

## 9. Di luar cakupan Fase 1

Katalog dunia, akun/koleksi pengguna, valuasi harga, marketplace, live streaming kamera (tetap foto diam).

## 10. Risiko & mitigasi

- Beda domain sintetis vs nyata → foto nyata ikut dilatih & dijadikan validasi hold-out.
- Desain koin mirip (nominal beda, muka sama) → beberapa foto referensi per jenis + mask latar; bila kurang, upgrade model embedding di Fase 2 (antarmuka `recognizer.identify` tidak berubah).
- Data awal sedikit → target akurasi diukur pada validation set riil; katalog tumbuh bertahap.

## 11. Dependensi

- Runtime: tambah `onnxruntime` di `requirements.txt` (Docker tetap CPU, tanpa torch/ultralytics).
- Training: `ml/requirements-train.txt` (`ultralytics`, `torch`) hanya di mesin training.
