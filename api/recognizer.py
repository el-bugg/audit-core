import os

import cv2
import numpy as np

EMBED_SIZE = 224
IMAGENET_MEAN = np.array([0.485, 0.456, 0.406], dtype=np.float32)
IMAGENET_STD = np.array([0.229, 0.224, 0.225], dtype=np.float32)
ORB_MIN_GOOD = 8
ROT_ANGLES = (0, 45, 90, 135, 180, 225, 270, 315)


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
        self.mean = np.zeros(0, dtype=np.float32)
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
                mean = data["mean"].astype(np.float32)
                cache_mtime = os.path.getmtime(cache_path)
                fresh = all(os.path.getmtime(p) <= cache_mtime for _, p in sources)
                fresh = fresh and set(ids) <= {c.id for c in self.catalog.entries()}
                if fresh and len(ids) > 0:
                    self.ids, self.vecs, self.mean = ids, vecs, mean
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
            raw = _norm_rows(np.stack(vecs).astype(np.float32))
            self.ids = ids
            if len(raw) >= 2:
                self.mean = raw.mean(axis=0)
                self.vecs = _norm_rows(raw - self.mean)
            else:
                self.mean = np.zeros(raw.shape[1], dtype=np.float32)
                self.vecs = raw
        if cache_path and ids:
            try:
                np.savez(cache_path, ids=np.array(ids), vecs=self.vecs, mean=self.mean)
            except OSError as e:
                print(f"[WARNING] Gagal menulis cache galeri: {e}")

    def _embed_rotated_scores(self, crop_bgr, mask):
        h, w = crop_bgr.shape[:2]
        best = None
        for angle in ROT_ANGLES:
            if angle == 0:
                img, m = crop_bgr, mask
            else:
                M = cv2.getRotationMatrix2D((w / 2.0, h / 2.0), angle, 1.0)
                img = cv2.warpAffine(crop_bgr, M, (w, h), borderValue=(255, 255, 255))
                m = cv2.warpAffine(mask, M, (w, h), flags=cv2.INTER_NEAREST, borderValue=0) if mask is not None else None
            q = self.backend.embed(img, m)
            q = q - self.mean
            n = np.linalg.norm(q)
            if n > 0:
                q = q / n
            scores = self.vecs @ q
            best = scores if best is None else np.maximum(best, scores)
        return best

    def identify(self, crop_bgr, mask=None):
        if self.backend is not None and len(self.ids) > 0:
            scores = self._embed_rotated_scores(crop_bgr, mask)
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
