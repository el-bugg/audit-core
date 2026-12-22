# AuditCore Engine v2 (Fase 1) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pisahkan koin berhimpitan jadi per-instance (YOLO-seg + fallback klasik) dan kenali tiap koin lewat embedding retrieval terhadap katalog (dengan penolakan koin tak dikenal), menghasilkan response `koin` + `ringkasan` yang kompatibel dengan view lama.

**Architecture:** Engine Flask dipecah jadi modul `catalog.py` (katalog JSON + gambar), `recognizer.py` (embedding ONNX + galeri cosine, fallback ORB), `detector.py` (YOLO-seg ONNX + fallback klasik contour/watershed), dan `app.py` (orkestrasi HTTP + kontrak response). Pipeline training offline di `ml/` (generator sintetis + training YOLO + export embedder ONNX).

**Tech Stack:** Python 3.11, Flask, OpenCV, NumPy, onnxruntime; ultralytics/torch (training saja); pytest; Laravel existing.

**Spec:** `docs/superpowers/specs/2026-12-23-auditcore-engine-v2-design.md`

## Global Constraints

- Engine harus tetap jalan (fallback klasik + ORB) bila file model tidak ada/rusak.
- Tidak ada perubahan skema DB Laravel; `data_rinci`, `total_rupiah`, `jumlah_koin`, `img_final` tetap dikirim untuk kompatibilitas view.
- Koin tak dikenal tidak ditebak; tidak masuk `ringkasan.total`; ditandai `jenis: "tidak_dikenal"`.
- Koin `langka` tidak masuk total uang; dihitung di `ringkasan.langka`.
- Tidak ada layanan berbayar; runtime hanya CPU (`onnxruntime`).
- Repo remote milik `el-bugg`; commit saja, jangan push tanpa diminta.

---

### Task 1: Katalog koin + `api/catalog.py`

**Files:**
- Create: `api/catalog.py`
- Create: `api/catalog/coins.json`
- Create: `api/catalog/images/id-idr-{50,100,200,500,1000}/...` (salin dari `api/ref_coins/`)

**Interfaces:**
- Produces: `load_catalog(catalog_dir=None) -> Catalog`; `Catalog.get(coin_id) -> Coin|None`; `Catalog.entries() -> list[Coin]`; `Catalog.image_path(coin) -> list[str]`; `Coin` atribut: `id, negara, mata_uang, nominal, tahun, jenis, bahan, nama, gambar`.

- [ ] **Step 1: Tulis `api/catalog.py`** — seperti code block di bawah (validasi entri; entri buruk/duplikat/gambar hilang → skip + warning; `coins.json` tidak ada → katalog kosong + warning).
- [ ] **Step 2: Buat data katalog** — salin `api/ref_coins/*.jpg` ke `api/catalog/images/id-idr-<nominal>/001.jpg` (1000 punya 001 + 002); tulis `coins.json` dengan metadata yang sudah ada di `COIN_DB` lama (50: tahun/bahan `null`).
- [ ] **Step 3: Tes cepat** — `python -c "from catalog import load_catalog; c=load_catalog(); print(len(c.coins))"` dari `api/` → 5.
- [ ] **Step 4: Commit** `feat: add coin catalog module and seed catalog`.

