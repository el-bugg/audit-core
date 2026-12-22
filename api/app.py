import base64
import os

import cv2
import numpy as np
from flask import Flask, jsonify, request

from catalog import load_catalog
from detector import DEFAULT_CONF as DET_DEFAULT_CONF
from detector import DEFAULT_IOU as DET_DEFAULT_IOU
from detector import Detector
from recognizer import EmbeddingBackend, Recognizer

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 20 * 1024 * 1024

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.environ.get("ENGINE_MODEL_PATH", os.path.join(BASE_DIR, "FSRCNN_x3.pb"))
CATALOG_DIR = os.environ.get("ENGINE_CATALOG_DIR", os.path.join(BASE_DIR, "catalog"))
DET_MODEL_PATH = os.environ.get("ENGINE_DET_MODEL_PATH", os.path.join(BASE_DIR, "models", "coin_detector.onnx"))
EMBED_MODEL_PATH = os.environ.get("ENGINE_EMBED_MODEL_PATH", os.path.join(BASE_DIR, "models", "coin_embedder.onnx"))
DET_CONF = float(os.environ.get("ENGINE_DET_CONF", DET_DEFAULT_CONF))
DET_IOU = float(os.environ.get("ENGINE_DET_IOU", DET_DEFAULT_IOU))
MATCH_THRESHOLD = float(os.environ.get("ENGINE_MATCH_THRESHOLD", "0.42"))
ENGINE_HOST = os.environ.get("ENGINE_HOST", "0.0.0.0")
ENGINE_PORT = int(os.environ.get("ENGINE_PORT", "5001"))
ENGINE_DEBUG = os.environ.get("ENGINE_DEBUG", "0") == "1"

print("--- MEMULAI APLIKASI COIN VISION v2 ---")

sr = cv2.dnn_superres.DnnSuperResImpl_create()
if os.path.exists(MODEL_PATH):
    try:
        sr.readModel(MODEL_PATH)
        sr.setModel("fsrcnn", 3)
        print("[INFO] Model AI Super Resolution (FSRCNN) BERHASIL dimuat.")
    except Exception as e:
        print(f"[ERROR] Gagal memuat model SR: {e}")
else:
    print(f"[WARNING] File '{MODEL_PATH}' tidak ditemukan! Fitur HD dimatikan.")


def _init_recognizer():
    backend = None
    if os.path.isfile(EMBED_MODEL_PATH):
        try:
            backend = EmbeddingBackend(EMBED_MODEL_PATH)
            print("[INFO] Model embedder BERHASIL dimuat.")
        except Exception as e:
            print(f"[WARNING] Model embedder gagal dimuat, pakai fallback ORB: {e}")
    else:
        print(f"[WARNING] Model embedder '{EMBED_MODEL_PATH}' tidak ditemukan, pakai fallback ORB.")
    return Recognizer(
        CATALOG,
        backend=backend,
        threshold=MATCH_THRESHOLD,
        cache_path=os.path.join(CATALOG_DIR, "gallery.npz"),
    )


CATALOG = load_catalog(CATALOG_DIR)
RECOGNIZER = _init_recognizer()
DETECTOR = Detector(DET_MODEL_PATH, DET_CONF, DET_IOU)


def decode_image(image_data):
    try:
        if image_data.startswith(b'data:image') or image_data.startswith(b'data:application'):
            _, encoded = image_data.split(b',', 1)
            nparr = np.frombuffer(base64.b64decode(encoded), np.uint8)
        else:
            nparr = np.frombuffer(image_data, np.uint8)
        return cv2.imdecode(nparr, cv2.IMREAD_COLOR)
    except Exception:
        return None


def img_to_base64(img):
    _, buffer = cv2.imencode('.jpg', img)
    return f"data:image/jpeg;base64,{base64.b64encode(buffer).decode('utf-8')}"


def perbaiki_kualitas_citra(img):
    h, w = img.shape[:2]
    if w < 1000 and os.path.exists(MODEL_PATH):
        try:
            img = sr.upsample(img)
            h_new, w_new = img.shape[:2]
            if w_new > 1600:
                scale = 1600 / w_new
                img = cv2.resize(img, None, fx=scale, fy=scale)
        except Exception as e:
            print(f"[ERROR] Upscaling gagal, lanjut proses biasa: {e}")
    lab = cv2.cvtColor(img, cv2.COLOR_BGR2LAB)
    l, a, b = cv2.split(lab)
    clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8))
    cl = clahe.apply(l)
    limg = cv2.merge((cl, a, b))
    return cv2.cvtColor(limg, cv2.COLOR_LAB2BGR)


