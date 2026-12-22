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

    def _detect_yolo(self, img_bgr):
        h, w = img_bgr.shape[:2]
        p = int(round(max(h, w) * 0.1))
        padded = cv2.copyMakeBorder(img_bgr, p, p, p, p, cv2.BORDER_REPLICATE)
        dets = self.yolo.detect(padded, self.conf, self.iou)
        out = []
        for d in dets:
            x, y, bw, bh = d.bbox
            x1, y1 = max(0, x - p), max(0, y - p)
            x2, y2 = min(w, x + bw - p), min(h, y + bh - p)
            if x2 - x1 < 8 or y2 - y1 < 8:
                continue
            bw2, bh2 = x2 - x1, y2 - y1
            if max(bw2, bh2) / min(bw2, bh2) > 2.5:
                continue
            mask = d.mask[p:p + h, p:p + w].copy() if d.mask is not None else None
            out.append(Detection((x1, y1, bw2, bh2), d.skor, mask))
        return out

    def detect(self, img_bgr, mode="biasa"):
        if self.yolo is not None:
            try:
                return self._detect_yolo(img_bgr), "YOLO-seg"
            except Exception as e:
                print(f"[WARNING] Inferensi YOLO gagal, fallback klasik: {e}")
        if mode == "premium":
            return _detect_watershed(img_bgr), "Klasik (fallback)"
        return _detect_contour(img_bgr), "Klasik (fallback)"