```python
# api/catalog.py
import json
import os

DEFAULT_CATALOG_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "catalog")
VALID_JENIS = ("beredar", "langka")


class Coin:
    def __init__(self, data):
        self.id = data["id"]
        self.negara = data["negara"]
        self.mata_uang = data["mata_uang"]
        self.nominal = int(data["nominal"])
        self.tahun = data.get("tahun")
        self.jenis = data["jenis"]
        self.bahan = data.get("bahan")
        self.nama = data.get("nama") or f"{self.mata_uang} {self.nominal}"
        self.gambar = list(data.get("gambar", []))


class Catalog:
    def __init__(self, coins=None, base_dir=DEFAULT_CATALOG_DIR):
        self.coins = coins or {}
        self.base_dir = base_dir

    def get(self, coin_id):
        return self.coins.get(coin_id)

    def entries(self):
        return list(self.coins.values())

    def image_path(self, coin):
        return [os.path.join(self.base_dir, g) for g in coin.gambar]


def _validate_entry(entry, base_dir, seen):
    if not isinstance(entry, dict):
        return None, "entri bukan objek"
    coin_id = entry.get("id")
    if not isinstance(coin_id, str) or not coin_id.strip():
        return None, "id kosong"
    if coin_id in seen:
        return None, f"id duplikat: {coin_id}"
    if entry.get("jenis") not in VALID_JENIS:
        return None, f"jenis tidak valid: {entry.get('jenis')}"
    for key in ("negara", "mata_uang"):
        if not isinstance(entry.get(key), str) or not entry[key].strip():
            return None, f"{key} kosong"
    nominal = entry.get("nominal")
    if not isinstance(nominal, (int, float)) or isinstance(nominal, bool) or int(nominal) <= 0:
        return None, "nominal tidak valid"
    gambar = entry.get("gambar")
    if not isinstance(gambar, list) or not gambar:
        return None, "gambar kosong"
    for g in gambar:
        if not isinstance(g, str) or not os.path.isfile(os.path.join(base_dir, g)):
            return None, f"gambar tidak ditemukan: {g}"
    return Coin(entry), None


def load_catalog(catalog_dir=None):
    catalog_dir = catalog_dir or os.environ.get("ENGINE_CATALOG_DIR", DEFAULT_CATALOG_DIR)
    path = os.path.join(catalog_dir, "coins.json")
    coins = {}
    try:
        with open(path, "r", encoding="utf-8") as f:
            raw = json.load(f)
    except (OSError, ValueError) as e:
        print(f"[WARNING] Katalog tidak dapat dimuat ({path}): {e}")
        return Catalog(coins, catalog_dir)

    entries = raw.get("koin", []) if isinstance(raw, dict) else []
    if not isinstance(entries, list):
        entries = []
    for entry in entries:
        coin, err = _validate_entry(entry, catalog_dir, coins)
        if err:
            print(f"[WARNING] Entri katalog dilewati: {err}")
            continue
        coins[coin.id] = coin
    print(f"[INFO] Katalog dimuat: {len(coins)} koin dari {len(entries)} entri")
    return Catalog(coins, catalog_dir)
```

---

### Task 2: `api/recognizer.py` (embedding retrieval + fallback ORB + cache galeri)

**Files:**
- Create: `api/recognizer.py`

**Interfaces:**
- Produces: `EmbeddingBackend(model_path)` dengan `.embed(crop_bgr, mask=None) -> np.ndarray(1D, L2-normalized)`; `Recognizer(catalog, backend=None, threshold=0.80, cache_path=None, orb_min_good=8)` dengan `.mode` (`"embedding"|"orb"`) dan `.identify(crop_bgr, mask=None) -> Identification(coin_id|None, confidence, metode, alternatif)`.

- [ ] **Step 1: Tulis `api/recognizer.py`** — preprocess 224×224 ImageNet norm; galeri = semua gambar katalog; cosine similarity; `best < threshold → coin_id None`; cache `gallery.npz` (rebuild bila gambar lebih baru); ORB fallback bila backend tidak ada/galeri kosong.
- [ ] **Step 2: Commit** `feat: add embedding coin recognizer with ORB fallback`.

