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
from tensorflow.keras.layers import Conv1D, Bidirectional, LSTM, Dense, Dropout, BatchNormalization
from tensorflow.keras.callbacks import EarlyStopping, ReduceLROnPlateau, ModelCheckpoint
from tensorflow.keras.utils import to_categorical

DATA_PATH = r"E:\ASL\ASL_Citizen\splits\extracted_features_v2"
OUTPUT_DIR = r"E:\ASL\Sighncafe\models"
MAX_FRAMES = 40
NUM_FEATURES = 288

def resample_sequence(seq, target_len=MAX_FRAMES):
    """Linearly interpolate sequence of shape (T, F) to target_len."""
    T, F = seq.shape
    if T == target_len:
        return seq.astype(np.float32)
    if T == 0:
        return np.zeros((target_len, F), dtype=np.float32)
    
    indices = np.linspace(0, T - 1, target_len)
    lower = np.floor(indices).astype(int)
    upper = np.clip(lower + 1, 0, T - 1)
    weight = (indices - lower)[:, np.newaxis]
    
    resampled = seq[lower] * (1.0 - weight) + seq[upper] * weight
    return resampled.astype(np.float32)

def clean_and_trim(seq):
    """Trim leading and trailing empty frames."""
    non_empty = np.where(np.any(seq != 0, axis=1))[0]
    if len(non_empty) < 5:
        return None
    return seq[non_empty[0]:non_empty[-1] + 1]

def augment_sequence(seq):
    """Apply slight time warping, scale jitter, and noise."""
    aug_list = []
    
    # 1. Scale jitter (slightly scale coordinates)
    scale = np.random.uniform(0.92, 1.08)
    scaled_seq = seq.copy()
    scaled_seq[:, :144] *= scale
    aug_list.append(resample_sequence(scaled_seq, MAX_FRAMES))
    
    # 2. Time-shift / speed augmentation
    T = len(seq)
    speed_factor = np.random.uniform(0.85, 1.15)
    new_T = max(5, int(T * speed_factor))
    time_warped = resample_sequence(seq, target_len=new_T)
    aug_list.append(resample_sequence(time_warped, MAX_FRAMES))
    
    # 3. Additive Gaussian noise on base coordinates
    noise = np.random.normal(0, 0.015, seq.shape).astype(np.float32)
    noise[:, 144:] = 0 # Don't add direct noise to velocities
    noisy_seq = seq + noise * (seq != 0)
    aug_list.append(resample_sequence(noisy_seq, MAX_FRAMES))
    
    return aug_list

def load_data():
    classes = sorted([d for d in os.listdir(DATA_PATH) if os.path.isdir(os.path.join(DATA_PATH, d))])
    label_map = {cls_name: idx for idx, cls_name in enumerate(classes)}
    
    print(f"Loading features for {len(classes)} classes from {DATA_PATH}...")
    
    raw_sequences = []
    labels = []
    
    for cls_name in classes:
        cls_dir = os.path.join(DATA_PATH, cls_name)
        files = [f for f in os.listdir(cls_dir) if f.endswith('.npy')]
        for fname in files:
            file_path = os.path.join(cls_dir, fname)
            try:
                arr = np.load(file_path)
                trimmed = clean_and_trim(arr)
                if trimmed is not None:
                    raw_sequences.append(trimmed)
                    labels.append(label_map[cls_name])
            except Exception as e:
                print(f"Error loading {file_path}: {e}")
                
    print(f"Successfully loaded {len(raw_sequences)} valid video sequences.")
    return raw_sequences, np.array(labels), classes

def build_model(num_classes):
    model = Sequential([
        # 1D-CNN temporal feature extractor
        Conv1D(filters=128, kernel_size=3, padding='same', activation='relu', input_shape=(MAX_FRAMES, NUM_FEATURES)),
        BatchNormalization(),
        Dropout(0.25),
        
        # Bidirectional LSTM layers
        Bidirectional(LSTM(128, return_sequences=True, activation='tanh')),
        BatchNormalization(),
        Dropout(0.35),
        
        Bidirectional(LSTM(64, return_sequences=False, activation='tanh')),
        BatchNormalization(),
        Dropout(0.35),
        
        # Dense classification head
        Dense(96, activation='relu'),
        BatchNormalization(),
        Dropout(0.3),
        
        Dense(num_classes, activation='softmax')
    ])
    
    optimizer = tf.keras.optimizers.Adam(learning_rate=0.001)
    model.compile(
        optimizer=optimizer,
        loss='categorical_crossentropy',
        metrics=['categorical_accuracy']
    )
    return model

