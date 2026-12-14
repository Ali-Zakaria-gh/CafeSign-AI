/**
 * buna bet (CafeSign) - Hybrid ASL Recognition + Interactive Guided Ordering Layer
 *
 * Inference pipeline (unchanged):
 *   1. Dynamic Word Model:  public/models/tfjs_model/model.json          [1, 40, 288]
 *   2. Static Alphabet MLP: public/models/tfjs_alphabet_model/model.json [1, 72]
 *
 * App layer (built on window.BunaSignCore):
 *   - Single-source-of-truth CartStore with optimistic updates + rollback + cross-tab sync
 *   - SignStateMachine with hold-ring, [F][_] strip, 6s timeout, Possible Items panel
 *   - Animated checkmark + fly-to-cart arc + Undo toast + ?debug=1 simulator
 */
(function () {
    'use strict';

    const cfg = window.CAFESIGN_AI_CONFIG || {};
    const Core = window.BunaSignCore;

    // =========================================================================
    // Configurable Timing & Recognition Thresholds
    // =========================================================================
    const HOLD_DURATION_MS = 700;        // Steady hold required to commit a letter
    const COMMIT_COOLDOWN_MS = 550;      // Cooldown after a commit
    const LETTER1_TIMEOUT_MS = 6000;     // Auto-reset after 1st letter if user pauses
    const MATCH_CONFIRM_BEAT_MS = 400;   // Brief visual confirmation beat before adding
    const UNDO_TOAST_MS = 5000;          // Undo window after adding an item

    const WORD_SEQ_LEN = 40;
    const HAND_FEATURES = 72;
    const FRAME_FEATURES_288 = 288;
    const MAX_WORD_BUFFER = 52;
    const MIN_WORD_FRAMES = 18;
    const WORD_PREDICT_STRIDE = 5;
    const WORD_CONFIDENCE = 0.65;
    const WORD_COOLDOWN_MS = 1100;
    const NO_HAND_RESET_MS = 500;
    const LETTER_CONFIDENCE = 0.72;
    const MOTION_DYNAMIC_THRESHOLD = 0.032;

    const TIP_INDICES = [4, 8, 12, 16, 20];
    const ANGLE_TRIPLETS = [
        [0, 2, 4],
        [0, 5, 8],
        [0, 9, 12],
        [0, 13, 16],
    ];

    const RING_CIRCUMFERENCE = 88;
    const REDUCED_MOTION = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // =========================================================================
    // DOM References
    // =========================================================================
    const videoEl = document.getElementById('signVideo');
    const canvasEl = document.getElementById('signCanvas');
    const ctx = canvasEl ? canvasEl.getContext('2d') : null;
    const statusTextEl = document.getElementById('signStatusText');
    const cameraErrorBox = document.getElementById('cameraErrorBox');
    const btnRetryInit = document.getElementById('btnRetryInit');
    const liveRegionEl = document.getElementById('aslLiveRegion');

    const btnStart = document.getElementById('btnStartCamera');
    const btnStop = document.getElementById('btnStopCamera');
    const btnClear = document.getElementById('btnClearSentence');
    const btnUndoLetter = document.getElementById('btnUndoLetter');
    const btnSoundToggle = document.getElementById('btnAslSoundToggle');
    const modeButtons = document.querySelectorAll('[data-rec-mode]');

    const preCameraOverlay = document.getElementById('signPreCameraOverlay');
    const cameraActiveControls = document.getElementById('cameraActiveControls');
    const cameraStageEl = document.getElementById('aslCameraStage');

    const detectedBadge = document.getElementById('detectedWordBadge');
    const detectedConfEl = document.getElementById('detectedConfidence');
    const holdRingEl = document.getElementById('detectedHoldRing');
    const motionBadgeEl = document.getElementById('motionStateBadge');

    const stripEl = document.getElementById('signProgressStrip');
    const slot1El = document.getElementById('slotLetter1');
    const slot2El = document.getElementById('slotLetter2');
    const activeModifiersBox = document.getElementById('activeModifiersBox');
    const timeoutTrackEl = document.getElementById('letterTimeoutTrack');
    const timeoutFillEl = document.getElementById('letterTimeoutFill');
    const mappedItemPreview = document.getElementById('mappedItemPreview');

    const possiblePanelEl = document.getElementById('possibleItemsPanel');
    const possibleTitleEl = document.getElementById('possibleItemsTitle');
    const possibleGridEl = document.getElementById('possibleItemsGrid');

    const signCartSummary = document.getElementById('signCartSummary');
    const signCartCountBadge = document.getElementById('signCartCountBadge');
    const btnSignCheckout = document.getElementById('btnSignCheckout');

    // =========================================================================
    // Core Stores & Runtime State
    // =========================================================================
    const cartStore = Core.createCartStore({ items: [] });
    const signSM = Core.createSignStateMachine({
        holdDurationMs: HOLD_DURATION_MS,
        commitCooldownMs: COMMIT_COOLDOWN_MS,
        letter1TimeoutMs: LETTER1_TIMEOUT_MS,
        matchConfirmBeatMs: MATCH_CONFIRM_BEAT_MS,
        undoWindowMs: UNDO_TOAST_MS,
    });

    // Cross-tab cart sync
    const syncChannel = typeof BroadcastChannel !== 'undefined'
        ? new BroadcastChannel('bunabet_cart_sync')
        : null;

    let wordModel = null;
    let alphabetModel = null;
    let wordClasses = [];
    let alphabetClasses = [];
    let menuItems = [];
    let modelsReady = false;

    let hands = null;
    let mediaStream = null;
    let animFrameId = null;
    let isRunning = false;
    let isProcessingFrame = false;
    let soundEnabled = true;

    let recognitionMode = 'hybrid';

    // Feature & hold state
    let prevLeft72 = null;
    let prevRight72 = null;
    let wordBufferNormal = [];
    let wordBufferMirrored = [];
    let activeWordFrames = 0;
    let wordVoteHistory = [];
    let lastHandSeenMs = 0;
    let lastWordTriggerMs = 0;

    let holdingLabel = null;
    let holdingStartMs = 0;
    let lastCommittedLetter = null;
    let lastLetterCommitMs = 0;
    let requireHandChangeForSame = false;

    let letter1TimerId = null;
    let matchConfirmTimerId = null;
    let addLock = false;
    let lastHighlightedItemId = null;

    // =========================================================================
    // Initialization & Store Subscriptions
    // =========================================================================
    async function init() {
        bindEvents();
        setupCartSync();
        subscribeStores();
        collapseGuideOnMobile();
        await loadAllAssets();
    }

    async function loadAllAssets() {
        hideCameraError();
        setStatus('Loading AI models and live menu...');
        if (btnStart) btnStart.disabled = true;

        try {
            const [wModel, wClsRes, aModel, aClsRes] = await Promise.all([
                tf.loadLayersModel(cfg.wordModelUrl),
                fetch(cfg.wordClassesUrl),
                tf.loadLayersModel(cfg.alphabetModelUrl),
                fetch(cfg.alphabetClassesUrl),
            ]);

            wordModel = wModel;
            alphabetModel = aModel;

            const wJson = await wClsRes.json();
            wordClasses = Array.isArray(wJson) ? wJson : (wJson.classes || []);

            const aJson = await aClsRes.json();
            alphabetClasses = Array.isArray(aJson) ? aJson : (aJson.classes || []);

            await Promise.all([loadMenuCatalog(), refreshCartFromServer()]);

            tf.tidy(() => {
                wordModel.predict(tf.zeros([1, WORD_SEQ_LEN, FRAME_FEATURES_288]));
                alphabetModel.predict(tf.zeros([1, HAND_FEATURES]));
            });

            modelsReady = true;
            setStatus('Ready. Start the camera when you are.');
            if (btnStart) btnStart.disabled = false;
        } catch (err) {
            console.error('Initialization failed:', err);
            setStatus('Could not load AI models or live menu.');
            showCameraError('Could not load AI models or live menu. Click Retry or switch to Touch Menu.');
        }
    }

    function collapseGuideOnMobile() {
        const guide = document.getElementById('aslGuideDetails');
        if (guide && window.innerWidth < 900) {
            guide.removeAttribute('open');
        }
    }

    function setupCartSync() {
        if (syncChannel) {
            syncChannel.onmessage = (ev) => {
                if (ev.data && ev.data.type === 'cart_updated' && ev.data.cart) {
                    cartStore.setFromServer(ev.data.cart, { fromBroadcast: true });
                }
            };
        }
        window.addEventListener('storage', (ev) => {
            if (ev.key === 'bunabet_cart_sync_ts') {
                refreshCartFromServer();
            }
        });
    }

    function broadcastCart(cart) {
        if (syncChannel) {
            try { syncChannel.postMessage({ type: 'cart_updated', cart }); } catch (_) {}
        }
        try {
            localStorage.setItem('bunabet_cart_sync_ts', String(Date.now()));
        } catch (_) {}
    }

    function subscribeStores() {
        // Single source of truth for Cart UI
        cartStore.subscribe((cart, meta) => {
            renderCartSummary(cart, meta);
            updateCheckoutButton(cart);
            const totalStr = cart.total.toFixed(2) + ' SAR';
            if (window.BunaUI) {
                window.BunaUI.bumpCartBadge(cart.count, totalStr);
            } else {
                updateNavbarCartBadge(cart.count);
            }
            if (!meta.fromBroadcast && meta.type !== 'optimistic_add') {
                broadcastCart(cart);
            }
        });

        // SignStateMachine UI reactions + Live Visual Guide Sync
        signSM.subscribe((snap, eventName, payload) => {
            renderSignStrip(snap);
            renderModifiers(snap.modifiers);

            window.dispatchEvent(new CustomEvent('bunabet:asl-event', {
                detail: {
                    event: eventName,
                    letter: snap.letter1,
                    letter1: snap.letter1,
                    letter2: snap.letter2,
                },
            }));

            if (eventName === 'letter1_committed') {
                announce(`Letter ${snap.letter1} recognized`);
                renderPossibleItems(snap, false);
                startLetter1Countdown();
                setPreview(`Sign the second letter, or tap an item starting with ${snap.letter1}.`);
            } else if (eventName === 'no_match') {
                triggerShake(stripEl);
                const msg = snap.lastError || 'No item with this code.';
                setPreview(msg);
                announce(msg);
                if (payload && payload.keptLetter1) {
                    startLetter1Countdown();
                }
            } else if (eventName === 'matched' && payload && payload.candidate) {
                stopLetter1Countdown();
                setMotionBadge('Added');
                announce(`Matched ${payload.candidate.item.name_en}`);
                handleMatchedCandidate(payload.candidate, payload.source || 'sign');
            } else if (eventName === 'timeout') {
                stopLetter1Countdown();
                closePossibleItems();
                setPreview('Timed out — sign a new item code or tap the menu.');
            } else if (eventName === 'undo' || eventName === 'clear' || eventName === 'added_complete') {
                stopLetter1Countdown();
                if (!snap.letter1) {
                    closePossibleItems();
                } else {
                    renderPossibleItems(snap, false);
                }
                if (eventName === 'clear') {
                    setPreview('Cleared. Sign an item code or a word like Water, Cake or Cookie.');
                }
            } else if (eventName === 'modifier_added' && payload && payload.modifier) {
                announce(`Choice ${payload.modifier} added`);
                setPreview(`Choice "${payload.modifier}" saved — now sign an item.`);
            }
        });
    }

    function bindEvents() {
        if (btnStart) btnStart.addEventListener('click', startCamera);
        if (btnStop) btnStop.addEventListener('click', stopCamera);
        if (btnRetryInit) {
            btnRetryInit.addEventListener('click', () => {
                if (!modelsReady) {
                    loadAllAssets();
                } else {
                    startCamera();
                }
            });
        }
        if (btnClear) {
            btnClear.addEventListener('click', () => {
                signSM.clear(true);
                resetBuffers();
                setHoldRing(0);
            });
        }
        if (btnUndoLetter) {
            btnUndoLetter.addEventListener('click', () => {
                signSM.undoLetter();
            });
        }
        if (btnSoundToggle) {
            btnSoundToggle.addEventListener('click', () => {
                soundEnabled = !soundEnabled;
                btnSoundToggle.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
                const sp = btnSoundToggle.querySelector('span');
                if (sp) sp.textContent = soundEnabled ? 'Sound On' : 'Muted';
            });
        }
        modeButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-rec-mode');
                if (!mode) return;
                recognitionMode = mode;
                modeButtons.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                resetBuffers();
                setHoldRing(0);
                setStatus('Mode switched to: ' + btn.textContent.trim());
            });
        });

        // Debug simulator (?debug=1)
        const debugBox = document.getElementById('aslDebugSimulator');
        if (debugBox) {
            debugBox.querySelectorAll('[data-sim-letter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    simulateLetterHold(btn.getAttribute('data-sim-letter'));
                });
            });
            debugBox.querySelectorAll('[data-sim-word]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const w = btn.getAttribute('data-sim-word');
                    updateDetectedUI(w, 0.96);
                    signSM.commitWord(w);
                });
            });
        }
    }

    function simulateLetterHold(letter) {
        const fastCheck = document.getElementById('debugFastHold');
        const duration = (fastCheck && fastCheck.checked) ? 180 : HOLD_DURATION_MS;
        const start = performance.now();
        updateDetectedUI(letter, 0.95);
        setMotionBadge('Holding');

        function step(now) {
            const pct = Math.min(1, (now - start) / duration);
            setHoldRing(pct);
            if (pct < 1) {
                requestAnimationFrame(step);
            } else {
                setHoldRing(0);
                setMotionBadge('Scanning');
                signSM.commitLetter(letter);
            }
        }
        requestAnimationFrame(step);
    }

    async function loadMenuCatalog() {
        const res = await fetch(cfg.menuApiUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        const json = await res.json();
        menuItems = Array.isArray(json.data) ? json.data : (Array.isArray(json) ? json : []);
        signSM.setCatalog(menuItems);
    }

    async function refreshCartFromServer() {
        if (!cfg.cartGetUrl) return;
        try {
            const res = await fetch(cfg.cartGetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            const json = await res.json();
            if (json && json.ok && json.data) {
                cartStore.setFromServer(json.data, { fromBroadcast: true });
            }
        } catch (e) {
            console.warn('Could not fetch cart:', e);
        }
    }

    // =========================================================================
    // Camera & MediaPipe Hands Lifecycle
    // =========================================================================
    async function startCamera() {
        if (!modelsReady) return;
        hideCameraError();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCameraError('Camera API unavailable in this browser. Switch to Touch Menu.');
            return;
        }

        try {
            setStatus('Initializing camera and MediaPipe Hands...');
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            videoEl.srcObject = mediaStream;
            await videoEl.play();

            canvasEl.width = videoEl.videoWidth || 640;
            canvasEl.height = videoEl.videoHeight || 480;

            if (!hands) {
                hands = new window.Hands({
                    locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${file}`,
                });
                hands.setOptions({
                    maxNumHands: 2,
                    modelComplexity: 1,
                    minDetectionConfidence: 0.6,
                    minTrackingConfidence: 0.55,
                });
                hands.onResults(onHandsResults);
            }

            isRunning = true;
            if (preCameraOverlay) preCameraOverlay.style.display = 'none';
            if (cameraActiveControls) cameraActiveControls.style.display = 'flex';
            if (btnStart) btnStart.style.display = 'none';
            if (btnStop) btnStop.style.display = 'inline-flex';
            setMotionBadge('Scanning');
            setStatus('Camera active. Hold a letter steady or perform a word sign.');
            processLoop();
        } catch (err) {
            console.error('Camera start error:', err);
            showCameraError('Camera permission denied or unavailable. Click Retry or switch to Touch Menu.');
            setStatus('Camera unavailable.');
        }
    }

    function stopCamera() {
        isRunning = false;
        if (animFrameId) {
            cancelAnimationFrame(animFrameId);
            animFrameId = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach((t) => t.stop());
            mediaStream = null;
        }
        if (videoEl) videoEl.srcObject = null;
        if (ctx && canvasEl) ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
        resetBuffers();
        setHoldRing(0);
        updateDetectedUI('—', null);
        if (preCameraOverlay) preCameraOverlay.style.display = 'flex';
        if (cameraActiveControls) cameraActiveControls.style.display = 'none';
        if (btnStart) btnStart.style.display = 'inline-flex';
        if (btnStop) btnStop.style.display = 'none';
        setMotionBadge('Idle');
        setStatus('Ready. Start the camera when you are.');
    }

    async function processLoop() {
        if (!isRunning) return;
        if (videoEl.readyState >= 2 && !isProcessingFrame && hands) {
            isProcessingFrame = true;
            try {
                await hands.send({ image: videoEl });
            } catch (err) {
                console.warn('MediaPipe frame error:', err);
            } finally {
                isProcessingFrame = false;
            }
        }
        animFrameId = requestAnimationFrame(processLoop);
    }

    // =========================================================================
    // Feature Extraction (Unchanged 72-Feature Pipeline)
    // =========================================================================
    function extractHandFeatures(landmarks) {
        if (!landmarks || landmarks.length < 21) return new Array(HAND_FEATURES).fill(0);
        const wx = landmarks[0].x;
        const wy = landmarks[0].y;
        const wz = landmarks[0].z;
        const centered = new Array(63);
        let maxAbs = 0;

        for (let i = 0; i < 21; i++) {
            const dx = landmarks[i].x - wx;
            const dy = landmarks[i].y - wy;
            const dz = landmarks[i].z - wz;
            const idx = i * 3;
            centered[idx] = dx;
            centered[idx + 1] = dy;
            centered[idx + 2] = dz;
            maxAbs = Math.max(maxAbs, Math.abs(dx), Math.abs(dy), Math.abs(dz));
        }
        if (maxAbs > 1e-6) {
            for (let i = 0; i < 63; i++) centered[i] /= maxAbs;
        }

        const distances = new Array(5);
        for (let i = 0; i < TIP_INDICES.length; i++) {
            const base = TIP_INDICES[i] * 3;
            distances[i] = Math.hypot(centered[base], centered[base + 1], centered[base + 2]);
        }

        const angles = new Array(4);
        for (let i = 0; i < ANGLE_TRIPLETS.length; i++) {
            const [a, b, c] = ANGLE_TRIPLETS[i];
            const ba = a * 3, bb = b * 3, bc = c * 3;
            const v1x = centered[ba] - centered[bb];
            const v1y = centered[ba + 1] - centered[bb + 1];
            const v1z = centered[ba + 2] - centered[bb + 2];
            const v2x = centered[bc] - centered[bb];
            const v2y = centered[bc + 1] - centered[bb + 1];
            const v2z = centered[bc + 2] - centered[bb + 2];
            const m1 = Math.hypot(v1x, v1y, v1z);
            const m2 = Math.hypot(v2x, v2y, v2z);
            if (m1 > 1e-6 && m2 > 1e-6) {
                let cos = (v1x * v2x + v1y * v2y + v1z * v2z) / (m1 * m2);
                cos = Math.max(-1, Math.min(1, cos));
                angles[i] = (Math.acos(cos) * (180 / Math.PI)) / 180;
            } else {
                angles[i] = 0;
            }
        }
        return centered.concat(distances, angles);
    }

    function mirrorHand72(feat72) {
        const out = feat72.slice();
        for (let i = 0; i < 63; i += 3) out[i] = -out[i];
        return out;
    }

    function computeVelocity(curr72, prev72) {
        if (!prev72) return new Array(HAND_FEATURES).fill(0);
        const vel = new Array(HAND_FEATURES);
        for (let i = 0; i < HAND_FEATURES; i++) vel[i] = curr72[i] - prev72[i];
        return vel;
    }

    function computeMotionMagnitude(velLeft, velRight) {
        let sum = 0;
        for (let i = 0; i < 63; i++) sum += Math.abs(velLeft[i]) + Math.abs(velRight[i]);
        return sum / 126;
    }

    // =========================================================================
    // MediaPipe Results & Stable Hold-Ring Dispatcher
    // =========================================================================
    function onHandsResults(results) {
        if (!ctx || !canvasEl) return;

        ctx.save();
        ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
        ctx.drawImage(results.image, 0, 0, canvasEl.width, canvasEl.height);

        const multiLandmarks = results.multiHandLandmarks || [];
        const multiHandedness = results.multiHandedness || [];

        for (const landmarks of multiLandmarks) {
            if (window.drawConnectors && window.HAND_CONNECTIONS) {
                window.drawConnectors(ctx, landmarks, window.HAND_CONNECTIONS, { color: '#b5532b', lineWidth: 2 });
            }
            if (window.drawLandmarks) {
                window.drawLandmarks(ctx, landmarks, { color: '#fbf6ef', lineWidth: 1, radius: 3 });
            }
        }
        ctx.restore();

        const now = performance.now();
        if (multiLandmarks.length === 0) {
            requireHandChangeForSame = false;
            if (now - lastHandSeenMs > NO_HAND_RESET_MS) {
                resetBuffers();
                setHoldRing(0);
                setMotionBadge('Scanning');
            }
            return;
        }
        lastHandSeenMs = now;

        let leftLandmarks = null;
        let rightLandmarks = null;
        for (let i = 0; i < multiLandmarks.length; i++) {
            const label = multiHandedness[i] && multiHandedness[i].label ? multiHandedness[i].label.toLowerCase() : '';
            if (label === 'left' && !leftLandmarks) leftLandmarks = multiLandmarks[i];
            else if (label === 'right' && !rightLandmarks) rightLandmarks = multiLandmarks[i];
            else if (!leftLandmarks) leftLandmarks = multiLandmarks[i];
            else if (!rightLandmarks) rightLandmarks = multiLandmarks[i];
        }

        const left72 = extractHandFeatures(leftLandmarks);
        const right72 = extractHandFeatures(rightLandmarks);
        const velLeft = computeVelocity(left72, prevLeft72);
        const velRight = computeVelocity(right72, prevRight72);
        const motion = computeMotionMagnitude(velLeft, velRight);
        prevLeft72 = left72;
        prevRight72 = right72;

        const frameNormal288 = left72.concat(right72, velLeft, velRight);
        const frameMirrored288 = mirrorHand72(right72).concat(
            mirrorHand72(left72),
            mirrorHand72(velRight),
            mirrorHand72(velLeft)
        );
        wordBufferNormal.push(frameNormal288);
        wordBufferMirrored.push(frameMirrored288);
        if (wordBufferNormal.length > MAX_WORD_BUFFER) {
            wordBufferNormal.shift();
            wordBufferMirrored.shift();
        }
        activeWordFrames++;

        const singleHand72 = multiLandmarks.length === 1 ? (leftLandmarks ? left72 : right72) : null;

        if (recognitionMode === 'letters') {
            if (singleHand72) runAlphabetPrediction(singleHand72, now);
            else { setHoldRing(0); setMotionBadge('Show 1 hand'); }
            return;
        }
        if (recognitionMode === 'words') {
            setHoldRing(0);
            setMotionBadge('Scanning');
            runWordPrediction(now);
            return;
        }

        if (singleHand72 && motion <= MOTION_DYNAMIC_THRESHOLD) {
            runAlphabetPrediction(singleHand72, now);
        } else {
            resetHold();
            setMotionBadge('Scanning');
            runWordPrediction(now);
        }
    }

    function resetHold() {
        holdingLabel = null;
        holdingStartMs = 0;
        setHoldRing(0);
    }

    function runAlphabetPrediction(hand72, now) {
        if (!alphabetModel || alphabetClasses.length === 0 || addLock) return;
        if (now - lastLetterCommitMs < COMMIT_COOLDOWN_MS) return;

        const probs = tf.tidy(() => {
            const input = tf.tensor2d([hand72], [1, HAND_FEATURES]);
            return alphabetModel.predict(input).dataSync();
        });

        let bestIdx = 0;
        let bestConf = probs[0] || 0;
        for (let i = 1; i < probs.length; i++) {
            if (probs[i] > bestConf) {
                bestConf = probs[i];
                bestIdx = i;
            }
        }

        const label = alphabetClasses[bestIdx];
        if (!label || bestConf < LETTER_CONFIDENCE) {
            resetHold();
            setMotionBadge('Scanning');
            return;
        }

        if (requireHandChangeForSame && label === lastCommittedLetter) {
            setHoldRing(0);
            return;
        }
        if (label !== lastCommittedLetter) {
            requireHandChangeForSame = false;
        }

        updateDetectedUI(label, bestConf);
        setMotionBadge('Holding');

        if (holdingLabel !== label) {
            holdingLabel = label;
            holdingStartMs = now;
            setHoldRing(0.08);
            return;
        }

        const elapsed = now - holdingStartMs;
        const pct = Math.min(1, elapsed / HOLD_DURATION_MS);
        setHoldRing(pct);

        if (elapsed >= HOLD_DURATION_MS) {
            lastCommittedLetter = label;
            lastLetterCommitMs = now;
            requireHandChangeForSame = true;
            resetHold();
            signSM.commitLetter(label);
        }
    }

    function build40FrameSequence(buf) {
        if (buf.length >= WORD_SEQ_LEN) {
            const seq = new Array(WORD_SEQ_LEN);
            const lastIdx = buf.length - 1;
            for (let i = 0; i < WORD_SEQ_LEN; i++) {
                seq[i] = buf[Math.round((i * lastIdx) / (WORD_SEQ_LEN - 1))];
            }
            return seq;
        }
        const seq = buf.slice();
        while (seq.length < WORD_SEQ_LEN) seq.push(new Array(FRAME_FEATURES_288).fill(0));
        return seq;
    }

    function runWordPrediction(now) {
        if (!wordModel || wordClasses.length === 0 || addLock) return;
        if (now - lastWordTriggerMs < WORD_COOLDOWN_MS) return;
        if (wordBufferNormal.length < MIN_WORD_FRAMES) return;
        if (activeWordFrames % WORD_PREDICT_STRIDE !== 0) return;

        const seqNormal = build40FrameSequence(wordBufferNormal);
        const seqMirrored = build40FrameSequence(wordBufferMirrored);

        const probs = tf.tidy(() => {
            const batch = tf.tensor3d([seqNormal, seqMirrored], [2, WORD_SEQ_LEN, FRAME_FEATURES_288]);
            return wordModel.predict(batch).dataSync();
        });

        const numClasses = wordClasses.length;
        let bestIdx = 0;
        let bestConf = 0;
        for (let b = 0; b < 2; b++) {
            const offset = b * numClasses;
            for (let c = 0; c < numClasses; c++) {
                if (probs[offset + c] > bestConf) {
                    bestConf = probs[offset + c];
                    bestIdx = c;
                }
            }
        }

        const word = wordClasses[bestIdx];
        if (!word || bestConf < WORD_CONFIDENCE) return;

        wordVoteHistory.push({ word, conf: bestConf });
        if (wordVoteHistory.length > 3) wordVoteHistory.shift();

        const counts = {};
        let winner = null;
        for (const v of wordVoteHistory) {
            counts[v.word] = (counts[v.word] || 0) + 1;
            if (counts[v.word] >= 2) { winner = v.word; break; }
        }

        if (winner) {
            wordVoteHistory = [];
            wordBufferNormal = [];
            wordBufferMirrored = [];
            activeWordFrames = 0;
            lastWordTriggerMs = now;
            updateDetectedUI(winner, bestConf);
            signSM.commitWord(winner);
        }
    }

    // =========================================================================
    // Guided UI, Match Confirmation & Fly-to-Cart Success Sequence (< 1.2s)
    // =========================================================================
    function renderSignStrip(snap) {
        if (slot1El) {
            slot1El.textContent = snap.letter1 || '_';
            slot1El.className = 'asl-slot ' + (snap.letter1 ? 'filled' : 'waiting');
        }
        if (slot2El) {
            slot2El.textContent = snap.letter2 || '_';
            slot2El.className = 'asl-slot ' + (snap.letter2 ? 'filled' : (snap.letter1 ? 'waiting' : ''));
        }
    }

    function renderModifiers(mods) {
        if (!activeModifiersBox) return;
        if (!mods || mods.length === 0) {
            activeModifiersBox.innerHTML = '<span style="color:var(--color-text-subtle);font-size:0.84rem;">None yet</span>';
            return;
        }
        activeModifiersBox.innerHTML = mods
            .map(
                (m) => `<span class="asl-mod-chip">${escapeHtml(m)}<button type="button" data-remove-mod="${escapeHtml(m)}" aria-label="Remove ${escapeHtml(m)}">&times;</button></span>`
            )
            .join('');
        activeModifiersBox.querySelectorAll('[data-remove-mod]').forEach((btn) => {
            btn.addEventListener('click', () => signSM.removeModifier(btn.getAttribute('data-remove-mod')));
        });
    }

    function renderPossibleItems(snap, isMatchedPhase) {
        if (!possiblePanelEl || !possibleGridEl) return;
        const list = snap.candidates || [];
        if (list.length === 0) {
            closePossibleItems();
            return;
        }

        possiblePanelEl.classList.add('open');
        if (possibleTitleEl) {
            possibleTitleEl.textContent = isMatchedPhase && snap.matchedCandidate
                ? `Matched: ${snap.matchedCandidate.item.name_en}`
                : `Items starting with ${snap.letter1}`;
        }

        possibleGridEl.innerHTML = list
            .map((cand, idx) => {
                const imgUrl = escapeHtml(resolveCartItemImage(cand.item));
                const price = Number(cand.item.price || 0).toFixed(2) + ' SAR';
                const isWinner = isMatchedPhase && snap.matchedCandidate && snap.matchedCandidate.code === cand.code;
                const cls = isMatchedPhase ? (isWinner ? 'asl-cand-card matched' : 'asl-cand-card dimmed') : 'asl-cand-card';
                const delay = REDUCED_MOTION ? 0 : idx * 35;

                const checkSvg = isWinner
                    ? `<span class="asl-check-badge" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>`
                    : '';

                return `<button type="button" class="${cls}" data-cand-code="${escapeHtml(cand.code)}" style="animation-delay:${delay}ms;">
                    <img src="${imgUrl}" alt="${escapeHtml(cand.item.name_en)}" class="asl-cand-thumb">
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:800;font-size:0.92rem;color:var(--color-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            ${escapeHtml(cand.item.name_en)}
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;margin-top:4px;">
                            <span class="asl-cand-code"><span class="l1">${escapeHtml(cand.firstLetter)}</span>&middot;<span class="l2">${escapeHtml(cand.secondLetter)}</span></span>
                            <span class="tabular-nums" style="font-weight:800;font-size:0.82rem;color:var(--color-primary);">${price}</span>
                        </div>
                    </div>
                    ${checkSvg}
                </button>`;
            })
            .join('');

        if (!isMatchedPhase) {
            possibleGridEl.querySelectorAll('[data-cand-code]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    signSM.manualSelect(btn.getAttribute('data-cand-code'));
                });
            });
        }
    }

    function closePossibleItems() {
        if (possiblePanelEl) possiblePanelEl.classList.remove('open');
        if (possibleGridEl) possibleGridEl.innerHTML = '';
    }

    function startLetter1Countdown() {
        stopLetter1Countdown();
        if (timeoutTrackEl && timeoutFillEl) {
            timeoutTrackEl.classList.add('active');
            timeoutFillEl.style.transition = 'none';
            timeoutFillEl.style.transform = 'scaleX(1)';
            void timeoutFillEl.offsetWidth;
            timeoutFillEl.style.transition = `transform ${LETTER1_TIMEOUT_MS}ms linear`;
            timeoutFillEl.style.transform = 'scaleX(0)';
        }
        letter1TimerId = setTimeout(() => {
            signSM.timeoutReset();
        }, LETTER1_TIMEOUT_MS);
    }

    function stopLetter1Countdown() {
        if (letter1TimerId) {
            clearTimeout(letter1TimerId);
            letter1TimerId = null;
        }
        if (timeoutTrackEl) timeoutTrackEl.classList.remove('active');
    }

    function handleMatchedCandidate(candidate, source) {
        if (addLock) return;
        addLock = true;
        const currentMods = signSM.snapshot().modifiers;
        renderPossibleItems(signSM.snapshot(), true);
        playSoftPop();

        if (cameraStageEl) {
            cameraStageEl.classList.add('flash-success');
            setTimeout(() => cameraStageEl.classList.remove('flash-success'), 700);
        }

        // Show full camera-sized product photo for 1.5s, then shrink & fly into Your Order
        showFullStagePreviewAndFly(candidate.item, currentMods, async () => {
            await commitItemToCart(candidate.item, currentMods, source);
            setTimeout(() => {
                signSM.finishAdding();
                setMotionBadge(isRunning ? 'Scanning' : 'Idle');
                addLock = false;
            }, 220);
        });
    }

    function showFullStagePreviewAndFly(item, modifiers, onLandCallback) {
        const imgSrc = resolveCartItemImage(item);
        const priceStr = Number(item.price || 0).toFixed(2) + ' SAR';
        const modLine = (modifiers && modifiers.length > 0)
            ? `<div style="font-size:0.86rem;color:#fff1c2;font-weight:700;margin-top:2px;">${escapeHtml(modifiers.join(' · '))}</div>`
            : '';

        // All 21 menu photos are 1:1 square (1000x1000 / 1024x1024), so use a balanced 1:1 square
        // centered in the viewport so 100% of every product photo shows with zero cropping!
        const cardSize = Math.round(Math.min(460, window.innerWidth - 36, window.innerHeight - 96));
        const cardW = cardSize;
        const cardH = cardSize;
        const centerLeft = (window.innerWidth - cardW) / 2;
        const centerTop = (window.innerHeight - cardH) / 2;

        // Subtle soft backdrop scrim behind the centered card
        const scrim = document.createElement('div');
        scrim.setAttribute('aria-hidden', 'true');
        scrim.style.cssText = `
            position: fixed;
            inset: 0;
            z-index: 9690;
            pointer-events: none;
            background: rgba(42, 22, 8, 0.24);
            backdrop-filter: blur(2px);
            opacity: 0;
            transition: opacity 320ms ease;
        `;
        document.body.appendChild(scrim);

        const overlay = document.createElement('div');
        overlay.setAttribute('aria-hidden', 'true');
        overlay.style.cssText = `
            position: fixed;
            z-index: 9700;
            pointer-events: none;
            left: ${centerLeft}px;
            top: ${centerTop}px;
            width: ${cardW}px;
            height: ${cardH}px;
            border-radius: 20px;
            overflow: hidden;
            background: #2a1608;
            box-shadow: 0 24px 56px rgba(42, 22, 8, 0.38);
            border: 2.5px solid #2f6f4e;
            transform-origin: center center;
            opacity: 0;
            transform: scale(0.32);
            transition: transform 380ms cubic-bezier(0.16, 1, 0.3, 1), opacity 320ms ease-out;
        `;

        overlay.innerHTML = `
            <img src="${escapeHtml(imgSrc)}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
            <div style="position:absolute;inset:0;background:linear-gradient(180deg, rgba(42,22,8,0.06) 35%, rgba(42,22,8,0.88) 100%);display:flex;flex-direction:column;justify-content:flex-end;padding:22px;">
                <div style="display:inline-flex;align-items:center;gap:6px;align-self:flex-start;background:#2f6f4e;color:#ffffff;padding:5px 12px;border-radius:999px;font-size:0.78rem;font-weight:800;margin-bottom:8px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>Confirmed</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;">
                    <div>
                        <div class="font-display" style="font-size:1.55rem;font-weight:700;color:#fffaf3;line-height:1.15;">
                            ${escapeHtml(item.name_en || item.name || 'Item')}
                        </div>
                        ${modLine}
                    </div>
                    <div class="tabular-nums" style="font-size:1.2rem;font-weight:800;color:#fff1c2;white-space:nowrap;">
                        ${priceStr}
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);

        // Phase 1: Smooth fade-in & grow from center of screen up to camera-window size
        requestAnimationFrame(() => {
            scrim.style.opacity = '1';
            overlay.style.opacity = '1';
            overlay.style.transform = 'scale(1)';
        });

        const HOLD_PREVIEW_MS = 1350;

        // Phase 2: Hold briefly, then smoothly pull & shrink into Your Order with gentle fade
        setTimeout(() => {
            scrim.style.opacity = '0';
            setTimeout(() => scrim.remove(), 340);

            if (REDUCED_MOTION) {
                overlay.style.opacity = '0';
                setTimeout(() => overlay.remove(), 260);
                if (onLandCallback) onLandCallback();
                return;
            }

            const orderCard = document.getElementById('yourOrderCard');
            const navCart = document.querySelector('.nav-cart-btn');
            const isNarrow = window.innerWidth < 900;
            const targetEl = (!isNarrow && orderCard) ? orderCard : navCart;

            if (!targetEl) {
                overlay.remove();
                if (onLandCallback) onLandCallback();
                return;
            }

            const currentRect = overlay.getBoundingClientRect();
            const endRect = targetEl.getBoundingClientRect();

            const startCx = currentRect.left + currentRect.width / 2;
            const startCy = currentRect.top + currentRect.height / 2;
            const endCx = endRect.left + Math.min(endRect.width / 2, 70);
            const endCy = endRect.top + Math.min(endRect.height / 2, 76);

            const dx = endCx - startCx;
            const dy = endCy - startCy;
            const flyDuration = 580;
            const startTs = performance.now();

            overlay.style.transition = 'none';

            function animateFly(now) {
                const t = Math.min(1, (now - startTs) / flyDuration);
                const ease = 1 - Math.pow(1 - t, 3);
                const scale = 1 - ease * 0.86; // smoothly shrinks from 1.0 to 0.14
                const opacity = t > 0.55 ? Math.max(0, 1 - (t - 0.55) / 0.45) : 1;

                overlay.style.transform = `translate3d(${dx * ease}px, ${dy * ease}px, 0) scale(${scale})`;
                overlay.style.opacity = String(opacity);

                if (t < 1) {
                    requestAnimationFrame(animateFly);
                } else {
                    overlay.remove();
                    if (onLandCallback) onLandCallback();
                }
            }

            requestAnimationFrame(animateFly);
        }, HOLD_PREVIEW_MS);
    }

    function matchOptionsForItem(item, modifiers) {
        const optionIds = [];
        const options = Array.isArray(item.options) ? item.options : [];
        for (const mod of modifiers) {
            const match = options.find((opt) => {
                const label = `${opt.name_en || ''} ${opt.option_group || ''}`.toLowerCase();
                if (mod === 'hot') return label.includes('hot');
                if (mod === 'cold' || mod === 'ice') return label.includes('cold') || label.includes('iced');
                if (mod === 'less') return label.includes('less') || label.includes('small');
                if (mod === 'more') return label.includes('extra') || label.includes('large');
                return label.includes(mod);
            });
            if (match && !optionIds.includes(Number(match.id))) optionIds.push(Number(match.id));
        }
        return optionIds;
    }

    async function commitItemToCart(item, modifiers, source) {
        const optionIds = matchOptionsForItem(item, modifiers);
        const notes = modifiers.length > 0 ? modifiers.join(', ') : '';

        // 1. Optimistic update FIRST so Your Order & nav badge update IMMEDIATELY
        lastHighlightedItemId = Number(item.id);
        const prevSnapshot = cartStore.optimisticAdd({
            item_id: item.id,
            name: item.name_en,
            name_en: item.name_en,
            image: item.image,
            price: item.price,
            quantity: 1,
            notes,
        });

        try {
            const formData = new FormData();
            formData.append('csrf_token', cfg.csrfToken || '');
            formData.append('item_id', String(item.id));
            formData.append('quantity', '1');
            formData.append('notes', notes);
            optionIds.forEach((oid) => formData.append('option_ids[]', String(oid)));

            const res = await fetch(cfg.cartAddUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const json = await res.json();

            if (!res.ok || !json || !json.ok || !json.data) {
                cartStore.rollback(prevSnapshot);
                const errMsg = (json && json.error) || 'Could not add item to cart.';
                if (window.BunaUI) window.BunaUI.toast(errMsg, 'error');
                setPreview(errMsg);
                return;
            }

            // Reconcile with authoritative server CartController response (json.data OR json.data.cart)
            const synced = cartStore.setFromServer(json.data, { type: 'server_add', item_id: Number(item.id) });
            const addedRow = synced.items.find((it) => Number(it.item_id) === Number(item.id));
            announce(`${item.name_en} added to your order`);
            setPreview(`Added ${item.name_en} to your order.`);
            showUndoToast(item.name_en, addedRow ? addedRow.unique_key : null, addedRow ? addedRow.quantity : 1);
        } catch (err) {
            console.error('Cart add failed:', err);
            cartStore.rollback(prevSnapshot);
            if (window.BunaUI) window.BunaUI.toast('Network error while adding item.', 'error');
        }
    }

    function showUndoToast(itemName, uniqueKey, newQty) {
        let wrap = document.getElementById('bunaToastWrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'bunaToastWrap';
            wrap.className = 'buna-toast-wrap';
            document.body.appendChild(wrap);
        }
        const el = document.createElement('div');
        el.className = 'buna-toast success';
        el.innerHTML = `<span style="flex:1;">${escapeHtml(itemName)} added</span>` +
            (uniqueKey ? `<button type="button" style="background:rgba(255,255,255,0.2);color:#fff;border:none;border-radius:999px;padding:4px 12px;font-weight:800;cursor:pointer;">Undo</button>` : '');
        wrap.appendChild(el);

        const undoBtn = el.querySelector('button');
        if (undoBtn && uniqueKey) {
            undoBtn.addEventListener('click', () => {
                if (newQty > 1) updateCartItemQty(uniqueKey, newQty - 1);
                else removeCartItem(uniqueKey);
                el.remove();
            });
        }
        setTimeout(() => {
            el.style.transition = 'opacity 0.25s ease';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 260);
        }, UNDO_TOAST_MS);
    }

    // =========================================================================
    // Cart Rendering & Server Mutations
    // =========================================================================
    function resolveCartItemImage(it) {
        const nameLower = String(it.name_en || it.name || '').toLowerCase();
        const base = cfg.baseUrl || '/';
        if (nameLower === 'water') return base + 'public/images/menu/water.jpg';
        let raw = it.image || '';
        if (!raw && Array.isArray(menuItems) && (it.item_id || it.id)) {
            const id = Number(it.item_id || it.id);
            const found = menuItems.find((m) => Number(m.id) === id);
            if (found && found.image) raw = found.image;
        }
        if (!raw) return base + 'public/images/menu/americano.jpg';
        if (/^https?:\/\//i.test(raw)) return raw;
        return base + String(raw).replace(/^\/+/, '');
    }

    function updateCheckoutButton(cart) {
        if (!btnSignCheckout) return;
        const empty = !cart || cart.count <= 0;
        btnSignCheckout.classList.toggle('is-disabled', empty);
        btnSignCheckout.setAttribute('aria-disabled', empty ? 'true' : 'false');
    }

    function renderCartSummary(cart) {
        const totalCount = Number(cart.count || 0);
        if (signCartCountBadge) {
            signCartCountBadge.textContent = totalCount === 1 ? '1 item' : `${totalCount} items`;
        }
        if (!signCartSummary) return;

        const items = Array.isArray(cart.items) ? cart.items : [];
        if (items.length === 0) {
            signCartSummary.innerHTML = `
                <div style="text-align:center;padding:18px 8px;">
                    <p style="color:var(--color-text-muted);margin:0;font-size:0.88rem;">
                        Sign an item to start your order.
                    </p>
                </div>`;
            return;
        }

        const rows = items
            .map((it) => {
                const key = escapeHtml(it.unique_key || '');
                const qty = Number(it.quantity || 1);
                const name = escapeHtml(it.name_en || it.name || 'Item');
                const price = Number(it.line_total || 0).toFixed(2);
                const imgUrl = escapeHtml(resolveCartItemImage(it));
                const flashCls = Number(it.item_id) === lastHighlightedItemId ? 'order-row-flash' : '';

                const details = [];
                if (Array.isArray(it.options) && it.options.length > 0) {
                    details.push(it.options.map((o) => escapeHtml(o.name_en || o.name || '')).filter(Boolean).join(', '));
                }
                if (it.notes) details.push(escapeHtml(it.notes));
                const detailLine = details.length > 0
                    ? `<div style="font-size:0.78rem;color:var(--color-text-muted);margin-top:2px;">${details.join(' · ')}</div>`
                    : '';

                return `<div class="${flashCls}" style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 4px;border-bottom:1px solid var(--color-border-subtle);border-radius:8px;">
                    <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:0;">
                        <img src="${imgUrl}" alt="${name}" style="width:48px;height:48px;border-radius:10px;object-fit:cover;flex-shrink:0;border:1.5px solid var(--color-border);background:#e4d2bc;">
                        <div style="min-width:0;flex:1;">
                            <div style="font-size:0.94rem;font-weight:800;color:var(--color-secondary);">
                                <span class="tabular-nums" style="display:inline-block;background:var(--color-surface-subtle);color:var(--color-primary-dark);border-radius:6px;padding:1px 6px;margin-inline-end:6px;font-size:0.8rem;">${qty}&times;</span>${name}
                            </div>
                            ${detailLine}
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                        <button type="button" class="btn btn-outline" data-cart-qty="${key}" data-next-qty="${qty - 1}" style="width:36px;min-width:36px;min-height:36px;padding:0;font-weight:800;" aria-label="Decrease quantity">&minus;</button>
                        <button type="button" class="btn btn-outline" data-cart-qty="${key}" data-next-qty="${qty + 1}" style="width:36px;min-width:36px;min-height:36px;padding:0;font-weight:800;" aria-label="Increase quantity">+</button>
                        <strong class="tabular-nums" style="min-width:68px;text-align:end;font-size:0.9rem;color:var(--color-primary-dark);">${price} SAR</strong>
                        <button type="button" class="btn btn-outline" data-cart-remove="${key}" style="width:36px;min-width:36px;min-height:36px;padding:0;color:var(--color-danger);border-color:var(--color-danger-border);" title="Remove item" aria-label="Remove item">&times;</button>
                    </div>
                </div>`;
            })
            .join('');

        lastHighlightedItemId = null;

        signCartSummary.innerHTML =
            rows +
            `<div style="display:flex;justify-content:space-between;align-items:center;padding-top:12px;margin-top:4px;font-size:1.05rem;font-weight:800;color:var(--color-secondary);">
                <span>Total (${totalCount} ${totalCount === 1 ? 'item' : 'items'})</span>
                <span class="tabular-nums" style="color:var(--color-primary);">${Number(cart.total || 0).toFixed(2)} SAR</span>
            </div>`;

        signCartSummary.querySelectorAll('[data-cart-qty]').forEach((btn) => {
            btn.addEventListener('click', () => {
                updateCartItemQty(btn.getAttribute('data-cart-qty'), Number(btn.getAttribute('data-next-qty') || 0));
            });
        });
        signCartSummary.querySelectorAll('[data-cart-remove]').forEach((btn) => {
            btn.addEventListener('click', () => removeCartItem(btn.getAttribute('data-cart-remove')));
        });
    }

    async function updateCartItemQty(uniqueKey, quantity) {
        if (!cfg.cartUpdateUrl || !uniqueKey) return;
        try {
            const fd = new FormData();
            fd.append('csrf_token', cfg.csrfToken || '');
            fd.append('unique_key', uniqueKey);
            fd.append('quantity', String(quantity));
            const res = await fetch(cfg.cartUpdateUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const json = await res.json();
            if (json && json.ok && json.data) {
                cartStore.setFromServer(json.data);
            }
        } catch (err) {
            console.warn('Cart update failed:', err);
        }
    }

    async function removeCartItem(uniqueKey) {
        if (!cfg.cartRemoveUrl || !uniqueKey) return;
        try {
            const fd = new FormData();
            fd.append('csrf_token', cfg.csrfToken || '');
            fd.append('unique_key', uniqueKey);
            const res = await fetch(cfg.cartRemoveUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const json = await res.json();
            if (json && json.ok && json.data) {
                cartStore.setFromServer(json.data);
            }
        } catch (err) {
            console.warn('Cart remove failed:', err);
        }
    }

    // =========================================================================
    // Helpers (Ring, Sound, Announcer, Status)
    // =========================================================================
    function setHoldRing(fraction) {
        if (!holdRingEl) return;
        const clamped = Math.max(0, Math.min(1, fraction));
        holdRingEl.style.strokeDashoffset = String(RING_CIRCUMFERENCE * (1 - clamped));
    }

    function playSoftPop() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ac = new AudioCtx();
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(520, ac.currentTime);
            osc.frequency.exponentialRampToValueAtTime(780, ac.currentTime + 0.09);
            gain.gain.setValueAtTime(0.16, ac.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ac.currentTime + 0.16);
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start(ac.currentTime);
            osc.stop(ac.currentTime + 0.16);
        } catch (_) {}
    }

    function triggerShake(el) {
        if (!el || REDUCED_MOTION) return;
        el.classList.remove('shake');
        void el.offsetWidth;
        el.classList.add('shake');
    }

    function announce(msg) {
        if (liveRegionEl) liveRegionEl.textContent = msg;
    }

    function resetBuffers() {
        prevLeft72 = null;
        prevRight72 = null;
        wordBufferNormal = [];
        wordBufferMirrored = [];
        activeWordFrames = 0;
        wordVoteHistory = [];
        resetHold();
    }

    function updateDetectedUI(label, conf) {
        if (detectedBadge) {
            const text = String(label || '—').trim();
            detectedBadge.textContent = text;
            const isWord = text.length > 1 && text !== '—';
            detectedBadge.classList.toggle('is-word', isWord);
        }
        if (detectedConfEl) {
            detectedConfEl.textContent = typeof conf === 'number' ? `${Math.round(conf * 100)}%` : '—';
        }
    }

    function setMotionBadge(text) {
        if (motionBadgeEl) motionBadgeEl.textContent = text;
    }

    function setPreview(text) {
        if (mappedItemPreview) mappedItemPreview.textContent = text;
    }

    function setStatus(text) {
        if (statusTextEl) statusTextEl.textContent = text;
    }

    function showCameraError(msg) {
        if (!cameraErrorBox) return;
        const p = cameraErrorBox.querySelector('[data-err-msg]');
        if (p) p.textContent = msg;
        cameraErrorBox.style.display = 'flex';
    }

    function hideCameraError() {
        if (cameraErrorBox) cameraErrorBox.style.display = 'none';
    }

    function updateNavbarCartBadge(count) {
        document.querySelectorAll('.cart-badge').forEach((badge) => {
            badge.textContent = String(count);
            badge.style.display = count > 0 ? 'inline-flex' : 'none';
        });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
