import argparse
import os

import torch
import torch.nn as nn
from torchvision.models import MobileNet_V3_Small_Weights, mobilenet_v3_small

HERE = os.path.dirname(os.path.abspath(__file__))
REPO = os.path.abspath(os.path.join(HERE, ".."))


class Embedder(nn.Module):
    def __init__(self, pretrained=True):
        super().__init__()
        weights = MobileNet_V3_Small_Weights.IMAGENET1K_V1 if pretrained else None
        backbone = mobilenet_v3_small(weights=weights)
        self.features = backbone.features
        self.pool = nn.AdaptiveAvgPool2d(1)

    def forward(self, x):
        x = self.features(x)
        x = self.pool(x)
        return torch.flatten(x, 1)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--out", default=os.path.join(REPO, "api", "models", "coin_embedder.onnx"))
    parser.add_argument("--no-pretrained", action="store_true")
    args = parser.parse_args()

    model = Embedder(pretrained=not args.no_pretrained).eval()
    os.makedirs(os.path.dirname(args.out), exist_ok=True)
    dummy = torch.randn(1, 3, 224, 224)
    kwargs = dict(
        input_names=["input"],
        output_names=["embedding"],
        opset_version=17,
        dynamic_axes=None,
    )
    try:
        torch.onnx.export(model, dummy, args.out, dynamo=False, **kwargs)
    except TypeError:
        torch.onnx.export(model, dummy, args.out, **kwargs)
    print(f"[INFO] Model embedder ONNX ditulis: {args.out}")


if __name__ == "__main__":
    main()