def main():
    os.makedirs(OUTPUT_DIR, exist_ok=True)
    raw_seqs, labels, classes = load_data()
    num_classes = len(classes)
    
    # Stratified Train/Test split (80% / 20%)
    indices = np.arange(len(raw_seqs))
    train_idx, test_idx = train_test_split(indices, test_size=0.2, random_state=42, stratify=labels)
    
    print(f"Split: {len(train_idx)} train samples, {len(test_idx)} test samples.")
    print("Preparing training data with augmentations...")
    
    X_train, y_train = [], []
    for idx in train_idx:
        seq = raw_seqs[idx]
        lbl = labels[idx]
        # Original resampled
        X_train.append(resample_sequence(seq, MAX_FRAMES))
        y_train.append(lbl)
        
        # Augmentations (3x)
        augs = augment_sequence(seq)
        for aug in augs:
            X_train.append(aug)
            y_train.append(lbl)
            
    X_test, y_test = [], []
    for idx in test_idx:
        seq = raw_seqs[idx]
        lbl = labels[idx]
        X_test.append(resample_sequence(seq, MAX_FRAMES))
        y_test.append(lbl)
        
    X_train = np.array(X_train, dtype=np.float32)
    y_train_cat = to_categorical(y_train, num_classes=num_classes)
    X_test = np.array(X_test, dtype=np.float32)
    y_test_cat = to_categorical(y_test, num_classes=num_classes)
    
    print(f"Final Train Shape: {X_train.shape}, Test Shape: {X_test.shape}")
    
    model = build_model(num_classes)
    model.summary()
    
    best_model_path = os.path.join(OUTPUT_DIR, "signcafe_model.h5")
    callbacks = [
        EarlyStopping(monitor='val_loss', patience=25, restore_best_weights=True, verbose=1),
        ReduceLROnPlateau(monitor='val_loss', factor=0.5, patience=7, min_lr=1e-5, verbose=1),
        ModelCheckpoint(best_model_path, monitor='val_categorical_accuracy', save_best_only=True, verbose=1)
    ]
    
    print("\nStarting model training...")
    history = model.fit(
        X_train, y_train_cat,
        epochs=100,
        batch_size=32,
        validation_data=(X_test, y_test_cat),
        callbacks=callbacks
    )
    
    print("\nEvaluating on Test set...")
    y_pred_probs = model.predict(X_test)
    y_pred = np.argmax(y_pred_probs, axis=1)
    test_acc = np.mean(y_pred == y_test)
    macro_f1 = f1_score(y_test, y_pred, average='macro')
    
    print("\n==========================================")
    print(f"Test Accuracy: {test_acc * 100:.2f}%")
    print(f"Macro F1-Score: {macro_f1 * 100:.2f}%")
    print("==========================================\n")
    print(classification_report(y_test, y_pred, target_names=classes, zero_division=0))
    
    # Save Confusion Matrix
    cm = confusion_matrix(y_test, y_pred)
    plt.figure(figsize=(14, 12))
    plt.imshow(cm, interpolation='nearest', cmap=plt.cm.Blues)
    plt.title(f'SignCafe Confusion Matrix (Acc: {test_acc*100:.1f}%, F1: {macro_f1*100:.1f}%)')
    plt.colorbar()
    tick_marks = np.arange(len(classes))
    plt.xticks(tick_marks, classes, rotation=90)
    plt.yticks(tick_marks, classes)
    plt.ylabel('True Label')
    plt.xlabel('Predicted Label')
    plt.tight_layout()
    cm_path = os.path.join(OUTPUT_DIR, "confusion_matrix.png")
    plt.savefig(cm_path)
    print(f"Saved confusion matrix plot to {cm_path}")
    
    # Export to TensorFlow.js
    tfjs_dir = os.path.join(OUTPUT_DIR, "tfjs_model")
    try:
        import tensorflowjs as tfjs
        tfjs.converters.save_keras_model(model, tfjs_dir)
        print(f"Exported TensorFlow.js model to {tfjs_dir}")
    except Exception as e:
        print(f"Note: Could not convert directly to tfjs: {e}")
        
    print("\nTraining and Export Complete!")

if __name__ == '__main__':
    main()
