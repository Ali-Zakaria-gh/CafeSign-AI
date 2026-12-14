import os
import json
import numpy as np
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report, f1_score, confusion_matrix
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt

import tensorflow as tf
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import InputLayer, Dense, Dropout, BatchNormalization
from tensorflow.keras.callbacks import EarlyStopping, ReduceLROnPlateau, ModelCheckpoint
from tensorflow.keras.utils import to_categorical

PROJECT_DIR = r"c:\Users\algha\Desktop\STCS\Comp.CAFE\Sighncafe"
INPUT_NPZ = os.path.join(PROJECT_DIR, "models", "alphabet_landmarks.npz")
OUTPUT_DIR = os.path.join(PROJECT_DIR, "models")
ALPHABET_H5 = os.path.join(OUTPUT_DIR, "alphabet_model.h5")
ALPHABET_CLASSES_JSON = os.path.join(OUTPUT_DIR, "alphabet_classes.json")
ALPHABET_CM_PNG = os.path.join(OUTPUT_DIR, "alphabet_confusion_matrix.png")
TFJS_ALPHABET_DIR = os.path.join(OUTPUT_DIR, "tfjs_alphabet_model")

RANDOM_SEED = 42
np.random.seed(RANDOM_SEED)
tf.random.set_seed(RANDOM_SEED)


def calculate_angle_3d_batch(a, b, c):
    """Vectorized 3D angle in degrees / 180.0, matching JS calculateAngle3D."""
    v1 = a - b
    v2 = c - b
    norm1 = np.linalg.norm(v1, axis=1)
    norm2 = np.linalg.norm(v2, axis=1)
    denom = norm1 * norm2
    valid = (norm1 >= 1e-6) & (norm2 >= 1e-6)
    out = np.zeros(len(a), dtype=np.float32)
    dot = np.sum(v1[valid] * v2[valid], axis=1)
    cos_theta = np.clip(dot / denom[valid], -1.0, 1.0)
    out[valid] = (np.arccos(cos_theta) * (180.0 / np.pi)) / 180.0
    return out


def extract_hand_features_batch(pts):
    """
    Convert (N, 21, 3) landmarks into (N, 72) features,
    matching extractHandFeatures(landmarks) in web/customer.html.
    """
    wrist = pts[:, 0:1, :]
    centered = pts - wrist
    max_val = np.max(np.abs(centered), axis=(1, 2), keepdims=True)
    pts_norm = np.where(max_val > 1e-6, centered / max_val, centered)

    flat_coords = pts_norm.reshape(len(pts_norm), 63)

    tips = [4, 8, 12, 16, 20]
    distances = np.linalg.norm(pts_norm[:, tips, :], axis=2)  # (N, 5)

    a1 = calculate_angle_3d_batch(pts_norm[:, 0], pts_norm[:, 2], pts_norm[:, 4])
    a2 = calculate_angle_3d_batch(pts_norm[:, 0], pts_norm[:, 5], pts_norm[:, 8])
    a3 = calculate_angle_3d_batch(pts_norm[:, 0], pts_norm[:, 9], pts_norm[:, 12])
    a4 = calculate_angle_3d_batch(pts_norm[:, 0], pts_norm[:, 13], pts_norm[:, 16])
    angles = np.stack([a1, a2, a3, a4], axis=1)  # (N, 4)

    return np.concatenate([flat_coords, distances, angles], axis=1).astype(np.float32)


def augment_landmarks(pts_batch, rng):
    """
    Generate augmented landmark variants (mirror flip, 3D rotation jitter, scale + noise)
    to make live camera recognition robust to hand orientation, handedness, and jitter.
    """
    N = len(pts_batch)
    wrist = pts_batch[:, 0:1, :]
    centered = pts_batch - wrist

    # 1. Horizontal Mirror Flip (x -> -x): handles left/right hand & mirrored webcam
    mirrored = centered.copy()
    mirrored[:, :, 0] *= -1.0

    # 2. 3D Rotation Jitter (+-15 deg Z, +-8 deg X/Y)
    az = np.radians(rng.uniform(-15.0, 15.0, size=N))
    ax = np.radians(rng.uniform(-8.0, 8.0, size=N))
    ay = np.radians(rng.uniform(-8.0, 8.0, size=N))

    cos_z, sin_z = np.cos(az), np.sin(az)
    cos_x, sin_x = np.cos(ax), np.sin(ax)
    cos_y, sin_y = np.cos(ay), np.sin(ay)

    rotated = centered.copy()
    # Z rotation
    x, y = rotated[:, :, 0], rotated[:, :, 1]
    rx = x * cos_z[:, None] - y * sin_z[:, None]
    ry = x * sin_z[:, None] + y * cos_z[:, None]
    rotated[:, :, 0], rotated[:, :, 1] = rx, ry
    # X tilt
    y, z = rotated[:, :, 1], rotated[:, :, 2]
    ry = y * cos_x[:, None] - z * sin_x[:, None]
    rz = y * sin_x[:, None] + z * cos_x[:, None]
    rotated[:, :, 1], rotated[:, :, 2] = ry, rz
    # Y tilt
    x, z = rotated[:, :, 0], rotated[:, :, 2]
    rx = x * cos_y[:, None] + z * sin_y[:, None]
    rz = -x * sin_y[:, None] + z * cos_y[:, None]
    rotated[:, :, 0], rotated[:, :, 2] = rx, rz

    # 3. Scale + Gaussian Noise
    scales = rng.uniform(0.92, 1.08, size=(N, 1, 1)).astype(np.float32)
    noise = rng.normal(0.0, 0.008, size=centered.shape).astype(np.float32)
    noisy = centered * scales + noise

    return [pts_batch, mirrored.astype(np.float32), rotated.astype(np.float32), noisy.astype(np.float32)]


