import os
import json
import numpy as np
import tensorflow as tf

PROJECT_DIR = r"c:\Users\algha\Desktop\STCS\Comp.CAFE\Sighncafe"
H5_PATH = os.path.join(PROJECT_DIR, "models", "alphabet_model.h5")
OUT_DIR = os.path.join(PROJECT_DIR, "models", "tfjs_alphabet_model")


def keras2_layer_config(layer, is_first=False):
    cls_name = layer.__class__.__name__
    cfg = layer.get_config()

    if cls_name == "Dense":
        out = {
            "name": cfg["name"],
            "trainable": bool(cfg.get("trainable", True)),
            "dtype": "float32",
            "units": int(cfg["units"]),
            "activation": cfg.get("activation", "linear"),
            "use_bias": bool(cfg.get("use_bias", True)),
            "kernel_initializer": {"class_name": "GlorotUniform", "config": {"seed": None}},
            "bias_initializer": {"class_name": "Zeros", "config": {}},
            "kernel_regularizer": None,
            "bias_regularizer": None,
            "activity_regularizer": None,
            "kernel_constraint": None,
            "bias_constraint": None,
        }
        if is_first:
            out["batch_input_shape"] = [None, 72]
        return {"class_name": "Dense", "config": out}

    if cls_name == "BatchNormalization":
        axis = cfg.get("axis", -1)
        if isinstance(axis, int):
            axis = [1] if axis in (-1, 1) else [axis]
        out = {
            "name": cfg["name"],
            "trainable": bool(cfg.get("trainable", True)),
            "dtype": "float32",
            "axis": axis,
            "momentum": float(cfg.get("momentum", 0.99)),
            "epsilon": float(cfg.get("epsilon", 0.001)),
            "center": bool(cfg.get("center", True)),
            "scale": bool(cfg.get("scale", True)),
            "beta_initializer": {"class_name": "Zeros", "config": {}},
            "gamma_initializer": {"class_name": "Ones", "config": {}},
            "moving_mean_initializer": {"class_name": "Zeros", "config": {}},
            "moving_variance_initializer": {"class_name": "Ones", "config": {}},
            "beta_regularizer": None,
            "gamma_regularizer": None,
            "beta_constraint": None,
            "gamma_constraint": None,
        }
        return {"class_name": "BatchNormalization", "config": out}

    if cls_name == "Dropout":
        out = {
            "name": cfg["name"],
            "trainable": bool(cfg.get("trainable", True)),
            "dtype": "float32",
            "rate": float(cfg["rate"]),
            "noise_shape": None,
            "seed": None,
        }
        return {"class_name": "Dropout", "config": out}

    raise ValueError(f"Unsupported layer type: {cls_name}")


def main():
    model = tf.keras.models.load_model(H5_PATH)
    os.makedirs(OUT_DIR, exist_ok=True)

    layers_config = []
    weight_specs = []
    weight_bytes = []

    first_trainable = True
    for layer in model.layers:
        if layer.__class__.__name__ == "InputLayer":
            continue
        layers_config.append(keras2_layer_config(layer, is_first=first_trainable))
        first_trainable = False

        for w in layer.weights:
            arr = w.numpy().astype(np.float32)
            w_short = w.name.split(":")[0]
            w_name = w_short if "/" in w_short else f"{layer.name}/{w_short}"
            weight_specs.append({
                "name": w_name,
                "shape": list(arr.shape),
                "dtype": "float32",
            })
            weight_bytes.append(arr.tobytes())

    with open(os.path.join(OUT_DIR, "group1-shard1of1.bin"), "wb") as f:
        for b in weight_bytes:
            f.write(b)

    model_json = {
        "format": "layers-model",
        "generatedBy": "keras v2.15.0",
        "convertedBy": "SignCafe TFJS Exporter",
        "modelTopology": {
            "keras_version": "2.15.0",
            "backend": "tensorflow",
            "model_config": {
                "class_name": "Sequential",
                "config": {
                    "name": "alphabet_mlp",
                    "layers": layers_config,
                },
            },
            "training_config": {
                "loss": "categorical_crossentropy",
                "metrics": [[{"class_name": "MeanMetricWrapper", "config": {"name": "categorical_accuracy", "dtype": "float32", "fn": "categorical_accuracy"}}]],
                "weighted_metrics": None,
                "loss_weights": None,
                "optimizer_config": {"class_name": "Adam", "config": {"name": "Adam", "learning_rate": 0.001}},
            },
        },
        "weightsManifest": [
            {
                "paths": ["group1-shard1of1.bin"],
                "weights": weight_specs,
            }
        ],
    }

    with open(os.path.join(OUT_DIR, "model.json"), "w", encoding="utf-8") as f:
        json.dump(model_json, f)

    print(f"Successfully exported Keras-2 compatible TF.js model to {OUT_DIR}")


if __name__ == "__main__":
    main()