def _draw_label(output, bbox, text, color):
    x, y, w, h = bbox
    cv2.rectangle(output, (x, y), (x + w, y + h), color, 2)
    cv2.putText(output, text, (x, max(16, y - 6)), cv2.FONT_HERSHEY_SIMPLEX, 0.55, color, 2)


def build_result(img, detections, recognizer, catalog, detector_kind):
    output = img.copy()
    koin, rincian = [], []
    totals, langka = {}, 0
    for i, det in enumerate(detections, start=1):
        x, y, w, h = det.bbox
        crop = img[y:y + h, x:x + w]
        crop_mask = None
        if det.mask is not None:
            cm = det.mask[y:y + h, x:x + w]
            if cm.size and cm.any():
                crop_mask = cm
        ident = recognizer.identify(crop, crop_mask) if crop.size else None
        radius = int(max(w, h) / 2)
        if ident is not None and ident.coin_id:
            coin = catalog.get(ident.coin_id)
            koin.append({
                "index": i, "bbox": [x, y, w, h], "coin_id": coin.id,
                "negara": coin.negara, "mata_uang": coin.mata_uang, "nominal": coin.nominal,
                "tahun": coin.tahun, "jenis": coin.jenis,
                "confidence": round(ident.confidence, 4), "metode": ident.metode,
            })
            if coin.jenis == "beredar":
                totals[coin.mata_uang] = totals.get(coin.mata_uang, 0) + coin.nominal
                nilai, label, color = coin.nominal, str(coin.nominal), (0, 200, 0)
            else:
                langka += 1
                nilai, label, color = 0, f"{coin.nominal} (Langka)", (0, 215, 255)
            rincian.append({
                "jenis": f"Rp {coin.nominal}" + (" (Langka)" if coin.jenis == "langka" else ""),
                "radius": radius, "nilai": nilai,
                "info": {
                    "tahun": coin.tahun or "?",
                    "bahan": coin.bahan or "?",
                    "sumber": f"{ident.metode} ({ident.confidence:.2f})",
                },
            })
            _draw_label(output, det.bbox, label, color)
        else:
            conf = ident.confidence if ident is not None else 0.0
            metode = ident.metode if ident is not None else "none"
            koin.append({
                "index": i, "bbox": [x, y, w, h], "coin_id": None,
                "jenis": "tidak_dikenal", "confidence": round(conf, 4), "metode": metode,
            })
            rincian.append({
                "jenis": "Tidak dikenal", "radius": radius, "nilai": 0,
                "info": {"tahun": "?", "bahan": "?", "sumber": metode},
            })
            _draw_label(output, det.bbox, "?", (0, 0, 255))
    ringkasan = {
        "jumlah_koin": len(koin),
        "total": [{"mata_uang": k, "nilai": v} for k, v in sorted(totals.items())],
        "langka": langka,
    }
    metode_rec = "Embedding" if recognizer.mode == "embedding" else "ORB (fallback)"
    edge = np.zeros_like(img)
    for det in detections:
        if det.mask is not None:
            edge[det.mask > 0] = (255, 255, 255)
    return {
        "status": "sukses",
        "metode": f"{detector_kind} + {metode_rec}",
        "ringkasan": ringkasan,
        "koin": koin,
        "total_rupiah": totals.get("IDR", 0),
        "jumlah_koin": len(koin),
        "data_rinci": rincian,
        "img_final": img_to_base64(output),
        "img_edge": img_to_base64(edge),
    }


@app.route('/proses', methods=['POST'])
def api_proses():
    mode = request.form.get('mode', 'biasa')
    img_bytes = None
    if 'camera_image' in request.form and request.form['camera_image']:
        img_bytes = request.form['camera_image'].encode('utf-8')
    elif 'file_gambar' in request.files:
        img_bytes = request.files['file_gambar'].read()

    if not img_bytes:
        return jsonify({"status": "gagal", "pesan": "Gambar kosong"}), 400

    try:
        img = decode_image(img_bytes)
        if img is None:
            return jsonify({"status": "gagal", "pesan": "File gambar tidak dapat dibaca"}), 400

        h, w = img.shape[:2]
        if w > 1000:
            img = cv2.resize(img, (1000, int(h * (1000 / w))))
        img = perbaiki_kualitas_citra(img)

        detections, det_kind = DETECTOR.detect(img, mode)
        if not detections:
            return jsonify({"status": "gagal", "pesan": "Tidak ada koin terdeteksi."})

        return jsonify(build_result(img, detections, RECOGNIZER, CATALOG, det_kind))
    except Exception as e:
        print("ERROR:", str(e))
        return jsonify({"status": "error", "pesan": str(e)}), 500


if __name__ == '__main__':
    app.run(debug=ENGINE_DEBUG, port=ENGINE_PORT, host=ENGINE_HOST)