def build_mlp(num_classes):
    model = Sequential([
        InputLayer(input_shape=(72,)),
        Dense(256, activation='relu', name='dense_1'),
        BatchNormalization(name='bn_1'),
        Dropout(0.30, name='drop_1'),

        Dense(128, activation='relu', name='dense_2'),
        BatchNormalization(name='bn_2'),
        Dropout(0.25, name='drop_2'),

        Dense(64, activation='relu', name='dense_3'),
        Dropout(0.15, name='drop_3'),

        Dense(num_classes, activation='softmax', name='output')
    ])
    model.compile(
        optimizer=tf.keras.optimizers.Adam(learning_rate=0.001),
        loss='categorical_crossentropy',
        metrics=['categorical_accuracy']
    )
    return model


def export_to_tfjs_layers(model, out_dir):
    """
    Export a Sequential Dense/BatchNorm/Dropout Keras model directly to
    TensorFlow.js LayersModel format (model.json + group1-shard1of1.bin)
    compatible with @tensorflow/tfjs@4.x without needing tensorflowjs pip package.
    """
    os.makedirs(out_dir, exist_ok=True)
    weight_specs = []
    weight_arrays = []

    layers_config = []
    for layer in model.layers:
        if isinstance(layer, InputLayer):
            continue
        cfg = layer.get_config()
        cls_name = layer.__class__.__name__
        if cls_name == "Dense" and len(layers_config) == 0:
            cfg["batch_input_shape"] = [None, 72]
        # Ensure Keras 2 compatible activation/initializer fields
        layers_config.append({"class_name": cls_name, "config": cfg})

        for w in layer.weights:
            arr = w.numpy().astype(np.float32)
            # Keras 3 weight names can be 'kernel', 'bias', etc.; prefix with layer name
            w_name = f"{layer.name}/{w.name}"
            weight_specs.append({
                "name": w_name,
                "shape": list(arr.shape),
                "dtype": "float32"
            })
            weight_arrays.append(arr.tobytes())

    bin_path = os.path.join(out_dir, "group1-shard1of1.bin")
    with open(bin_path, "wb") as f:
        for b in weight_arrays:
            f.write(b)

    model_json = {
        "format": "layers-model",
        "generatedBy": "keras v2.15.0",
        "convertedBy": "SignCafe Custom TFJS Exporter",
        "modelTopology": {
            "keras_version": "2.15.0",
            "backend": "tensorflow",
            "model_config": {
                "class_name": "Sequential",
                "config": {
                    "name": "alphabet_mlp",
                    "layers": layers_config
                }
            },
            "training_config": {
                "loss": "categorical_crossentropy",
                "metrics": [["categorical_accuracy"]],
                "optimizer_config": {"class_name": "Adam", "config": {"learning_rate": 0.001}}
            }
        },
        "weightsManifest": [
            {
                "paths": ["group1-shard1of1.bin"],
                "weights": weight_specs
            }
        ]
    }

    json_path = os.path.join(out_dir, "model.json")
    with open(json_path, "w", encoding="utf-8") as f:
        json.dump(model_json, f)

    print(f"Exported TensorFlow.js model to {out_dir}")