```python
# api/recognizer.py
import os

import cv2
import numpy as np

EMBED_SIZE = 224
IMAGENET_MEAN = np.array([0.485, 0.456, 0.406], dtype=np.float32)
IMAGENET_STD = np.array([0.229, 0.224, 0.225], dtype=np.float32)
ORB_MIN_GOOD = 8


class Identification:
    def __init__(self, coin_id=None, confidence=0.0, metode="embedding", alternatif=None):
        self.coin_id = coin_id
        self.confidence = float(confidence)
        self.metode = metode
        self.alternatif = alternatif or []


def preprocess_embedding(crop_bgr, mask=None):
    if mask is not None and mask.shape[:2] == crop_bgr.shape[:2]:
        crop_bgr = np.where(mask[..., None] > 0, crop_bgr, 255).astype(np.uint8)
    img = cv2.resize(crop_bgr, (EMBED_SIZE, EMBED_SIZE), interpolation=cv2.INTER_AREA)
    img = cv2.cvtColor(img, cv2.COLOR_BGR2RGB).astype(np.float32) / 255.0
    img = (img - IMAGENET_MEAN) / IMAGENET_STD
    return np.transpose(img, (2, 0, 1))[None].astype(np.float32)


def _norm_rows(a):
    n = np.linalg.norm(a, axis=1, keepdims=True)
    n[n == 0] = 1
    return a / n


class EmbeddingBackend:
    def __init__(self, model_path):
        import onnxruntime as ort
        self.session = ort.InferenceSession(model_path, providers=["CPUExecutionProvider"])
        self.input_name = self.session.get_inputs()[0].name
        self.output_name = self.session.get_outputs()[0].name

    def embed(self, crop_bgr, mask=None):
        x = preprocess_embedding(crop_bgr, mask)
        out = self.session.run([self.output_name], {self.input_name: x})[0]
        v = np.asarray(out, dtype=np.float32).reshape(-1)
        n = np.linalg.norm(v)
        return v / n if n > 0 else v


class Recognizer:
    def __init__(self, catalog, backend=None, threshold=0.80, cache_path=None, orb_min_good=ORB_MIN_GOOD):
        self.catalog = catalog
        self.backend = backend
        self.threshold = float(threshold)
        self.orb_min_good = int(orb_min_good)
        self.ids = []
        self.vecs = np.zeros((0, 0), dtype=np.float32)
        self._orb = cv2.ORB_create(nfeatures=1000)
        self._orb_refs = None
        if backend is not None:
            self._load_or_build_gallery(cache_path)

    @property
    def mode(self):
        return "embedding" if (self.backend is not None and len(self.ids) > 0) else "orb"

    def _sources(self):
        out = []
        for coin in self.catalog.entries():
            for p in self.catalog.image_path(coin):
                out.append((coin.id, p))
        return out

    def _load_or_build_gallery(self, cache_path):
        sources = self._sources()
        if not sources:
            return
        if cache_path and os.path.isfile(cache_path):
            try:
                data = np.load(cache_path, allow_pickle=False)
                ids = list(data["ids"])
                vecs = data["vecs"].astype(np.float32)
                cache_mtime = os.path.getmtime(cache_path)
                fresh = all(os.path.getmtime(p) <= cache_mtime for _, p in sources)
                fresh = fresh and set(ids) <= {c.id for c in self.catalog.entries()}
                if fresh and len(ids) > 0:
                    self.ids, self.vecs = ids, vecs
                    return
            except Exception as e:
                print(f"[WARNING] Cache galeri tidak terbaca, dibangun ulang: {e}")
        ids, vecs = [], []
        for coin_id, path in sources:
            img = cv2.imread(path)
            if img is None:
                print(f"[WARNING] Gambar katalog tidak terbaca: {path}")
                continue
            ids.append(coin_id)
            vecs.append(self.backend.embed(img))
        if vecs:
            self.ids = ids
            self.vecs = _norm_rows(np.stack(vecs).astype(np.float32))
        if cache_path and ids:
            try:
                np.savez(cache_path, ids=np.array(ids), vecs=self.vecs)
            except OSError as e:
                print(f"[WARNING] Gagal menulis cache galeri: {e}")

    def identify(self, crop_bgr, mask=None):
        if self.backend is not None and len(self.ids) > 0:
            q = self.backend.embed(crop_bgr, mask)
            scores = self.vecs @ q
            order = np.argsort(-scores)
            alt = [(self.ids[i], float(scores[i])) for i in order[:3]]
            best_id, best_score = self.ids[order[0]], float(scores[order[0]])
            if best_score >= self.threshold:
                return Identification(best_id, best_score, "embedding", alt)
            return Identification(None, best_score, "embedding", alt)
        return self._identify_orb(crop_bgr, mask)

    def _orb_refs_cache(self):
        if self._orb_refs is not None:
            return self._orb_refs
        refs = []
        for coin in self.catalog.entries():
            for p in self.catalog.image_path(coin):
                img = cv2.imread(p, cv2.IMREAD_GRAYSCALE)
                if img is None:
                    continue
                _, des = self._orb.detectAndCompute(img, None)
                if des is not None and len(des) >= 2:
                    refs.append((coin.id, des))
        self._orb_refs = refs
        return refs

    def _identify_orb(self, crop_bgr, mask=None):
        refs = self._orb_refs_cache()
        if not refs:
            return Identification(None, 0.0, "orb")
        gray = cv2.cvtColor(crop_bgr, cv2.COLOR_BGR2GRAY)
        _, des = self._orb.detectAndCompute(gray, mask)
        if des is None or len(des) < 2:
            return Identification(None, 0.0, "orb")
        matcher = cv2.BFMatcher(cv2.NORM_HAMMING)
        scores = {}
        for coin_id, ref_des in refs:
            try:
                pairs = matcher.knnMatch(ref_des, des, k=2)
            except cv2.error:
                continue
            good = sum(1 for p in pairs if len(p) == 2 and p[0].distance < 0.75 * p[1].distance)
            scores[coin_id] = max(scores.get(coin_id, 0), good)
        if not scores:
            return Identification(None, 0.0, "orb")
        ranked = sorted(scores.items(), key=lambda kv: -kv[1])
        best_id, best_good = ranked[0]
        alt = [(k, min(1.0, v / 30.0)) for k, v in ranked[:3]]
        conf = min(1.0, best_good / 30.0)
        if best_good >= self.orb_min_good:
            return Identification(best_id, conf, "orb", alt)
        return Identification(None, conf, "orb", alt)
```

