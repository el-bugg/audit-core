import argparse
import os
import shutil

from ultralytics import YOLO

HERE = os.path.dirname(os.path.abspath(__file__))
REPO = os.path.abspath(os.path.join(HERE, ".."))


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--data", default=os.path.join(HERE, "dataset", "data.yaml"))
    parser.add_argument("--weights", default="yolov8n-seg.pt")
    parser.add_argument("--epochs", type=int, default=12)
    parser.add_argument("--imgsz", type=int, default=320)
    parser.add_argument("--batch", type=int, default=4)
    parser.add_argument("--export-imgsz", type=int, default=640)
    parser.add_argument("--device", default="cpu")
    parser.add_argument("--project", default=os.path.join(HERE, "runs"))
    parser.add_argument("--name", default="coin_detector")
    parser.add_argument("--out", default=os.path.join(REPO, "api", "models", "coin_detector.onnx"))
    args = parser.parse_args()

    model = YOLO(args.weights)
    model.train(
        data=args.data,
        epochs=args.epochs,
        imgsz=args.imgsz,
        batch=args.batch,
        workers=0,
        device=args.device,
        project=args.project,
        name=args.name,
        exist_ok=True,
    )
    weights_dir = os.path.join(args.project, args.name, "weights")
    best = os.path.join(weights_dir, "best.pt")
    if not os.path.isfile(best):
        best = os.path.join(weights_dir, "last.pt")

    exported = YOLO(best).export(format="onnx", imgsz=args.export_imgsz, opset=17, simplify=False, dynamic=False)
    os.makedirs(os.path.dirname(args.out), exist_ok=True)
    shutil.copyfile(str(exported), args.out)
    print(f"[INFO] Model detektor ONNX ditulis: {args.out}")


if __name__ == "__main__":
    main()