def main():
    if not os.path.exists(INPUT_NPZ):
        raise FileNotFoundError(f"Missing {INPUT_NPZ}. Run extract_alphabet.py first.")

    data = np.load(INPUT_NPZ, allow_pickle=False)
    X_pts = data["X_train_pts"]
    y_all = data["y_train"]
    src_all = data["src_train"]
    X_test_syn_pts = data["X_test_pts"]
    y_test_syn = data["y_test"]
    classes = [str(c) for c in data["classes"]]

    # Filter out any class with 0 detected samples (e.g., if 'nothing' had 0 hand detections)
    counts = {cls: int(np.sum(y_all == i)) for i, cls in enumerate(classes)}
    print("Detected training samples per class:")
    for cls, cnt in counts.items():
        print(f"  {cls}: {cnt}")

    active_indices = [i for i, cls in enumerate(classes) if counts[cls] >= 10]
    if len(active_indices) < len(classes):
        dropped = [classes[i] for i in range(len(classes)) if i not in active_indices]
        print(f"Dropping classes with <10 detected hands: {dropped}")
        remap = {old_i: new_i for new_i, old_i in enumerate(active_indices)}
        mask_tr = np.isin(y_all, active_indices)
        X_pts = X_pts[mask_tr]
        y_all = np.array([remap[int(y)] for y in y_all[mask_tr]], dtype=np.int32)
        src_all = src_all[mask_tr]

        mask_te = np.isin(y_test_syn, active_indices)
        X_test_syn_pts = X_test_syn_pts[mask_te]
        y_test_syn = np.array([remap[int(y)] for y in y_test_syn[mask_te]], dtype=np.int32)
        classes = [classes[i] for i in active_indices]

    num_classes = len(classes)
    strat_key = y_all * 10 + src_all
    idx = np.arange(len(X_pts))
    tr_idx, val_idx = train_test_split(idx, test_size=0.15, random_state=RANDOM_SEED, stratify=strat_key)

    rng = np.random.default_rng(RANDOM_SEED)
    aug_pts_list = augment_landmarks(X_pts[tr_idx], rng)
    X_train_pts = np.concatenate(aug_pts_list, axis=0)
    y_train = np.tile(y_all[tr_idx], len(aug_pts_list))

    X_val_pts = X_pts[val_idx]
    y_val = y_all[val_idx]

    print(f"\nExtracting 72 features (train={len(X_train_pts)}, val={len(X_val_pts)}, heldout_test={len(X_test_syn_pts)})...")
    X_train = extract_hand_features_batch(X_train_pts)
    X_val = extract_hand_features_batch(X_val_pts)
    X_test_syn = extract_hand_features_batch(X_test_syn_pts)

    y_train_cat = to_categorical(y_train, num_classes=num_classes)
    y_val_cat = to_categorical(y_val, num_classes=num_classes)

    model = build_mlp(num_classes)
    model.summary()

    callbacks = [
        EarlyStopping(monitor='val_loss', patience=15, restore_best_weights=True, verbose=1),
        ReduceLROnPlateau(monitor='val_loss', factor=0.5, patience=5, min_lr=1e-5, verbose=1),
        ModelCheckpoint(ALPHABET_H5, monitor='val_categorical_accuracy', save_best_only=True, verbose=1)
    ]

    print("\nTraining ASL Alphabet MLP...")
    model.fit(
        X_train, y_train_cat,
        epochs=80,
        batch_size=128,
        validation_data=(X_val, y_val_cat),
        callbacks=callbacks,
        verbose=2
    )

    # Evaluate on Validation Split
    val_probs = model.predict(X_val, verbose=0)
    val_pred = np.argmax(val_probs, axis=1)
    val_acc = np.mean(val_pred == y_val)
    val_f1 = f1_score(y_val, val_pred, average='macro')
    print(f"\n=== Validation Split Results ===")
    print(f"Val Accuracy: {val_acc * 100:.2f}% | Macro F1: {val_f1 * 100:.2f}%")

    # Evaluate on Held-out Synthetic Test_Alphabet
    if len(X_test_syn) > 0:
        test_probs = model.predict(X_test_syn, verbose=0)
        test_pred = np.argmax(test_probs, axis=1)
        test_acc = np.mean(test_pred == y_test_syn)
        test_f1 = f1_score(y_test_syn, test_pred, average='macro')
        print(f"\n=== Held-Out Test_Alphabet Results ===")
        print(f"Test Accuracy: {test_acc * 100:.2f}% | Macro F1: {test_f1 * 100:.2f}%")
        print(classification_report(y_test_syn, test_pred, target_names=classes, zero_division=0))

    # Save Confusion Matrix (on Validation Split)
    cm = confusion_matrix(y_val, val_pred)
    plt.figure(figsize=(12, 10))
    plt.imshow(cm, interpolation='nearest', cmap=plt.cm.Blues)
    plt.title(f'ASL Alphabet MLP Confusion Matrix (Val Acc: {val_acc*100:.1f}%, F1: {val_f1*100:.1f}%)')
    plt.colorbar()
    ticks = np.arange(num_classes)
    plt.xticks(ticks, classes, rotation=45)
    plt.yticks(ticks, classes)
    plt.ylabel('True Label')
    plt.xlabel('Predicted Label')
    plt.tight_layout()
    plt.savefig(ALPHABET_CM_PNG)
    print(f"Saved confusion matrix to {ALPHABET_CM_PNG}")

    # Save classes JSON
    with open(ALPHABET_CLASSES_JSON, "w", encoding="utf-8") as f:
        json.dump({"classes": classes}, f, indent=2)
    print(f"Saved classes to {ALPHABET_CLASSES_JSON}")

    # Export TF.js model
    export_to_tfjs_layers(model, TFJS_ALPHABET_DIR)


if __name__ == "__main__":
    main()
