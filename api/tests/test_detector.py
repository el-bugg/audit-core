import os

import cv2
import numpy as np

from detector import Detector, Detection, ellipse_mask, letterbox, nms_boxes


def test_nms_boxes_suppresses_overlap():
    boxes = [(0, 0, 100, 100), (5, 5, 100, 100), (200, 200, 50, 50)]
    scores = [0.9, 0.8, 0.7]
    keep = nms_boxes(boxes, scores, iou_thr=0.5)
    assert keep == [0, 2]


def test_nms_boxes_empty():
    assert nms_boxes([], []) == []


def test_ellipse_mask():
    m = ellipse_mask((100, 100), (20, 20, 60, 40))
    assert m.shape == (100, 100)
    assert m[40, 50] == 255
    assert m[0, 0] == 0


def test_letterbox_preserves_aspect():
    img = np.zeros((200, 400, 3), np.uint8)
    canvas, scale, dx, dy = letterbox(img, 640)
    assert canvas.shape == (640, 640, 3)
    assert scale == 1.6
    assert dx == 0 and dy == 160


def test_detector_missing_model_falls_back_to_classical():
    det = Detector("/tidak/ada/model.onnx")
    assert det.yolo is None
    assert det.kind == "Klasik (fallback)"
    img = np.full((300, 300, 3), 30, np.uint8)
    cv2.circle(img, (70, 150), 45, (200, 200, 200), -1)
    cv2.circle(img, (230, 150), 45, (200, 200, 200), -1)
    dets, kind = det.detect(img, "biasa")
    assert kind == "Klasik (fallback)"
    assert len(dets) == 2
    assert all(isinstance(d, Detection) and d.mask is not None for d in dets)


def test_detector_blank_image_no_detections():
    det = Detector(None)
    dets, kind = det.detect(np.full((300, 300, 3), 20, np.uint8), "biasa")
    assert dets == []
    assert kind == "Klasik (fallback)"
