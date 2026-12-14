import os
import random
import multiprocessing as mp_proc
import numpy as np
import cv2
import mediapipe as mp
from mediapipe.tasks import python as mp_tasks
from mediapipe.tasks.python import vision as mp_vision

BASE_DIR = r"c:\Users\algha\Desktop\STCS"
PROJECT_DIR = os.path.join(BASE_DIR, "Comp.CAFE", "Sighncafe")
MODEL_TASK_PATH = os.path.join(PROJECT_DIR, "models", "hand_landmarker.task")
OUTPUT_NPZ = os.path.join(PROJECT_DIR, "models", "alphabet_landmarks.npz")

DATASET_ASL_TRAIN = os.path.join(BASE_DIR, "ASL ALPHABET", "asl_alphabet_train", "asl_alphabet_train")
DATASET_SYN_TRAIN = os.path.join(BASE_DIR, "Synthetic ASL Alphabet", "Train_Alphabet")
DATASET_SYN_TEST = os.path.join(BASE_DIR, "Synthetic ASL Alphabet", "Test_Alphabet")

SAMPLES_PER_CLASS_PER_DATASET = 600
RANDOM_SEED = 42

# 27 classes: A-Z + nothing
CLASSES = [chr(c) for c in range(ord('A'), ord('Z') + 1)] + ["nothing"]

_worker_landmarker = None

def _init_worker(model_path):
    global _worker_landmarker
    base_options = mp_tasks.BaseOptions(model_asset_path=model_path)
    options = mp_vision.HandLandmarkerOptions(
        base_options=base_options,
        running_mode=mp_vision.RunningMode.IMAGE,
        num_hands=1,
        min_hand_detection_confidence=0.35,
        min_hand_presence_confidence=0.35,
    )
    _worker_landmarker = mp_vision.HandLandmarker.create_from_options(options)

def _process_image(task):
    img_path, label_idx, source_id = task
    try:
        img_bgr = cv2.imread(img_path)
        if img_bgr is None:
            return None
        img_rgb = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2RGB)
        mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=img_rgb)
        result = _worker_landmarker.detect(mp_image)
        if result.hand_landmarks and len(result.hand_landmarks) > 0:
            lms = result.hand_landmarks[0]
            pts = np.array([[lm.x, lm.y, lm.z] for lm in lms], dtype=np.float32)
            return (pts, label_idx, source_id)
    except Exception:
        pass
    return None

def collect_tasks(dataset_dir, folder_map, max_per_class, source_id, rng):
    tasks = []
    for cls_idx, cls_name in enumerate(CLASSES):
        folder_name = folder_map.get(cls_name, cls_name)
        cls_dir = os.path.join(dataset_dir, folder_name)
        if not os.path.isdir(cls_dir):
            continue
        files = [
            os.path.join(cls_dir, f)
            for f in os.listdir(cls_dir)
            if f.lower().endswith(('.jpg', '.jpeg', '.png'))
        ]
        rng.shuffle(files)
        if max_per_class is not None:
            files = files[:max_per_class]
        for fpath in files:
            tasks.append((fpath, cls_idx, source_id))
    return tasks

def run_extraction(tasks, desc):
    print(f"[{desc}] Processing {len(tasks)} images using multiprocessing...")
    num_workers = min(10, max(2, (os.cpu_count() or 4) // 2))
    landmarks_list = []
    labels_list = []
    sources_list = []

    with mp_proc.Pool(processes=num_workers, initializer=_init_worker, initargs=(MODEL_TASK_PATH,)) as pool:
        done = 0
        for res in pool.imap_unordered(_process_image, tasks, chunksize=64):
            done += 1
            if res is not None:
                pts, lbl, src = res
                landmarks_list.append(pts)
                labels_list.append(lbl)
                sources_list.append(src)
            if done % 3000 == 0 or done == len(tasks):
                print(f"  [{desc}] {done}/{len(tasks)} processed | {len(landmarks_list)} hands detected")

    return (
        np.array(landmarks_list, dtype=np.float32),
        np.array(labels_list, dtype=np.int32),
        np.array(sources_list, dtype=np.int32),
    )

def main():
    if not os.path.exists(MODEL_TASK_PATH):
        raise FileNotFoundError(f"Missing {MODEL_TASK_PATH}")

    rng = random.Random(RANDOM_SEED)

    # 1. Training tasks from both datasets (600 per class each)
    train_tasks_asl = collect_tasks(DATASET_ASL_TRAIN, {}, SAMPLES_PER_CLASS_PER_DATASET, source_id=0, rng=rng)
    train_tasks_syn = collect_tasks(DATASET_SYN_TRAIN, {"nothing": "Blank"}, SAMPLES_PER_CLASS_PER_DATASET, source_id=1, rng=rng)
    all_train_tasks = train_tasks_asl + train_tasks_syn

    # 2. Held-out test tasks from Synthetic Test_Alphabet (all 100 per class)
    test_tasks_syn = collect_tasks(DATASET_SYN_TEST, {"nothing": "Blank"}, max_per_class=None, source_id=2, rng=rng)

    X_train_pts, y_train, src_train = run_extraction(all_train_tasks, "TRAIN")
    X_test_pts, y_test, src_test = run_extraction(test_tasks_syn, "TEST_SYN")

    os.makedirs(os.path.dirname(OUTPUT_NPZ), exist_ok=True)
    np.savez_compressed(
        OUTPUT_NPZ,
        X_train_pts=X_train_pts,
        y_train=y_train,
        src_train=src_train,
        X_test_pts=X_test_pts,
        y_test=y_test,
        classes=np.array(CLASSES),
    )
    print(f"\nSaved landmarks to {OUTPUT_NPZ}")
    print(f"Train detected: {len(X_train_pts)} | Held-out Test detected: {len(X_test_pts)}")

if __name__ == "__main__":
    main()
