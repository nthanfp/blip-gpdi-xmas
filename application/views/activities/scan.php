<!DOCTYPE html>
<html lang="en">

<head>
    <?php $this->load->view('partial/activities/head.php') ?>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        #reader {
            width: 100%;
            min-height: 240px;
            border-radius: 0.375rem;
            overflow: hidden;
            background: #1c1917;
        }

        #reader__dashboard {
            display: none !important;
        }

        #reader video {
            object-fit: cover;
        }

        .scan-frame {
            position: relative;
        }

        .scan-frame::after {
            content: '';
            position: absolute;
            inset: 18% 12%;
            border: 3px solid rgba(214, 158, 46, 0.85);
            border-radius: 8px;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.35);
            pointer-events: none;
            z-index: 2;
        }

        .scan-code {
            letter-spacing: 0.14em;
            font-weight: 700;
        }

        .scan-seat {
            font-size: 0.75rem;
        }

        .scan-person {
            border: 1px solid #e9ecef;
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
            background: #f8f9fa;
        }
    </style>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">
        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">
            <div class="row mb-3">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted font-italic">PIC / Usher — scan QR or enter registration code; seats show when already assigned in Seating Layout</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-5 col-md-6 mb-3">
                    <div class="card card-outline card-secondary">
                        <div class="card-header py-2">
                            <h3 class="card-title"><i class="fas fa-keyboard mr-1"></i> Registration Code</h3>
                        </div>
                        <div class="card-body">
                            <form id="manualForm" autocomplete="off">
                                <div class="input-group">
                                    <input id="manualCode" name="code" type="text" inputmode="text"
                                        autocapitalize="characters" spellcheck="false" placeholder="e.g. AB3K7"
                                        class="form-control form-control-lg text-uppercase font-weight-bold">
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Find
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <p class="text-muted mb-0 mt-2 small">
                                Scan the QR on the registrant's phone, or type the 5-character code. Full URL <code>/p/XXXXX</code> also works.
                            </p>
                        </div>
                    </div>

                    <div class="card card-outline card-secondary">
                        <div class="card-header py-2">
                            <h3 class="card-title"><i class="fas fa-camera mr-1"></i> QR Camera</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-sm btn-warning" id="btnCam">Start</button>
                            </div>
                        </div>
                        <div class="card-body py-2">
                            <div id="reader" class="scan-frame mb-2 d-none"></div>
                            <p id="camHint" class="text-muted small mb-0">
                                Press Start then point the camera at the QR code.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7 col-md-6 mb-3">
                    <div id="resultCard" class="card card-outline card-secondary d-none">
                        <div id="resultBanner" class="card-header py-2 d-flex justify-content-between align-items-center">
                            <span id="resultStatus" class="text-xs font-weight-bold text-uppercase"></span>
                            <span id="resultCode" class="scan-code"></span>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <p id="resultFloor" class="mb-1 font-weight-semibold"></p>
                                <p id="resultPhone" class="mb-0 text-muted"></p>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted text-uppercase" style="letter-spacing:0.12em;font-size:0.7rem;">Attendees</span>
                            </div>
                            <ul id="resultList" class="list-unstyled mb-0 space-y-2"></ul>
                        </div>
                    </div>

                    <div id="emptyState" class="card card-outline card-secondary">
                        <div class="card-body text-center text-muted py-5">
                            <i class="fas fa-qrcode fa-2x mb-2 d-block"></i>
                            <p id="emptyMsg" class="mb-0">No scan result yet.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->load->view('partial/activities/footer.php') ?>
    </div>

    <?php $this->load->view('partial/activities/foot.php') ?>

        <script>
            (function() {
                var lookupUrl = <?php echo json_encode(site_url('activities/scan/data_lookup')); ?>;
                var setStatusUrl = <?php echo json_encode(site_url('activities/scan/data_set_status')); ?>;
                var csrfName = document.querySelector('meta[name="csrf-token-name"]').getAttribute('content');
                var csrfValue = document.querySelector('meta[name="csrf-token-value"]').getAttribute('content');
                var currentCode = '';

                var manualForm = document.getElementById('manualForm');
                var manualCode = document.getElementById('manualCode');
                var resultCard = document.getElementById('resultCard');
                var emptyState = document.getElementById('emptyState');
                var emptyMsg = document.getElementById('emptyMsg');
                var btnCam = document.getElementById('btnCam');
                var readerEl = document.getElementById('reader');
                var camHint = document.getElementById('camHint');

                var html5Qr = null;
                var camRunning = false;
                var lastCode = '';
                var lastAt = 0;
                var looking = false;

                function statusLabel(s) {
                    s = String(s);
                    if (s === '3') return { text: 'Checked-in', bg: 'bg-primary', fg: 'text-white' };
                    if (s === '1') return { text: 'Confirmed', bg: 'bg-success', fg: 'text-white' };
                    if (s === '2') return { text: 'Cancelled', bg: 'bg-danger', fg: 'text-white' };
                    return { text: 'Pending', bg: 'bg-warning', fg: 'text-dark' };
                }

                function attendeeStatus(s) {
                    s = String(s);
                    if (s === '3') return { text: 'Checked-in', cls: 'badge-primary' };
                    if (s === '1') return { text: 'Confirmed', cls: 'badge-success' };
                    if (s === '2') return { text: 'Cancelled', cls: 'badge-danger' };
                    return { text: 'Pending', cls: 'badge-warning' };
                }

                function actionForStatus(s) {
                    s = String(s);
                    if (s === '0') return { action: 'confirm', label: 'Confirm', cls: 'btn-sm btn-outline-success' };
                    if (s === '1') return { action: 'checkin', label: 'Check-in', cls: 'btn-sm btn-success' };
                    return null;
                }

                function seatText(a) {
                    if (!a.seat_number && a.seat_number !== 0) {
                        return { label: 'No seat yet', cls: 'badge-secondary' };
                    }
                    var parts = [];
                    if (a.seat_floor_name) parts.push(a.seat_floor_name);
                    else if (a.row_label) parts.push('Row ' + a.row_label);
                    if (a.row_label && a.seat_floor_name) parts.push('Row ' + a.row_label);
                    parts.push('Seat ' + a.seat_number);
                    return { label: parts.join(' · '), cls: 'badge-info' };
                }

                function showEmpty(msg) {
                    resultCard.classList.add('d-none');
                    emptyState.classList.remove('d-none');
                    emptyMsg.textContent = msg;
                }

                function showResult(d) {
                    emptyState.classList.add('d-none');
                    resultCard.classList.remove('d-none');

                    var st = statusLabel(d.status);
                    var banner = document.getElementById('resultBanner');
                    banner.className = 'card-header py-2 d-flex justify-content-between align-items-center ' + st.bg;
                    document.getElementById('resultStatus').textContent = st.text;
                    document.getElementById('resultStatus').className = 'text-xs font-weight-bold text-uppercase ' + st.fg;
                    document.getElementById('resultCode').textContent = d.ref_code || '—';
                    document.getElementById('resultCode').className = 'scan-code ' + st.fg;

                    var floorBits = [];
                    if (d.floor_name) floorBits.push(d.floor_name);
                    else if (d.floor) floorBits.push('Floor ' + d.floor);
                    document.getElementById('resultFloor').textContent = floorBits.join('') || 'Floor -';
                    document.getElementById('resultPhone').textContent = d.phone ? 'HP: ' + d.phone : '';

                    var list = document.getElementById('resultList');
                    list.innerHTML = '';
                    var people = d.attendees || [];
                    if (!people.length) {
                        list.innerHTML = '<li class="text-muted">No attendees.</li>';
                        return;
                    }
                    people.forEach(function(a, i) {
                        var as = attendeeStatus(a.status);
                        var seat = seatText(a);
                        var act = actionForStatus(a.status);
                        var li = document.createElement('li');
                        li.className = 'scan-person mb-2 d-flex justify-content-between align-items-start';
                        var right = '<span class="badge ' + as.cls + ' align-self-center">' + as.text + '</span>';
                        if (act) {
                            right =
                                '<div class="text-right shrink-0">' +
                                '<span class="badge ' + as.cls + ' d-block mb-1">' + as.text + '</span>' +
                                '<button type="button" class="btn ' + act.cls + ' scan-act" ' +
                                'data-attendee="' + Number(a.attendeeid || 0) + '" ' +
                                'data-action="' + act.action + '">' + act.label + '</button>' +
                                '</div>';
                        }
                        li.innerHTML =
                            '<div class="pr-2">' +
                            '<div class="font-weight-semibold">' +
                            (i + 1) + '. ' + escapeHtml(a.name || '-') +
                            (a.age ? ' <span class="text-muted font-weight-normal">(' + escapeHtml(String(a.age)) + ' th)</span>' : '') +
                            '</div>' +
                            '<span class="badge ' + seat.cls + ' scan-seat mt-1">' +
                            escapeHtml(seat.label) + '</span>' +
                            '</div>' +
                            right;
                        list.appendChild(li);
                    });
                }

                function setAttendeeStatus(attendeeid, action, btn) {
                    if (!attendeeid || !action) return;
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = '…';
                    }
                    var body = new URLSearchParams();
                    body.set('attendeeid', String(attendeeid));
                    body.set('action', action);
                    body.set(csrfName, csrfValue);

                    fetch(setStatusUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString(),
                            credentials: 'same-origin'
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(j) {
                            if (j && j.success) {
                                if (currentCode) lookup(currentCode, false);
                            } else {
                                if (btn) {
                                    btn.disabled = false;
                                    btn.textContent = action === 'confirm' ? 'Confirm' : 'Check-in';
                                }
                                alert((j && j.message) || 'Failed to update status.');
                            }
                        })
                        .catch(function() {
                            if (btn) {
                                btn.disabled = false;
                                btn.textContent = action === 'confirm' ? 'Confirm' : 'Check-in';
                            }
                            alert('Failed to reach server.');
                        });
                }

                document.getElementById('resultList').addEventListener('click', function(e) {
                    var btn = e.target.closest('.scan-act');
                    if (!btn) return;
                    setAttendeeStatus(btn.getAttribute('data-attendee'), btn.getAttribute('data-action'), btn);
                });

                function escapeHtml(s) {
                    return String(s)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function extractCode(raw) {
                    raw = String(raw || '').trim();
                    var m = raw.match(/\/p\/([A-Za-z0-9]{4,12})/i);
                    if (m) return m[1].toUpperCase();
                    m = raw.match(/\b([A-Za-z0-9]{5})\b/);
                    if (m) return m[1].toUpperCase();
                    var t = raw.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
                    if (t.length >= 4 && t.length <= 12) return t;
                    return '';
                }

                function lookup(code, fromScan) {
                    code = extractCode(code);
                    if (!code) {
                        showEmpty('Invalid code.');
                        return;
                    }
                    currentCode = code;
                    if (looking) return;
                    looking = true;
                    if (fromScan) {
                        emptyState.classList.remove('d-none');
                        resultCard.classList.add('d-none');
                        emptyMsg.textContent = 'Loading ' + code + '…';
                    }

                    var body = new URLSearchParams();
                    body.set('code', code);
                    body.set(csrfName, csrfValue);

                    fetch(lookupUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString(),
                            credentials: 'same-origin'
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(j) {
                            looking = false;
                            if (j && j.success && j.data) {
                                showResult(j.data);
                            } else {
                                showEmpty((j && j.message) || 'Data not found.');
                            }
                        })
                        .catch(function() {
                            looking = false;
                            showEmpty('Failed to reach server. Try again.');
                        });
                }

                manualForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    lookup(manualCode.value, true);
                });

                function onScan(decoded) {
                    var now = Date.now();
                    var code = extractCode(decoded);
                    if (!code) return;
                    if (code === lastCode && now - lastAt < 4000) return;
                    lastCode = code;
                    lastAt = now;
                    manualCode.value = code;
                    lookup(code, true);
                    camHint.textContent = 'Locked: ' + code + ' — aim at the next QR when ready.';
                }

                btnCam.addEventListener('click', function() {
                    if (!window.Html5Qrcode) {
                        camHint.textContent = 'Camera library failed to load. Use manual code input.';
                        return;
                    }
                    if (camRunning && html5Qr) {
                        html5Qr.stop().then(function() {
                            camRunning = false;
                            btnCam.textContent = 'Start';
                            readerEl.classList.add('d-none');
                            camHint.textContent = 'Camera stopped.';
                        }).catch(function() {});
                        return;
                    }

                    readerEl.classList.remove('d-none');
                    btnCam.textContent = 'Stop';
                    camHint.textContent = 'Searching for QR…';

                    if (!html5Qr) {
                        html5Qr = new Html5Qrcode('reader');
                    }

                    html5Qr.start({
                            facingMode: 'environment'
                        }, {
                            fps: 10,
                            qrbox: function(w, h) {
                                var size = Math.min(w, h);
                                return { width: Math.floor(size * 0.75), height: Math.floor(size * 0.75) };
                            },
                            aspectRatio: 1.0
                        }, function(decodedText) { onScan(decodedText); }, function() {}).then(function() {
                            camRunning = true;
                            camHint.textContent = 'Point the camera at the registrant QR code.';
                        }).catch(function(err) {
                            camRunning = false;
                            btnCam.textContent = 'Start';
                            readerEl.classList.add('d-none');
                            camHint.textContent = 'Camera not accessible (' + (err && err.message ? err.message : err) + '). Use manual code input.';
                        });
                });

                /* Prefill ?code= for deep link / testing */
                var params = new URLSearchParams(window.location.search);
                if (params.get('code')) {
                    manualCode.value = params.get('code');
                    lookup(params.get('code'), true);
                }
            })();
        </script>
    </div>
</body>

</html>
