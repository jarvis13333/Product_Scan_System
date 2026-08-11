/**
 * Product Scan System – Modular JavaScript
 * Namespace: ProductScan
 *
 * Live scanner (Quagga2 for 1D barcodes only):
 *  - Quagga2 LiveStream for Code128 / EAN / UPC / etc.
 *  - Auto-dim assist for bright phone-screen barcodes
 *  - USB / HID wedge barcode gun via hidden input
 */

const ProductScan = (function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /*  Manual Search                                                     */
    /* ------------------------------------------------------------------ */

    function initManualSearch(formId, inputId) {
        var form  = document.getElementById(formId);
        var input = document.getElementById(inputId);
        if (!form || !input) return;

        form.addEventListener('submit', function (e) {
            if (input.value.trim() === '') {
                e.preventDefault();
                showToast('Please enter a barcode number.', 'warning');
                input.focus();
                input.classList.add('is-invalid');
                return;
            }
            input.classList.remove('is-invalid');
        });

        input.addEventListener('input', function () {
            input.classList.remove('is-invalid');
        });
    }

    function initSampleBarcodes() {
        document.querySelectorAll('.sample-barcode').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var barcode = btn.getAttribute('data-barcode');
                var input = document.getElementById('barcodeInput')
                            || document.getElementById('scanBarcodeInput');
                if (input && barcode) {
                    input.value = barcode;
                    input.focus();
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Quagga2 barcode scanner                                           */
    /* ------------------------------------------------------------------ */

    function initScanner(cfg) {
        var btnStart  = document.getElementById(cfg.btnStart);
        var btnStop   = document.getElementById(cfg.btnStop);
        var btnSwitch = document.getElementById(cfg.btnSwitch);
        var targetEl  = document.getElementById(cfg.readerId);
        var hintEl    = document.getElementById(cfg.liveHintId);
        var errorEl   = document.getElementById(cfg.errorId);
        var errorMsg  = document.getElementById(cfg.errorMsgId);
        var statusEl  = document.getElementById(cfg.statusId);
        var displayEl = document.getElementById(cfg.displayId);
        var valueEl   = document.getElementById(cfg.valueId);
        var typeEl    = document.getElementById(cfg.typeId);
        var engineEl  = document.getElementById(cfg.engineId);
        var form      = document.getElementById(cfg.formId);
        var barcodeIn = document.getElementById(cfg.barcodeInputId);
        var fileInput = document.getElementById(cfg.fileInputId);
        var hidInput  = document.getElementById(cfg.hidInputId);
        var scanText  = document.getElementById(cfg.scanTextId);

        if (!btnStart || !targetEl) return;
        if (typeof Quagga === 'undefined') {
            setHint('Quagga2 failed to load. Use manual entry or upload.');
            if (errorEl) {
                showEl(errorEl);
                if (errorMsg) errorMsg.textContent = 'Quagga2 library not available.';
            }
            return;
        }

        var cameras = [];
        var camIndex = 0;
        var scanning = false;
        var submitting = false;
        var quaggaRunning = false;
        var starting = false;
        var lastCode = '';
        var lastAt = 0;
        var pendingCode = '';
        var pendingHits = 0;
        var detectedHandler = null;
        var processedHandler = null;
        var enhanceTimer = null;
        var codeDetector = null;
        var processCanvas = null;
        var processCtx = null;
        var videoTrack = null;
        var dimLevel = 0.55;          // software dim (lower = darker)
        var autoDimLevels = [0.70, 0.55, 0.40, 0.30];
        var autoDimIndex = 0;
        var frameCount = 0;
        var brightnessSlider = document.getElementById(cfg.brightnessId);

        btnStart.addEventListener('click', function () {
            startCamera().catch(showCameraError);
        });
        if (btnStop) {
            btnStop.addEventListener('click', function () {
                stopCamera();
                setHint('Stopped. Click Start to resume.');
            });
        }
        if (btnSwitch) {
            btnSwitch.addEventListener('click', function () {
                switchCamera().catch(showCameraError);
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files[0]) {
                    decodeFromFile(fileInput.files[0]);
                    fileInput.value = '';
                }
            });
        }

        if (hidInput) {
            initHidScanner(hidInput);
        }

        if (brightnessSlider) {
            brightnessSlider.addEventListener('input', function () {
                dimLevel = 0.25 + (Number(brightnessSlider.value) / 100) * 0.75;
                var label = document.getElementById(cfg.brightnessLabelId);
                if (label) label.textContent = brightnessSlider.value + '%';
            });
            // sync initial value
            dimLevel = 0.25 + (Number(brightnessSlider.value) / 100) * 0.75;
        }

        window.addEventListener('beforeunload', function () {
            stopCamera();
        });

        // Do NOT auto-start Quagga — avoids race crash on page load.
        // User clicks Start (more reliable on desktop webcams).
        if (cfg.autoStart) {
            setTimeout(function () {
                if (!scanning && !starting) {
                    startCamera().catch(function (err) {
                        // Soft-fail on auto-start; keep Start button usable
                        console.warn('Auto-start skipped:', err);
                        starting = false;
                        scanning = false;
                        quaggaRunning = false;
                        updateButtons(false);
                        hideEl(statusEl);
                        btnStart.disabled = false;
                        setHint('Click Start to open camera', false);
                    });
                }
            }, 1200);
        }

        function setHint(text, isLive) {
            if (!hintEl) return;
            hintEl.textContent = text || '';
            hintEl.classList.toggle('d-none', !text);
            hintEl.classList.toggle('is-scanning', !!isLive);
        }

        function setEngine(text) {
            if (engineEl) engineEl.textContent = text;
        }

        function updateButtons(live) {
            btnStart.classList.toggle('d-none', live);
            btnStart.disabled = live;
            if (btnStop) btnStop.classList.toggle('d-none', !live);
            if (btnSwitch) {
                btnSwitch.classList.toggle('d-none', !live || cameras.length < 2);
            }
            targetEl.classList.toggle('is-live', live);
        }

        /* ---------- Quagga camera ---------- */

        async function startCamera() {
            if (submitting || starting) return;
            starting = true;

            hideEl(errorEl);
            hideEl(displayEl);
            showEl(statusEl);
            setHint('Initializing camera…', false);
            btnStart.disabled = true;

            await stopCamera(true);

            try {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    throw new Error('Camera API not available in this browser.');
                }

                // Permission warm-up so device labels / ids become available
                try {
                    var warm = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    warm.getTracks().forEach(function (t) { t.stop(); });
                } catch (warmErr) {
                    // continue — Quagga will request again
                }

                var devices = await navigator.mediaDevices.enumerateDevices();
                cameras = devices.filter(function (d) {
                    return d.kind === 'videoinput' && d.deviceId;
                });

                var constraints = {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: { ideal: 'environment' }
                };

                var backIdx = cameras.findIndex(function (c) {
                    return /back|rear|environment|hou|后|後/i.test(c.label || '');
                });
                if (backIdx >= 0 && camIndex === 0) camIndex = backIdx;

                // Only use exact deviceId when it is a real non-empty id
                if (cameras.length && cameras[camIndex] && cameras[camIndex].deviceId) {
                    constraints = {
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                        deviceId: { exact: cameras[camIndex].deviceId }
                    };
                }

                targetEl.innerHTML = '';

                await initQuagga(constraints);

                detectedHandler = function (result) {
                    try {
                        if (!scanning || !result || !result.codeResult) return;
                        var code = String(result.codeResult.code || '').trim();
                        if (!code) return;
                        acceptCandidate(code, result.codeResult.format || 'barcode');
                    } catch (e) { /* ignore detect handler errors */ }
                };

                // Prevent Quagga overlay crash when localization box is null
                processedHandler = function (result) {
                    // no-op: skip ImageDebug drawing that can throw on null box.x
                };

                Quagga.onDetected(detectedHandler);
                Quagga.onProcessed(processedHandler);

                Quagga.start();
                quaggaRunning = true;
                scanning = true;
                starting = false;

                hideEl(statusEl);
                updateButtons(true);
                setEngine('Engine: Quagga2 barcode');
                setHint('Scanning barcode — hold steady', true);

                await applyAutoExposure();
                startEnhanceLoop();

                try {
                    var refreshed = await navigator.mediaDevices.enumerateDevices();
                    cameras = refreshed.filter(function (d) {
                        return d.kind === 'videoinput' && d.deviceId;
                    });
                    if (btnSwitch) {
                        btnSwitch.classList.toggle('d-none', cameras.length < 2);
                    }
                } catch (e) { /* ignore */ }
            } catch (err) {
                starting = false;
                quaggaRunning = false;
                scanning = false;
                throw err;
            }
        }

        function initQuagga(constraints) {
            return new Promise(function (resolve, reject) {
                try {
                    Quagga.init({
                        inputStream: {
                            name: 'Live',
                            type: 'LiveStream',
                            target: targetEl,
                            constraints: constraints
                            // no `area` — avoids null box.x crashes on some webcams
                        },
                        locator: { patchSize: 'medium', halfSample: true },
                        numOfWorkers: 0, // more stable on Windows / XAMPP localhost
                        frequency: 10,
                        decoder: {
                            readers: [
                                'code_128_reader',
                                'code_39_reader',
                                'ean_reader',
                                'ean_8_reader',
                                'upc_reader',
                                'upc_e_reader',
                                'codabar_reader'
                            ],
                            multiple: false
                        },
                        locate: true
                    }, function (err) {
                        if (err) {
                            // Retry once with simplest constraints
                            Quagga.init({
                                inputStream: {
                                    name: 'Live',
                                    type: 'LiveStream',
                                    target: targetEl,
                                    constraints: { facingMode: 'user' }
                                },
                                locator: { patchSize: 'medium', halfSample: true },
                                numOfWorkers: 0,
                                frequency: 8,
                                decoder: {
                                    readers: ['code_128_reader', 'ean_reader', 'upc_reader'],
                                    multiple: false
                                },
                                locate: true
                            }, function (err2) {
                                if (err2) reject(err2);
                                else resolve();
                            });
                        } else {
                            resolve();
                        }
                    });
                } catch (e) {
                    reject(e);
                }
            });
        }

        /**
         * Ask camera to reduce exposure / brightness when supported.
         */
        async function applyAutoExposure() {
            try {
                var video = targetEl.querySelector('video');
                if (!video || !video.srcObject) return;
                videoTrack = video.srcObject.getVideoTracks()[0] || null;
                if (!videoTrack || typeof videoTrack.getCapabilities !== 'function') return;

                var caps = videoTrack.getCapabilities() || {};
                var advanced = [];

                if (caps.exposureMode && caps.exposureMode.indexOf('continuous') >= 0) {
                    advanced.push({ exposureMode: 'continuous' });
                }
                if (caps.exposureCompensation) {
                    // Mild underexposure helps bright screens
                    var ecMin = caps.exposureCompensation.min;
                    var ecTarget = Math.max(ecMin, -0.7);
                    advanced.push({ exposureCompensation: ecTarget });
                }
                if (caps.brightness) {
                    var bMin = caps.brightness.min;
                    var bMax = caps.brightness.max;
                    var bTarget = bMin + (bMax - bMin) * 0.45;
                    advanced.push({ brightness: bTarget });
                }

                if (advanced.length) {
                    await videoTrack.applyConstraints({ advanced: advanced });
                }
            } catch (e) {
                console.warn('Auto exposure not supported:', e);
            }
        }

        /**
         * @param {boolean} [silent] skip UI placeholder reset when restarting
         */
        async function stopCamera(silent) {
            scanning = false;
            pendingCode = '';
            pendingHits = 0;
            stopEnhanceLoop();
            videoTrack = null;

            try {
                if (detectedHandler) Quagga.offDetected(detectedHandler);
            } catch (e) { /* ignore */ }
            detectedHandler = null;

            try {
                if (processedHandler) Quagga.offProcessed(processedHandler);
            } catch (e) { /* ignore */ }
            processedHandler = null;

            // Only stop Quagga if it was actually started (prevents null.x crash)
            if (quaggaRunning) {
                try { Quagga.stop(); } catch (e2) { /* ignore */ }
                quaggaRunning = false;
            }

            try {
                targetEl.querySelectorAll('video, canvas').forEach(function (n) {
                    try {
                        if (n.srcObject) {
                            n.srcObject.getTracks().forEach(function (t) { t.stop(); });
                            n.srcObject = null;
                        }
                    } catch (e3) { /* ignore */ }
                    n.remove();
                });
            } catch (e4) { /* ignore */ }

            if (!silent) {
                targetEl.innerHTML =
                    '<div class="scanner-placeholder text-center text-white-50 p-5">' +
                    '<i class="bi bi-camera-video" style="font-size:2.5rem"></i>' +
                    '<p class="mb-0 mt-2 small">Click Start to open camera</p>' +
                    '</div>';
                updateButtons(false);
                hideEl(statusEl);
                btnStart.disabled = false;
            }
        }

        async function switchCamera() {
            if (cameras.length < 2) {
                showToast('Only one camera available.', 'info');
                return;
            }
            camIndex = (camIndex + 1) % cameras.length;
            setHint('Switching camera…', false);
            await startCamera();
        }

        /* ---------- Candidate confirm / debounce ---------- */

        function acceptCandidate(code, format, minHits) {
            if (!code || submitting) return;
            code = String(code).trim();
            if (!code || code.length < 3) return;

            minHits = minHits || 2;

            if (code === pendingCode) pendingHits += 1;
            else {
                pendingCode = code;
                pendingHits = 1;
                setHint('Detected… confirming (' + (format || 'code') + ')', true);
            }

            if (pendingHits < minHits) return;

            var now = Date.now();
            if (code === lastCode && now - lastAt < 1200) {
                pendingCode = '';
                pendingHits = 0;
                return;
            }

            lastCode = code;
            lastAt = now;
            pendingCode = '';
            pendingHits = 0;
            onCodeFound(code, format || '');
        }

        /* ---------- Auto-dim enhance loop (1D barcodes on bright screens) ---------- */

        function startEnhanceLoop() {
            stopEnhanceLoopTimersOnly();

            if (!processCanvas) {
                processCanvas = document.createElement('canvas');
                processCtx = processCanvas.getContext('2d', { willReadFrequently: true });
            }

            if (typeof window.BarcodeDetector === 'function') {
                try {
                    codeDetector = new BarcodeDetector({
                        formats: [
                            'ean_13', 'ean_8', 'code_128', 'code_39',
                            'code_93', 'upc_a', 'upc_e', 'codabar', 'itf'
                        ]
                    });
                } catch (e) {
                    try { codeDetector = new BarcodeDetector(); }
                    catch (e2) { codeDetector = null; }
                }
            }

            var tick = function () {
                if (!scanning) return;
                var video = targetEl.querySelector('video');
                if (!video || video.readyState < 2) {
                    enhanceTimer = setTimeout(tick, 180);
                    return;
                }

                frameCount += 1;
                if (frameCount % 8 === 0) {
                    autoDimIndex = (autoDimIndex + 1) % autoDimLevels.length;
                }

                var sliderDim = dimLevel;
                var autoDim = autoDimLevels[autoDimIndex];
                var useDim = Math.min(sliderDim, autoDim);

                var canvas = buildDimmedFrame(video, useDim, 1.45);
                if (!canvas) {
                    enhanceTimer = setTimeout(tick, 160);
                    return;
                }

                var next = function () {
                    if (scanning) enhanceTimer = setTimeout(tick, 140);
                };

                if (codeDetector) {
                    codeDetector.detect(canvas)
                        .then(function (codes) {
                            if (!scanning) return;
                            if (codes && codes.length && codes[0].rawValue) {
                                acceptCandidate(
                                    String(codes[0].rawValue).trim(),
                                    codes[0].format || 'processed',
                                    2
                                );
                            }
                            next();
                        })
                        .catch(next);
                } else {
                    if (frameCount % 3 === 0) {
                        try {
                            var dataUrl = canvas.toDataURL('image/jpeg', 0.7);
                            Quagga.decodeSingle({
                                src: dataUrl,
                                numOfWorkers: 0,
                                locate: true,
                                inputStream: { size: 800 },
                                decoder: {
                                    readers: [
                                        'code_128_reader', 'ean_reader', 'ean_8_reader',
                                        'upc_reader', 'upc_e_reader', 'code_39_reader'
                                    ]
                                }
                            }, function (result) {
                                if (result && result.codeResult && result.codeResult.code) {
                                    acceptCandidate(
                                        String(result.codeResult.code).trim(),
                                        result.codeResult.format || 'barcode',
                                        2
                                    );
                                }
                                next();
                            });
                            return;
                        } catch (e) { /* fall through */ }
                    }
                    next();
                }
            };

            enhanceTimer = setTimeout(tick, 250);
        }

        function stopEnhanceLoopTimersOnly() {
            if (enhanceTimer) clearTimeout(enhanceTimer);
            enhanceTimer = null;
        }

        function stopEnhanceLoop() {
            stopEnhanceLoopTimersOnly();
            codeDetector = null;
        }

        /**
         * Draw video frame darkened + contrast-boosted for screen barcodes.
         * @param {HTMLVideoElement} video
         * @param {number} brightness 0.2–1.0
         * @param {number} contrast
         */
        function buildDimmedFrame(video, brightness, contrast) {
            if (!processCtx || !video.videoWidth) return null;

            var maxW = 960;
            var scale = video.videoWidth > maxW ? maxW / video.videoWidth : 1;
            var w = Math.round(video.videoWidth * scale);
            var h = Math.round(video.videoHeight * scale);
            processCanvas.width = w;
            processCanvas.height = h;

            processCtx.drawImage(video, 0, 0, w, h);

            try {
                var imageData = processCtx.getImageData(0, 0, w, h);
                var data = imageData.data;
                var b = brightness;
                var c = contrast;
                var intercept = 128 * (1 - c);

                for (var i = 0; i < data.length; i += 4) {
                    // grayscale then dim + contrast
                    var g = (0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]) * b;
                    g = c * g + intercept;
                    if (g < 0) g = 0;
                    if (g > 255) g = 255;
                    // Soft threshold helps blown-out white screens
                    if (g > 210) g = 255;
                    else if (g < 70) g = 0;
                    data[i] = data[i + 1] = data[i + 2] = g;
                }
                processCtx.putImageData(imageData, 0, 0);
            } catch (e) {
                // Still return drawn frame if pixel ops fail
            }

            return processCanvas;
        }

        /* ---------- Success → product lookup ---------- */

        function onCodeFound(code, format) {
            if (!code || submitting) return;
            submitting = true;

            if (valueEl) valueEl.textContent = code;
            if (typeEl) typeEl.textContent = format || '—';
            if (scanText) scanText.value = code;
            showEl(displayEl);
            setHint('Locked: ' + code, false);
            playBeep();

            stopCamera().then(function () {
                if (barcodeIn && form) {
                    barcodeIn.value = code;
                    setTimeout(function () { form.submit(); }, 250);
                } else {
                    submitting = false;
                }
            });
        }

        /* ---------- Image upload (Quagga decodeSingle / Detector) ---------- */

        function decodeFromFile(file) {
            hideEl(errorEl);
            showToast('Decoding image…', 'info');
            decodeFileWithDetectorOrQuagga(file);
        }

        function decodeFileWithDetectorOrQuagga(file) {
            if (typeof window.BarcodeDetector === 'function') {
                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    var det;
                    try {
                        det = new BarcodeDetector({
                            formats: [
                                'ean_13', 'ean_8', 'code_128', 'code_39',
                                'upc_a', 'upc_e', 'codabar', 'itf'
                            ]
                        });
                    } catch (e) {
                        det = new BarcodeDetector();
                    }

                    det.detect(img)
                        .then(function (codes) {
                            URL.revokeObjectURL(url);
                            if (codes && codes.length && codes[0].rawValue) {
                                onCodeFound(String(codes[0].rawValue).trim(), codes[0].format || '');
                            } else {
                                decodeFileWithQuagga(file);
                            }
                        })
                        .catch(function () {
                            URL.revokeObjectURL(url);
                            decodeFileWithQuagga(file);
                        });
                };
                img.onerror = function () {
                    URL.revokeObjectURL(url);
                    decodeFileWithQuagga(file);
                };
                img.src = url;
                return;
            }

            decodeFileWithQuagga(file);
        }

        function decodeFileWithQuagga(file) {
            var url = URL.createObjectURL(file);
            Quagga.decodeSingle({
                src: url,
                numOfWorkers: 0,
                locate: true,
                inputStream: { size: 1280 },
                decoder: {
                    readers: [
                        'code_128_reader', 'code_39_reader', 'ean_reader',
                        'ean_8_reader', 'upc_reader', 'upc_e_reader', 'codabar_reader'
                    ]
                }
            }, function (result) {
                URL.revokeObjectURL(url);
                if (result && result.codeResult && result.codeResult.code) {
                    onCodeFound(String(result.codeResult.code).trim(), result.codeResult.format || '');
                } else {
                    showToast('No barcode found in image.', 'warning');
                }
            });
        }

        /* ---------- USB HID wedge ---------- */

        function initHidScanner(input) {
            var buffer = '';
            var timer = null;

            // Keep focus friendly: click page focuses HID field when idle
            input.addEventListener('focus', function () {
                setHint('USB scanner ready — scan with the gun', false);
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    var code = (buffer || input.value).trim();
                    buffer = '';
                    input.value = '';
                    if (code.length >= 3) onCodeFound(code, 'hid');
                    return;
                }

                if (e.key.length === 1) {
                    buffer += e.key;
                    clearTimeout(timer);
                    timer = setTimeout(function () { buffer = ''; }, 80);
                }
            });
        }

        function showCameraError(err) {
            starting = false;
            scanning = false;
            quaggaRunning = false;
            stopCamera();
            showEl(errorEl);
            updateButtons(false);
            btnStart.disabled = false;

            var msg = 'Unable to access the camera.';
            var errStr = String(err && (err.message || err.name || err)).toLowerCase();

            if (errStr.indexOf('permission') >= 0 || errStr.indexOf('notallowed') >= 0 || errStr.indexOf('denied') >= 0) {
                msg = 'Camera permission denied. Allow access, then click Start again.';
            } else if (errStr.indexOf('notfound') >= 0 || errStr.indexOf('not found') >= 0) {
                msg = 'No camera found. Use USB scanner, upload, or manual entry.';
            } else if (errStr.indexOf('secure') >= 0 || errStr.indexOf('https') >= 0) {
                msg = 'Camera needs localhost or HTTPS.';
            } else if (errStr.indexOf('in use') >= 0 || errStr.indexOf('notreadable') >= 0) {
                msg = 'Camera is in use by another app. Close it and try again.';
            } else if (errStr.indexOf("reading 'x'") >= 0 || errStr.indexOf('null') >= 0) {
                msg = 'Scanner failed to initialize. Click Start again. If it keeps failing, try Switch Cam or Upload.';
            } else if (err && err.message) {
                msg = err.message;
            }

            if (errorMsg) errorMsg.textContent = msg;
            setEngine('Engine: unavailable');
            setHint('Click Start to try again', false);
            console.warn('Camera error:', err);
        }

        function playBeep() {
            try {
                var ctx = new (window.AudioContext || window.webkitAudioContext)();
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.frequency.value = 880;
                gain.gain.value = 0.08;
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                setTimeout(function () { osc.stop(); ctx.close(); }, 140);
            } catch (e) { /* ignore */ }
            if (navigator.vibrate) {
                try { navigator.vibrate(80); } catch (e2) { /* ignore */ }
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                           */
    /* ------------------------------------------------------------------ */

    function showEl(el) {
        if (el) el.classList.remove('d-none');
    }

    function hideEl(el) {
        if (el) el.classList.add('d-none');
    }

    function showToast(message, type) {
        type = type || 'info';
        var wrapper = document.createElement('div');
        wrapper.className = 'position-fixed top-0 start-50 translate-middle-x p-3';
        wrapper.style.zIndex = '1090';
        wrapper.innerHTML =
            '<div class="alert alert-' + type + ' alert-dismissible fade show shadow" role="alert">' +
            '<i class="bi bi-exclamation-circle me-2"></i>' + message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
            '</div>';
        document.body.appendChild(wrapper);
        setTimeout(function () { wrapper.remove(); }, 3200);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initManualSearch('manualSearchForm', 'barcodeInput');
        initManualSearch('scanManualForm', 'scanBarcodeInput');
        initSampleBarcodes();
    });

    return {
        initScanner: initScanner,
        initManualSearch: initManualSearch,
        showToast: showToast
    };
})();