---

### Task 3: `api/detector.py` (YOLO-seg ONNX + fallback klasik)

**Files:**
- Create: `api/detector.py`

**Interfaces:**
- Produces: `Detection(bbox=(x,y,w,h), skor, mask)`; `Detector(model_path=None, conf=0.25, iou=0.5)` dengan `.kind` (`"YOLO-seg"|"Klasik (fallback)"`) dan `.detect(img_bgr, mode="biasa") -> (list[Detection], str kind)`; helper `nms_boxes(boxes, scores, iou_thr)`.

- [ ] **Step 1: Tulis `api/detector.py`** — YoloDetector: letterbox ke input ONNX, parse output `[1, 4+nc+32, N]` (+ protos `outputs[1]` untuk mask; gagal → mask ellipse), NMS; klasik: `_detect_contour` (adaptive threshold + contour, pengganti `process_biasa`) dan `_detect_watershed` (pengganti `process_watershed_orb`), tanpa fallback radius.
- [ ] **Step 2: Commit** `feat: add coin detector with YOLO ONNX and classical fallback`.

```python
# api/detector.py
import os

import cv2
import numpy as np

DEFAULT_MODEL_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "models", "coin_detector.onnx")
DEFAULT_CONF = 0.25
DEFAULT_IOU = 0.5


class Detection:
    def __init__(self, bbox, skor=1.0, mask=None):
        self.bbox = tuple(int(v) for v in bbox)
        self.skor = float(skor)
        self.mask = mask


def ellipse_mask(shape, bbox):
    h, w = shape[:2]
    x, y, bw, bh = bbox
    m = np.zeros((h, w), dtype=np.uint8)
    cv2.ellipse(m, (x + bw // 2, y + bh // 2), (max(1, bw // 2), max(1, bh // 2)), 0, 0, 360, 255, -1)
    return m


def nms_boxes(boxes, scores, iou_thr=0.5):
    if not boxes:
        return []
    x1 = np.array([b[0] for b in boxes], np.float32)
    y1 = np.array([b[1] for b in boxes], np.float32)
    x2 = x1 + np.array([b[2] for b in boxes], np.float32)
    y2 = y1 + np.array([b[3] for b in boxes], np.float32)
    areas = np.maximum(1e-6, (x2 - x1) * (y2 - y1))
    order = np.argsort(-np.asarray(scores, np.float32))
    keep = []
    while order.size > 0:
        i = order[0]
        keep.append(int(i))
        if order.size == 1:
            break
        xx1 = np.maximum(x1[i], x1[order[1:]])
        yy1 = np.maximum(y1[i], y1[order[1:]])
        xx2 = np.minimum(x2[i], x2[order[1:]])
        yy2 = np.minimum(y2[i], y2[order[1:]])
        inter = np.maximum(0, xx2 - xx1) * np.maximum(0, yy2 - yy1)
        iou = inter / (areas[i] + areas[order[1:]] - inter + 1e-9)
        order = order[1:][iou <= iou_thr]
    return keep


def letterbox(img, size):
    h, w = img.shape[:2]
    scale = min(size / w, size / h)
    nw, nh = int(round(w * scale)), int(round(h * scale))
    resized = cv2.resize(img, (nw, nh))
    canvas = np.full((size, size, 3), 114, dtype=np.uint8)
    dx, dy = (size - nw) // 2, (size - nh) // 2
    canvas[dy:dy + nh, dx:dx + nw] = resized
    return canvas, scale, dx, dy


class YoloDetector:
    def __init__(self, model_path):
        import onnxruntime as ort
        self.session = ort.InferenceSession(model_path, providers=["CPUExecutionProvider"])
        inp = self.session.get_inputs()[0]
        self.input_name = inp.name
        shape = inp.shape
        h = shape[2] if isinstance(shape[2], int) else 640
        w = shape[3] if isinstance(shape[3], int) else 640
        self.input_hw = (int(h), int(w))
        self.output_names = [o.name for o in self.session.get_outputs()]

    def _proto_masks(self, protos, coeffs, size, dx, dy, scale, orig_hw, boxes):
        masks = []
        ph, pw = protos.shape[2], protos.shape[3]
        flat = protos[0].reshape(protos.shape[1], -1)
        for coeff, bbox in zip(coeffs, boxes):
            x, y, bw, bh = bbox
            m = 1.0 / (1.0 + np.exp(-(coeff @ flat)))
            m = m.reshape(ph, pw)
            m = cv2.resize(m, (size, size))
            bx1 = int(round(x * scale + dx)); by1 = int(round(y * scale + dy))
            bx2 = int(round((x + bw) * scale + dx)); by2 = int(round((y + bh) * scale + dy))
            sub = m[max(0, by1):max(1, by2), max(0, bx1):max(1, bx2)]
            if sub.size == 0:
                masks.append(ellipse_mask(orig_hw, bbox))
                continue
            sub = cv2.resize(sub, (bw, bh))
            full = np.zeros(orig_hw, dtype=np.uint8)
            full[y:y + bh, x:x + bw] = (sub > 0.5).astype(np.uint8) * 255
            masks.append(full)
        return masks

    def detect(self, img_bgr, conf=DEFAULT_CONF, iou=DEFAULT_IOU):
        ih, iw = self.input_hw
        size = max(ih, iw)
        lb, scale, dx, dy = letterbox(img_bgr, size)
        blob = cv2.cvtColor(lb, cv2.COLOR_BGR2RGB).astype(np.float32) / 255.0
        blob = np.transpose(blob, (2, 0, 1))[None]
        outputs = self.session.run(self.output_names, {self.input_name: blob})
        pred = outputs[0]
        if pred.ndim == 3:
            pred = pred[0]
        if pred.shape[0] < pred.shape[1]:
            pred = pred.T
        protos = outputs[1] if len(outputs) > 1 and outputs[1].ndim == 4 else None
        n_coeff = protos.shape[1] if protos is not None else 0
        cls_scores = pred[:, 4:pred.shape[1] - n_coeff].max(axis=1)
        H, W = img_bgr.shape[:2]
        cand_boxes, cand_scores, cand_coeffs = [], [], []
        for idx in np.where(cls_scores >= conf)[0]:
            cx, cy, bw, bh = pred[idx, :4]
            x1 = (cx - bw / 2 - dx) / scale
            y1 = (cy - bh / 2 - dy) / scale
            x2 = (cx + bw / 2 - dx) / scale
            y2 = (cy + bh / 2 - dy) / scale
            x1, y1 = max(0, int(round(x1))), max(0, int(round(y1)))
            x2, y2 = min(W, int(round(x2))), min(H, int(round(y2)))
            if x2 - x1 < 2 or y2 - y1 < 2:
                continue
            cand_boxes.append((x1, y1, x2 - x1, y2 - y1))
            cand_scores.append(float(cls_scores[idx]))
            if n_coeff:
                cand_coeffs.append(pred[idx, -n_coeff:])
        keep = nms_boxes(cand_boxes, cand_scores, iou)
        boxes = [cand_boxes[i] for i in keep]
        scores = [cand_scores[i] for i in keep]
        masks = None
        if protos is not None and cand_coeffs:
            try:
                masks = self._proto_masks(protos, [cand_coeffs[i] for i in keep], size, dx, dy, scale, (H, W), boxes)
            except Exception as e:
                print(f"[WARNING] Gagal menyusun mask proto, pakai ellipse: {e}")
        dets = []
        for j, (bbox, score) in enumerate(zip(boxes, scores)):
            mask = masks[j] if masks is not None else ellipse_mask((H, W), bbox)
            dets.append(Detection(bbox, score, mask))
        return dets


def _detect_contour(img_bgr):
    gray = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2GRAY)
    blurred = cv2.GaussianBlur(gray, (15, 15), 0)
    thresh = cv2.adaptiveThreshold(blurred, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, 11, 2)
    contours, _ = cv2.findContours(thresh, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    h, w = gray.shape
    dets = []
    for cnt in contours:
        if cv2.contourArea(cnt) <= 1000:
            continue
        (x, y), radius = cv2.minEnclosingCircle(cnt)
        x1, y1 = max(0, int(x - radius)), max(0, int(y - radius))
        x2, y2 = min(w, int(x + radius)), min(h, int(y + radius))
        if x2 - x1 < 2 or y2 - y1 < 2:
            continue
        bbox = (x1, y1, x2 - x1, y2 - y1)
        mask = np.zeros((h, w), dtype=np.uint8)
        cv2.circle(mask, (int(x), int(y)), int(radius), 255, -1)
        dets.append(Detection(bbox, 1.0, mask))
    return dets


def _detect_watershed(img_bgr):
    inv_gamma = 1.0 / 1.5
    table = np.array([((i / 255.0) ** inv_gamma) * 255 for i in np.arange(0, 256)]).astype("uint8")
    img_gamma = cv2.LUT(img_bgr, table)
    gray = cv2.cvtColor(img_gamma, cv2.COLOR_BGR2GRAY)
    blurred = cv2.GaussianBlur(gray, (21, 21), 0)
    _, thresh = cv2.threshold(blurred, 0, 255, cv2.THRESH_BINARY_INV + cv2.THRESH_OTSU)
    kernel = np.ones((3, 3), np.uint8)
    closing = cv2.morphologyEx(thresh, cv2.MORPH_CLOSE, kernel, iterations=3)
    opening = cv2.morphologyEx(closing, cv2.MORPH_OPEN, kernel, iterations=2)
    sure_bg = cv2.dilate(opening, kernel, iterations=3)
    dist_transform = cv2.distanceTransform(opening, cv2.DIST_L2, 5)
    _, sure_fg = cv2.threshold(dist_transform, 0.15 * dist_transform.max(), 255, 0)
    sure_fg = np.uint8(sure_fg)
    unknown = cv2.subtract(sure_bg, sure_fg)
    _, markers = cv2.connectedComponents(sure_fg)
    markers = markers + 1
    markers[unknown == 255] = 0
    markers = cv2.watershed(img_gamma, markers)
    h, w = gray.shape
    dets = []
    for label in np.unique(markers):
        if label <= 1:
            continue
        mask = np.zeros((h, w), dtype=np.uint8)
        mask[markers == label] = 255
        cnts, _ = cv2.findContours(mask.copy(), cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        if not cnts:
            continue
        c = max(cnts, key=cv2.contourArea)
        (x, y), radius = cv2.minEnclosingCircle(c)
        if radius < 18:
            continue
        x1, y1 = max(0, int(x - radius)), max(0, int(y - radius))
        x2, y2 = min(w, int(x + radius)), min(h, int(y + radius))
        if x2 - x1 < 2 or y2 - y1 < 2:
            continue
        circle = np.zeros((h, w), dtype=np.uint8)
        cv2.circle(circle, (int(x), int(y)), int(radius), 255, -1)
        dets.append(Detection((x1, y1, x2 - x1, y2 - y1), 1.0, circle))
    return dets


class Detector:
    def __init__(self, model_path=None, conf=DEFAULT_CONF, iou=DEFAULT_IOU):
        self.conf, self.iou = conf, iou
        self.yolo = None
        self.kind = "Klasik (fallback)"
        if model_path and os.path.isfile(model_path):
            try:
                self.yolo = YoloDetector(model_path)
                self.kind = "YOLO-seg"
                print("[INFO] Model detector YOLO-seg BERHASIL dimuat.")
            except Exception as e:
                print(f"[WARNING] Model detector gagal dimuat, pakai fallback klasik: {e}")
        else:
            print(f"[WARNING] Model detector '{model_path}' tidak ditemukan, pakai fallback klasik.")

    def detect(self, img_bgr, mode="biasa"):
        if self.yolo is not None:
            try:
                return self.yolo.detect(img_bgr, self.conf, self.iou), "YOLO-seg"
            except Exception as e:
                print(f"[WARNING] Inferensi YOLO gagal, fallback klasik: {e}")
        if mode == "premium":
            return _detect_watershed(img_bgr), "Klasik (fallback)"
        return _detect_contour(img_bgr), "Klasik (fallback)"
```

