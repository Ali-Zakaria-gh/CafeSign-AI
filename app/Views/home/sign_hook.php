<?php
/**
 * buna bet (CafeSign) - Interactive Sign Language (ASL) Ordering View
 * Features: Circular hold ring, Sign Progress Strip [F][_], "Possible items" panel
 * with manual tap fallback, SVG checkmark + fly-to-cart animation, instant CartStore,
 * sticky Order panel, expanded ASL guide, and ?debug=1 developer simulator.
 */
use App\Core\Csrf;
$isDebug = isset($_GET['debug']) && $_GET['debug'] === '1';
?>
<style>
    .asl-layout {
        display: grid;
        grid-template-columns: 1.15fr 0.85fr;
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 900px) {
        .asl-layout { grid-template-columns: 1fr; }
    }
    .asl-right-sticky {
        position: sticky;
        top: calc(var(--header-height) + 16px);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .asl-segmented {
        display: inline-flex;
        background: var(--color-surface-subtle);
        padding: 4px;
        border-radius: 999px;
        border: 1px solid var(--color-border);
        gap: 4px;
    }
    .asl-seg-btn {
        border: none;
        background: transparent;
        color: var(--color-text-muted);
        padding: 8px 14px;
        min-height: 44px;
        border-radius: 999px;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 0.15s, color 0.15s;
    }
    .asl-seg-btn.active {
        background: var(--color-primary);
        color: #ffffff;
    }
    .asl-camera-stage {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        max-height: 420px;
        background: linear-gradient(145deg, #2a1608 0%, #3d2210 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: box-shadow 0.25s ease;
    }
    .asl-camera-stage.flash-success {
        box-shadow: inset 0 0 0 5px #2f6f4e;
    }
    .asl-precamera {
        position: absolute;
        inset: 0;
        z-index: 3;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 24px;
        color: #fbf6ef;
    }
    .asl-precamera-icon {
        width: 68px;
        height: 68px;
        border-radius: 999px;
        background: rgba(241, 228, 211, 0.12);
        border: 1.5px solid rgba(255, 241, 194, 0.3);
        color: #fff1c2;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
    }
    /* Dynamic Detected Frame + Circular Hold Ring */
    .asl-detected-chip {
        background: rgba(255, 255, 255, 0.96);
        padding: 6px 14px 6px 8px;
        border-radius: 999px;
        box-shadow: var(--shadow-sm);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        max-width: calc(100% - 96px);
    }
    .asl-ring-wrap {
        position: relative;
        width: 24px;
        height: 24px;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .asl-ring-svg {
        position: absolute;
        inset: 0;
        transform: rotate(-90deg);
    }
    .asl-ring-bg {
        fill: none;
        stroke: #e5d5c3;
        stroke-width: 3;
    }
    .asl-ring-fg {
        fill: none;
        stroke: #b5532b;
        stroke-width: 3.4;
        stroke-linecap: round;
        transition: stroke-dashoffset 0.08s linear;
    }
    .asl-detected-frame {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 8px;
        border-radius: 10px;
        background: var(--color-surface-subtle);
        border: 1.8px solid var(--color-primary);
        color: var(--color-primary-dark);
        font-size: 0.95rem;
        font-weight: 800;
        white-space: nowrap;
        line-height: 1;
        transition: padding 0.18s ease, background-color 0.18s ease;
    }
    .asl-detected-frame.is-word {
        padding: 0 12px;
        background: var(--color-honey);
        border-color: var(--color-primary);
        color: var(--color-secondary);
        text-transform: capitalize;
    }
    /* Sign Progress Strip [F] [_] */
    .asl-strip-card {
        background: #ffffff;
        border: 1.5px solid var(--color-border);
        border-radius: 18px;
        padding: 16px;
        margin-top: 14px;
    }
    .asl-slots-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .asl-slots {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    .asl-slot {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        border: 2px dashed var(--color-border);
        background: var(--color-bg);
        color: var(--color-text-subtle);
        font-size: 1.4rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }
    .asl-slot.filled {
        border-style: solid;
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: #ffffff;
        animation: slotPop 0.24s ease-out;
    }
    .asl-slot.waiting {
        border-color: var(--color-primary);
        color: var(--color-primary);
        animation: slotPulse 1.3s ease-in-out infinite;
    }
    @keyframes slotPop {
        0% { transform: scale(0.82); }
        65% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    @keyframes slotPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(181, 83, 43, 0.25); }
        50% { box-shadow: 0 0 0 6px rgba(181, 83, 43, 0.08); }
    }
    .asl-timeout-track {
        height: 4px;
        background: var(--color-surface-subtle);
        border-radius: 999px;
        overflow: hidden;
        margin-top: 12px;
        opacity: 0;
        transition: opacity 0.2s ease;
    }
    .asl-timeout-track.active { opacity: 1; }
    .asl-timeout-fill {
        height: 100%;
        width: 100%;
        background: var(--color-primary);
        transform-origin: left center;
    }
    /* Modifier Chips */
    .asl-mod-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        background: var(--color-honey);
        color: var(--color-secondary);
        border: 1px solid #e5cb80;
        font-size: 0.8rem;
        font-weight: 700;
        animation: slotPop 0.2s ease-out;
    }
    .asl-mod-chip button {
        border: none;
        background: rgba(42, 22, 8, 0.12);
        color: var(--color-secondary);
        width: 20px;
        height: 20px;
        border-radius: 999px;
        cursor: pointer;
        font-weight: 800;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    /* Possible Items Panel */
    .asl-possible-panel {
        margin-top: 14px;
        background: #ffffff;
        border: 1.5px solid var(--color-border);
        border-radius: 18px;
        padding: 16px;
        display: none;
    }
    .asl-possible-panel.open { display: block; }
    .asl-possible-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 10px;
        margin-top: 12px;
    }
    .asl-cand-card {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 74px;
        padding: 10px 12px;
        border-radius: 14px;
        border: 1.5px solid var(--color-border);
        background: var(--color-bg);
        text-align: start;
        cursor: pointer;
        transition: transform 0.22s ease, opacity 0.22s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .asl-cand-card:hover {
        border-color: var(--color-primary);
        background: #ffffff;
        transform: translateY(-2px);
    }
    .asl-cand-card.dimmed {
        opacity: 0;
        transform: scale(0.92);
        pointer-events: none;
    }
    .asl-cand-card.matched {
        border: 2px solid var(--color-primary);
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(181, 83, 43, 0.22);
        transform: scale(1.02);
    }
    .asl-cand-thumb {
        width: 52px;
        height: 52px;
        border-radius: 10px;
        object-fit: cover;
        flex-shrink: 0;
        background: #e4d2bc;
    }
    .asl-cand-code {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.76rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
        background: var(--color-surface-subtle);
        color: var(--color-secondary);
    }
    .asl-cand-code .l1 { color: var(--color-primary); }
    .asl-cand-code .l2 {
        background: var(--color-primary);
        color: #ffffff;
        padding: 0 5px;
        border-radius: 999px;
    }
    /* Animated Checkmark Ring */
    .asl-check-badge {
        position: absolute;
        inset-inline-end: 10px;
        top: 50%;
        transform: translateY(-50%);
        width: 34px;
        height: 34px;
        border-radius: 999px;
        background: #2f6f4e;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: checkPulse 0.45s ease-out;
    }
    .asl-check-badge path {
        stroke-dasharray: 28;
        stroke-dashoffset: 28;
        animation: drawCheck 0.35s ease-out forwards;
    }
    @keyframes drawCheck { to { stroke-dashoffset: 0; } }
    @keyframes checkPulse {
        0% { transform: translateY(-50%) scale(0.6); box-shadow: 0 0 0 0 rgba(47, 111, 78, 0.5); }
        100% { transform: translateY(-50%) scale(1); box-shadow: 0 0 0 12px rgba(47, 111, 78, 0); }
    }
    @keyframes shakeX {
        0%, 100% { transform: translateX(0); }
        20% { transform: translateX(-6px); }
        40% { transform: translateX(6px); }
        60% { transform: translateX(-4px); }
        80% { transform: translateX(4px); }
    }
    .shake { animation: shakeX 0.36s ease; }
    .order-row-flash {
        animation: rowHighlight 0.8s ease;
    }
    @keyframes rowHighlight {
        0% { background-color: #fff1c2; }
        100% { background-color: transparent; }
    }
    .btn.is-disabled {
        opacity: 0.48;
        pointer-events: none;
        cursor: not-allowed;
    }
    /* Debug Simulator Drawer */
    .asl-debug-box {
        margin-top: 16px;
        background: #2a1608;
        color: #fbf6ef;
        border-radius: 16px;
        padding: 14px 16px;
        border: 1.5px solid #b5532b;
    }
    .asl-debug-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }
    .asl-debug-btn {
        min-width: 36px;
        min-height: 36px;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid rgba(241, 228, 211, 0.25);
        background: rgba(255, 255, 255, 0.1);
        color: #fbf6ef;
        font-weight: 700;
        font-size: 0.8rem;
        cursor: pointer;
    }
    .asl-debug-btn:hover { background: #b5532b; }
    @media (prefers-reduced-motion: reduce) {
        .asl-slot.filled, .asl-slot.waiting, .shake, .order-row-flash, .tile-live-pulse { animation: none !important; }
    }

    /* Visual ASL Guide Card (Items | Alphabet | Words) */
    .asl-guide-card {
        background: #ffffff;
        border: 1.5px solid var(--color-border);
        border-radius: 18px;
        padding: 16px;
        overflow: hidden;
    }
    .asl-mobile-guide-trigger {
        display: none;
    }
    @media (max-width: 900px) {
        .asl-guide-card { display: none; }
        .asl-mobile-guide-trigger { display: inline-flex; }
    }
    .asl-guide-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .asl-guide-tabs {
        display: inline-flex;
        background: var(--color-surface-subtle);
        padding: 3px;
        border-radius: 999px;
        border: 1px solid var(--color-border);
        gap: 2px;
    }
    .asl-guide-tab {
        border: none;
        background: transparent;
        color: var(--color-text-muted);
        padding: 6px 12px;
        min-height: 36px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 0.15s, color 0.15s;
    }
    .asl-guide-tab.active {
        background: var(--color-primary);
        color: #ffffff;
    }
    .asl-guide-controls {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 10px;
    }
    .asl-guide-search {
        width: 100%;
        min-height: 40px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1.5px solid var(--color-border);
        background: var(--color-bg);
        font-size: 0.84rem;
        color: var(--color-secondary);
        outline: none;
    }
    .asl-guide-search:focus { border-color: var(--color-primary); background: #ffffff; }
    .asl-guide-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .asl-guide-chip {
        min-height: 34px;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid var(--color-border);
        background: #ffffff;
        color: var(--color-text-muted);
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
    }
    .asl-guide-chip.active {
        background: var(--color-secondary);
        color: #fbf6ef;
        border-color: var(--color-secondary);
    }
    .asl-guide-scroll {
        max-height: 420px;
        overflow-y: auto;
        padding-inline-end: 4px;
        mask-image: linear-gradient(to bottom, #000 92%, transparent 100%);
        -webkit-mask-image: linear-gradient(to bottom, #000 92%, transparent 100%);
    }
    .asl-letter-divider {
        font-size: 0.72rem;
        font-weight: 800;
        color: var(--color-primary);
        letter-spacing: 0.6px;
        padding: 6px 2px 4px 2px;
        border-bottom: 1px solid var(--color-border-subtle);
        margin-top: 6px;
        transition: opacity 0.2s ease;
    }
    .asl-item-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 2px;
        border-bottom: 1px solid var(--color-border-subtle);
        transition: opacity 0.2s ease;
    }
    .asl-item-row.is-dimmed, .asl-letter-divider.is-dimmed {
        opacity: 0.28;
    }
    .asl-item-tiles {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0;
    }
    .asl-tile-plus {
        font-size: 0.75rem;
        font-weight: 800;
        color: var(--color-text-subtle);
    }
    .asl-sign-tile {
        position: relative;
        width: 48px;
        height: 48px;
        padding: 0;
        border-radius: 10px;
        overflow: hidden;
        border: 1.5px solid var(--color-border);
        background: var(--color-surface-subtle);
        cursor: pointer;
        flex-shrink: 0;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }
    @media (max-width: 600px) {
        .asl-sign-tile { width: 44px; height: 44px; }
    }
    .asl-sign-tile:hover {
        transform: scale(1.05);
        border-color: var(--color-primary);
        box-shadow: 0 4px 12px rgba(42, 22, 8, 0.14);
    }
    .asl-sign-tile img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .asl-tile-fallback {
        width: 100%;
        height: 100%;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.1rem;
        color: var(--color-primary);
        background: var(--color-surface-subtle);
    }
    .asl-tile-letter-badge {
        position: absolute;
        bottom: 2px;
        inset-inline-end: 2px;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 999px;
        background: rgba(42, 22, 8, 0.88);
        color: #fbf6ef;
        font-size: 0.66rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
    @keyframes tilePulse {
        0% { box-shadow: 0 0 0 0 rgba(181, 83, 43, 0.6); border-color: var(--color-primary); }
        100% { box-shadow: 0 0 0 10px rgba(181, 83, 43, 0); }
    }
    .tile-live-pulse {
        border-color: var(--color-primary) !important;
        animation: tilePulse 0.6s ease-out;
    }
    .asl-alpha-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 8px;
    }
    @media (max-width: 600px) {
        .asl-alpha-grid { grid-template-columns: repeat(5, 1fr); }
    }
    .asl-sign-tile.alpha-tile {
        width: 100%;
        height: auto;
        aspect-ratio: 1 / 1;
    }
    .asl-sign-tile.is-unused {
        opacity: 0.44;
    }
    .asl-sign-tile.is-unused:hover {
        opacity: 0.9;
    }
    .asl-words-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-top: 8px;
    }
    .asl-word-card {
        background: var(--color-bg);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 9px 10px;
    }
    .asl-guide-attrib {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid var(--color-border-subtle);
        font-size: 0.72rem;
        color: var(--color-text-subtle);
        text-align: center;
    }
    /* Letter Detail Modal / Mobile Bottom Sheet */
    .asl-detail-overlay, .asl-mobile-sheet-overlay {
        position: fixed;
        inset: 0;
        z-index: 9650;
        background: rgba(42, 22, 8, 0.52);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .asl-detail-overlay.open, .asl-mobile-sheet-overlay.open { display: flex; }
    .asl-detail-card {
        background: #ffffff;
        border-radius: 22px;
        max-width: 400px;
        width: 100%;
        padding: 20px;
        box-shadow: var(--shadow-lg);
        border: 1.5px solid var(--color-border);
    }
    .asl-detail-img-wrap {
        width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 16px;
        overflow: hidden;
        background: var(--color-surface-subtle);
        border: 1px solid var(--color-border);
    }
    .asl-detail-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .asl-mobile-sheet {
        background: #ffffff;
        width: 100%;
        max-width: 540px;
        height: 88vh;
        border-radius: 22px 22px 0 0;
        align-self: flex-end;
        display: flex;
        flex-direction: column;
        padding: 16px;
        overflow: hidden;
    }
    .asl-mobile-sheet .asl-guide-scroll {
        max-height: calc(88vh - 210px);
    }
    @media (max-width: 640px) {
        .asl-detail-overlay { align-items: flex-end; padding: 0; }
        .asl-detail-card { border-radius: 22px 22px 0 0; max-width: 100%; }
    }
</style>

<div class="container-wide" style="padding-bottom: var(--space-2xl);">
    <!-- Live Accessibility Announcer -->
    <div id="aslLiveRegion" class="sr-only" aria-live="polite" aria-atomic="true" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);"></div>

    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 6px; background: var(--color-honey); color: var(--color-secondary); padding: 4px 12px; border-radius: 999px; font-size: 0.76rem; font-weight: 800; margin-bottom: 6px;">
                <?= icon('shield', 14) ?> <span>In-Browser AI &middot; No Video Uploaded</span>
            </div>
            <h1 class="font-display" style="font-size: 1.75rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 4px 0;">
                Order with Sign Language
            </h1>
            <p id="signStatusText" style="font-size: 0.9rem; color: var(--color-text-muted); margin: 0;">
                Loading AI models and live menu...
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <button type="button" id="btnOpenMobileGuide" class="btn btn-outline btn-sm asl-mobile-guide-trigger">
                <?= icon('book-open', 16) ?> <span>Sign Guide</span>
            </button>
            <button type="button" id="btnAslSoundToggle" class="btn btn-outline btn-sm" title="Toggle soft confirmation sound" aria-pressed="true">
                <?= icon('volume-2', 16) ?> <span>Sound On</span>
            </button>
            <a href="<?= e(url('/menu')) ?>" class="btn btn-outline btn-sm">
                <?= icon('smartphone', 16) ?> <span>Switch to Touch Menu</span>
            </a>
        </div>
    </div>

    <!-- Error / Permission Retry Alert -->
    <div id="cameraErrorBox" class="alert alert-error" style="display: none; margin-bottom: 14px; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <?= icon('alert-triangle', 18) ?>
            <p data-err-msg style="margin: 0; font-weight: 700;"></p>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" id="btnRetryInit" class="btn btn-outline btn-sm" style="background:#fff;">Retry</button>
            <a href="<?= e(url('/menu')) ?>" class="btn btn-primary btn-sm">Switch to Touch Menu</a>
        </div>
    </div>

    <!-- Mode Segmented Control -->
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px;">
        <div class="asl-segmented" role="group" aria-label="Recognition Mode">
            <button type="button" class="asl-seg-btn active" data-rec-mode="hybrid">Hybrid Auto</button>
            <button type="button" class="asl-seg-btn" data-rec-mode="letters">Letters (A–Z)</button>
            <button type="button" class="asl-seg-btn" data-rec-mode="words">Words Only</button>
        </div>
    </div>

    <!-- Two-Column Workspace -->
    <div class="asl-layout">
        <!-- LEFT COLUMN: Camera + Sign Progress Strip + Possible Items -->
        <div>
            <div class="card" style="overflow: hidden; border: 1.5px solid var(--color-border); background: #ffffff;">
                <div id="aslCameraStage" class="asl-camera-stage">
                    <video id="signVideo" playsinline muted style="display: none;"></video>
                    <canvas id="signCanvas" style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></canvas>

                    <!-- Pre-Camera Espresso State -->
                    <div id="signPreCameraOverlay" class="asl-precamera">
                        <div class="asl-precamera-icon">
                            <?= icon('hand', 30) ?>
                        </div>
                        <h2 class="font-display" style="font-size: 1.35rem; color: #fffaf3; margin: 0 0 6px 0;">
                            Ready when you are
                        </h2>
                        <p style="font-size: 0.88rem; color: rgba(251, 246, 239, 0.82); max-width: 340px; margin: 0 0 18px 0; line-height: 1.5;">
                            Your camera stays on your device. No video is uploaded.
                        </p>
                        <button type="button" id="btnStartCamera" class="btn btn-primary btn-lg" disabled style="border-radius: 999px; padding-inline: 28px;">
                            <?= icon('camera', 18) ?> <span>Start Camera</span>
                        </button>
                    </div>

                    <!-- Top Overlays: Hold-Ring Detected Chip + Status Chip -->
                    <div style="position: absolute; top: 12px; left: 12px; right: 12px; display: flex; justify-content: space-between; align-items: center; gap: 8px; pointer-events: none; z-index: 4;">
                        <div class="asl-detected-chip">
                            <div class="asl-ring-wrap" title="Hold progress">
                                <svg class="asl-ring-svg" width="24" height="24" viewBox="0 0 34 34" aria-hidden="true">
                                    <circle class="asl-ring-bg" cx="17" cy="17" r="14"></circle>
                                    <circle id="detectedHoldRing" class="asl-ring-fg" cx="17" cy="17" r="14" stroke-dasharray="88" stroke-dashoffset="88"></circle>
                                </svg>
                            </div>
                            <strong id="detectedWordBadge" class="asl-detected-frame">—</strong>
                            <div style="display: flex; flex-direction: column; line-height: 1.15; flex-shrink: 0;">
                                <span style="font-size: 0.68rem; font-weight: 700; color: var(--color-text-muted);">Detected</span>
                                <span id="detectedConfidence" class="tabular-nums" style="font-size: 0.74rem; font-weight: 800; color: var(--color-success);">—</span>
                            </div>
                        </div>

                        <div id="motionStateBadge" style="background: rgba(42, 22, 8, 0.88); color: #fff1c2; padding: 6px 13px; border-radius: 999px; font-size: 0.76rem; font-weight: 700;">
                            Idle
                        </div>
                    </div>
                </div>

                <!-- Active Camera Controls -->
                <div id="cameraActiveControls" style="display: none; padding: 10px 16px; justify-content: space-between; align-items: center; background: #ffffff; border-top: 1px solid var(--color-border-subtle);">
                    <span style="font-size: 0.82rem; color: var(--color-text-muted); font-weight: 600;">
                        Hold a sign steady until the ring fills.
                    </span>
                    <button type="button" id="btnStopCamera" class="btn btn-outline btn-sm" style="display: none;">
                        <?= icon('video-off', 15) ?> <span>Stop Camera</span>
                    </button>
                </div>
            </div>

            <!-- Sign Progress Strip [ F ] [ _ ] + Your Choices So Far -->
            <div id="signProgressStrip" class="asl-strip-card">
                <div class="asl-slots-row">
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <div style="font-size: 0.74rem; font-weight: 700; color: var(--color-text-muted); margin-bottom: 6px;">Item code</div>
                            <div class="asl-slots" id="letterCodeBox">
                                <span id="slotLetter1" class="asl-slot waiting">_</span>
                                <span id="slotLetter2" class="asl-slot">_</span>
                            </div>
                        </div>
                        <div style="min-width: 160px;">
                            <div style="font-size: 0.74rem; font-weight: 700; color: var(--color-text-muted); margin-bottom: 6px;">Your choices so far</div>
                            <div id="activeModifiersBox" style="display: flex; flex-wrap: wrap; gap: 6px; min-height: 30px; align-items: center;">
                                <span style="color: var(--color-text-subtle); font-size: 0.84rem;">None yet</span>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px;">
                        <button type="button" id="btnUndoLetter" class="btn btn-outline btn-sm" title="Undo last letter">
                            <?= icon('arrow-left', 15) ?> <span>Undo</span>
                        </button>
                        <button type="button" id="btnClearSentence" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger-border);" title="Clear code and choices">
                            <?= icon('rotate-ccw', 15) ?> <span>Clear</span>
                        </button>
                    </div>
                </div>

                <!-- 6s Countdown Bar -->
                <div id="letterTimeoutTrack" class="asl-timeout-track">
                    <div id="letterTimeoutFill" class="asl-timeout-fill"></div>
                </div>

                <div id="mappedItemPreview" style="margin-top: 10px; font-size: 0.88rem; font-weight: 700; color: var(--color-secondary);">
                    Sign an item code or a word like Water, Cake or Cookie.
                </div>
            </div>

            <!-- "Possible items" Panel (shown after 1st letter or word match) -->
            <section id="possibleItemsPanel" class="asl-possible-panel" aria-label="Possible menu items">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                    <h2 id="possibleItemsTitle" class="font-display" style="font-size: 1.15rem; font-weight: 700; color: var(--color-secondary); margin: 0;">
                        Possible items
                    </h2>
                    <span style="font-size: 0.78rem; color: var(--color-text-muted); font-weight: 600;">
                        Sign 2nd letter or tap any card
                    </span>
                </div>
                <div id="possibleItemsGrid" class="asl-possible-grid"></div>
            </section>

            <!-- Developer-Only Debug Simulator (?debug=1) -->
            <?php if ($isDebug): ?>
                <div id="aslDebugSimulator" class="asl-debug-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <strong style="color: #fff1c2; font-size: 0.88rem;">Debug Simulator (?debug=1)</strong>
                        <label style="font-size: 0.78rem; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                            <input type="checkbox" id="debugFastHold" checked> Fast hold (180ms)
                        </label>
                    </div>
                    <div style="font-size: 0.74rem; color: #f1e4d3; margin-top: 8px;">Letters (A–Z):</div>
                    <div class="asl-debug-grid" id="debugLettersGrid">
                        <?php foreach (range('A', 'Z') as $ch): ?>
                            <button type="button" class="asl-debug-btn" data-sim-letter="<?= $ch ?>"><?= $ch ?></button>
                        <?php endforeach; ?>
                    </div>
                    <div style="font-size: 0.74rem; color: #f1e4d3; margin-top: 10px;">Modifiers &amp; Standalone Words:</div>
                    <div class="asl-debug-grid">
                        <?php foreach (['hot', 'cold', 'chocolate', 'coffee', 'less', 'more', 'water', 'cake', 'cookie', 'no'] as $w): ?>
                            <button type="button" class="asl-debug-btn" data-sim-word="<?= $w ?>"><?= $w ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT COLUMN: Sticky Your Order + Expanded ASL Guide -->
        <div class="asl-right-sticky">
            <div class="card" id="yourOrderCard" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                <div class="card-body" style="padding: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1.5px solid var(--color-border-subtle);">
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 1rem; color: var(--color-secondary); font-weight: 800;">
                            <?= icon('receipt', 18) ?> <span>Your Order</span>
                        </div>
                        <span id="signCartCountBadge" class="badge tabular-nums" style="background: var(--color-surface-subtle); color: var(--color-primary-dark); font-weight: 800;">
                            0 items
                        </span>
                    </div>

                    <div id="signCartSummary" style="margin-bottom: 16px;">
                        <div style="text-align: center; padding: 18px 8px;">
                            <div class="empty-state-icon" style="width: 44px; height: 44px; margin-bottom: 8px;">
                                <?= icon('coffee', 20) ?>
                            </div>
                            <p style="color: var(--color-text-muted); margin: 0; font-size: 0.88rem;">
                                Sign an item to start your order.
                            </p>
                        </div>
                    </div>

                    <a href="<?= e(url('/checkout')) ?>" id="btnSignCheckout" class="btn btn-primary btn-block is-disabled" aria-disabled="true" style="font-weight: 800;">
                        <?= icon('shopping-cart', 17) ?> <span>Go to Checkout</span> <?= icon('arrow-right', 16) ?>
                    </a>
                </div>
            </div>

            <!-- Visual ASL Sign & Menu Code Guide (Items | Alphabet | Words) -->
            <section id="aslGuideCard" class="asl-guide-card" aria-label="ASL Sign and Menu Code Guide">
                <p style="font-size:0.86rem;color:var(--color-text-muted);margin:0;">Loading visual sign guide...</p>
            </section>
        </div>
    </div>
</div>

<!-- Mobile Full-Height Bottom Sheet for Sign Guide -->
<div id="aslMobileSheetOverlay" class="asl-mobile-sheet-overlay" role="dialog" aria-modal="true" aria-label="ASL Sign Guide">
    <div class="asl-mobile-sheet">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <strong class="font-display" style="font-size:1.15rem;color:var(--color-secondary);">ASL Sign Guide</strong>
            <button type="button" id="btnCloseMobileGuide" class="btn btn-outline btn-sm" style="min-width:44px;min-height:44px;padding:0;" aria-label="Close sign guide">&times;</button>
        </div>
        <div id="aslMobileSheetBody" style="flex:1;overflow:hidden;"></div>
    </div>
</div>

<!-- TensorFlow.js & MediaPipe Hands via CDN -->
<script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@3.21.0/dist/tf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js" crossorigin="anonymous"></script>

<script>
window.CAFESIGN_AI_CONFIG = {
    baseUrl: <?= json_encode(rtrim(url('/'), '/') . '/') ?>,
    wordModelUrl: <?= json_encode(url('/public/models/tfjs_model/model.json')) ?>,
    wordClassesUrl: <?= json_encode(url('/public/models/classes.json')) ?>,
    alphabetModelUrl: <?= json_encode(url('/public/models/tfjs_alphabet_model/model.json')) ?>,
    alphabetClassesUrl: <?= json_encode(url('/public/models/alphabet_classes.json')) ?>,
    menuApiUrl: <?= json_encode(url('/api/menu')) ?>,
    cartAddUrl: <?= json_encode(url('/cart/add')) ?>,
    cartUpdateUrl: <?= json_encode(url('/cart/update')) ?>,
    cartRemoveUrl: <?= json_encode(url('/cart/remove')) ?>,
    cartGetUrl: <?= json_encode(url('/cart')) ?>,
    checkoutUrl: <?= json_encode(url('/checkout')) ?>,
    csrfToken: <?= json_encode(Csrf::getToken()) ?>,
    debug: <?= $isDebug ? 'true' : 'false' ?>
};
</script>
<script src="<?= e(url('/public/js/sign-store.js?v=4.2')) ?>"></script>
<script src="<?= e(url('/public/js/asl-guide.js?v=4.2')) ?>"></script>
<script src="<?= e(url('/public/js/recognition.js?v=4.2')) ?>"></script>
