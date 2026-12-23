---
title: AuditCore Coin Vision
emoji: 🪙
colorFrom: yellow
colorTo: gray
sdk: docker
app_port: 7860
pinned: false
---

# AuditCore Coin Vision

Deteksi dan identifikasi koin Rupiah dari foto: koin berhimpitan dipisah per objek (YOLOv8-seg ONNX), lalu dikenali lewat embedding MobileNetV3 + cosine similarity terhadap katalog — tanpa menebak koin yang tidak dikenal.

- **Deteksi**: YOLO-seg (ONNX, CPU) + fallback klasik (contour/watershed)
- **Pengenalan**: embedding ONNX (576-d) dengan rotation matching 8 sudut, ambang kemiripan 0.42; fallback ORB
- **Katalog**: `api/catalog/coins.json` + foto referensi (koin IDR: 50, 100, 200, 500, 1000)
- **Web**: Laravel 11 (upload / kamera) → Flask `/proses` di dalam container yang sama

Cara pakai: buka aplikasi, unggah foto koin atau ambil dari kamera, klik proses. Hasil menampilkan jumlah koin, total nilai, koin langka, dan label per koin.