---

### Task 4: Integrasi `api/app.py` (kontrak response baru)

**Files:**
- Modify: `api/app.py` (tulis ulang; fungsi `decode_image`, `img_to_base64`, `perbaiki_kualitas_citra` dipertahankan; hapus `COIN_DB`, `load_references`, `match_coin`, `klasifikasi_radius`, `process_biasa`, `process_watershed_orb`).

**Interfaces:**
- Consumes: `load_catalog`, `Recognizer`, `EmbeddingBackend`, `Detector`.
- Produces: `POST /proses` → `{status, metode, ringkasan, koin, total_rupiah, jumlah_koin, data_rinci, img_final, img_edge}`; `build_result(img, detections, recognizer, catalog, detector_kind) -> dict`.

- [ ] **Step 1: Tulis ulang `api/app.py`** sesuai code block Task 4 (env: `ENGINE_CATALOG_DIR`, `ENGINE_DET_MODEL_PATH`, `ENGINE_EMBED_MODEL_PATH`, `ENGINE_DET_CONF`, `ENGINE_DET_IOU`, `ENGINE_MATCH_THRESHOLD`, plus env lama).
- [ ] **Step 2: Smoke test** — jalankan engine, POST gambar ref_coins/500.jpg → JSON `status=sukses`, `koin` non-kosong, `data_rinci` ada.
- [ ] **Step 3: Commit** `feat: wire detector, recognizer and catalog into /proses`.

```python
# api/app.py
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
MATCH_THRESHOLD = float(os.environ.get("ENGINE_MATCH_THRESHOLD", "0.80"))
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
```

---

### Task 5: Test suite engine (`api/tests/`)

**Files:**
- Create: `api/tests/conftest.py`, `api/tests/test_catalog.py`, `api/tests/test_recognizer.py`, `api/tests/test_detector.py`, `api/tests/test_synthetic.py`, `api/tests/test_app.py`

- [ ] **Step 1: Install pytest** di `.venv`: `.venv/Scripts/python.exe -m pip install pytest`.
- [ ] **Step 2: Tulis test** — conftest menambah `api/` ke `sys.path` dan set env model path ke file tidak ada sebelum import app (uji fallback); test_catalog (entri valid/duplikat/jenis salah/gambar hilang); test_recognizer (FakeBackend → match, threshold → None, cache dibuat); test_detector (nms_boxes, ellipse_mask, classical fallback deteksi 2 objek, Detector kind dengan model tidak ada); test_synthetic (make_sample label polygon dalam batas 0..1 dan jumlah label == jumlah koin); test_app (POST tidak ada koin → status gagal; bytes invalid → 400; scene sintetis 2 koin → sukses, keys lengkap, `data_rinci` kompatibel, `ringkasan.total` konsisten).
- [ ] **Step 3: Jalankan** `pytest api/tests -v` dari root repo → semua PASS.
- [ ] **Step 4: Commit** `test: add engine test suite for catalog, recognizer, detector, app`.

Kunci test:

```python
# api/tests/test_app.py (inti)
import io, os, sys
import cv2, numpy as np

def _post_jpeg(client, img):
    ok, buf = cv2.imencode(".jpg", img)
    data = {"mode": "biasa", "file_gambar": (io.BytesIO(buf.tobytes()), "t.jpg")}
    return client.post("/proses", data=data, content_type="multipart/form-data")

def test_no_coin_returns_gagal(app_module):
    client = app_module.app.test_client()
    blank = np.full((300, 300, 3), 20, np.uint8)
    resp = _post_jpeg(client, blank)
    body = resp.get_json()
    assert body["status"] == "gagal"

def test_invalid_bytes_400(app_module):
    client = app_module.app.test_client()
    resp = client.post("/proses", data={"mode": "biasa", "file_gambar": (io.BytesIO(b"notimage"), "x.jpg")}, content_type="multipart/form-data")
    assert resp.status_code == 400

def test_two_coins_success_contract(app_module):
    client = app_module.app.test_client()
    img = np.full((300, 300, 3), 30, np.uint8)
    cv2.circle(img, (90, 150), 55, (200, 200, 200), -1)
    cv2.circle(img, (210, 150), 55, (200, 200, 200), -1)
    body = _post_jpeg(client, img).get_json()
    assert body["status"] == "sukses"
    for key in ("metode", "ringkasan", "koin", "total_rupiah", "jumlah_koin", "data_rinci", "img_final"):
        assert key in body
    assert body["ringkasan"]["jumlah_koin"] == len(body["koin"])
    for item in body["data_rinci"]:
        assert {"jenis", "nilai", "info"} <= set(item)
```

(Catatan: scene 2 lingkaran terisi harus terdeteksi oleh fallback kontur; bila gagal, ganti gambar test dengan koin katalog yang ditempel pada latar kontras.)

---

### Task 6: Pipeline data & training (`ml/`)

**Files:**
- Create: `ml/synthetic.py`, `ml/train_detector.py`, `ml/requirements-train.txt`, `ml/export_embedder.py`
- Modify: `.gitignore` (tambah `.venv-train`, `ml/dataset`, `api/catalog/gallery.npz`, `api/models/` tidak di-ignore karena model dikirim — kecuali ukuran berlebihan; simpan model), `.dockerignore` (tambah `.venv-train`, `ml/dataset`)

- [ ] **Step 1: Tulis `ml/synthetic.py`** — `coin_mask`, `random_background`, `paste_coin`, `make_sample(pool, rng, size=640, min_coins=1, max_coins=8, overlap_prob=0.5) -> (canvas, polygons)`, `yolo_label_lines(polygons, size)`, CLI `--catalog api/catalog --out ml/dataset --train 200 --val 40 --seed 42`.
- [ ] **Step 2: Tulis `ml/train_detector.py`** — ultralytics YOLO `yolov8n-seg.pt`, train CPU (`imgsz=320`, `epochs=12`, `batch=4`, `workers=0`), export ONNX `imgsz=640` → `api/models/coin_detector.onnx`.
- [ ] **Step 3: Tulis `ml/export_embedder.py`** — torchvision MobileNetV3-Small features (truncated) → `api/models/coin_embedder.onnx`.
- [ ] **Step 4: `.venv-train`** — buat venv, install `torch torchvision` CPU + `ultralytics` + `onnx` + `onnxruntime`; hasilkan dataset; latih; ekspor model.
- [ ] **Step 5: Commit** `feat: add ml synthetic dataset pipeline and training scripts` + `feat: add trained detector and embedder ONNX models`.

`ml/synthetic.py` kode inti (semua fungsi nyata, tanpa placeholder) mengikuti alur `coin_mask → random_background → paste_coin (transformasi + polygon dari kontur mask) → make_sample → yolo_label_lines`; CLI menulis `images/{train,val}`, `labels/{train,val}`, dan `data.yaml`.

---

### Task 7: Kalibrasi threshold & verifikasi model nyata

**Files:**
- Create: `ml/calibrate.py` (matriks cosine similarity antar gambar katalog + evaluasi detektor pada 6 gambar ref_coins: jumlah deteksi harus 1 per gambar)
- Modify (bila perlu): default `MATCH_THRESHOLD` di `api/app.py` sesuai hasil kalibrasi.

- [ ] **Step 1: Jalankan `ml/calibrate.py`** → catat similarity within/between coin, pilih threshold yang memisahkan (jika default 0.80 tidak memisahkan, sesuaikan default + update docs `.env.example` `AUDIT_ENGINE_URL` tidak berubah; tambah komentar di spec? Tidak perlu).
- [ ] **Step 2: Verifikasi** endpoint dengan model aktif: upload `api/ref_coins/500.jpg` → `koin[0].nominal == 500`, `metode` mengandung `YOLO-seg` dan `Embedding`.
- [ ] **Step 3: Commit** perubahan kalibrasi.

---

### Task 8: Dependensi, Docker, E2E Laravel, final check

**Files:**
- Modify: `requirements.txt` (tambah `onnxruntime`), `.dockerignore`, `.gitignore`

- [ ] **Step 1: Update `requirements.txt`** → `Flask`, `opencv-contrib-python-headless`, `numpy`, `onnxruntime`.
- [ ] **Step 2: E2E via Laravel** — jalankan engine (port 5001) + Laravel PHP 8.4 built-in server (port 8000), POST gambar via Python urllib: pastikan 200, view memuat nominal baru, `Ringkasan`/`data_rinci` OK; matikan server.
- [ ] **Step 3: Commit** `chore: add onnxruntime runtime dependency and ignore training artifacts`.

---

## Self-Review Notes

- Semua requirement spec terpetakan: katalog (Task 1), recognizer+unknown threshold (Task 2), detector+fallback (Task 3), kontrak response & error (Task 4), pengujian (Task 5), data/ML (Task 6), kalibrasi/model (Task 7), dependensi/Docker/E2E (Task 8).
- Catatan risiko yang harus dilaporkan jujur: tidak ada foto nyata berlabel untuk validasi hold-out; metrik nyata diukur pada foto referensi & data sintetis sampai pengguna menyediakan foto lapangan.
