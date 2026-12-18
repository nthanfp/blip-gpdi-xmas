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
            border-bottom: 1px solid #e9ecef;
            padding: 0.5rem 0;
        }

        .scan-person:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .scan-person:first-child {
            padding-top: 0;
        }

        /* Tombol aksi besar — tap target nyaman di mobile */
        .scan-act {
            min-width: 96px;
            min-height: 36px;
            font-weight: 600;
            border-radius: 0.375rem;
        }

        /* Placeholder tetap teks biasa (tidak ikut uppercase/bold input) */
        #manualCode::placeholder {
            text-transform: none;
            font-weight: 400;
            letter-spacing: normal;
            opacity: 1;
        }

        /* Suggest search (nama / no HP) */
        #codeSuggest .list-group-item {
            padding: 0.45rem 0.6rem;
            cursor: pointer;
        }

        #codeSuggest .sg-code {
            font-weight: 700;
            letter-spacing: 0.06em;
        }
    </style>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">
        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">

            <div class="row">
                <div class="col-lg-5 col-md-6 mb-3">
                    <!-- Tanpa card: toolbar scan (border-bottom tipis) -->
                    <div class="border-bottom pb-2 mb-2 d-flex align-items-center">
                        <span class="text-muted text-uppercase mr-auto" style="letter-spacing:.1em;font-size:.7rem;">
                            <i class="fas fa-qrcode mr-1"></i> Scan
                        </span>
                        <div class="btn-group btn-group-sm mr-1" id="scanModeToggle" role="group" aria-label="Scan mode">
                            <button type="button" class="btn btn-outline-primary active" data-mode="code">
                                <i class="fas fa-keyboard mr-1"></i><span class="d-none d-sm-inline">Code</span>
                            </button>
                            <button type="button" class="btn btn-outline-primary" data-mode="camera">
                                <i class="fas fa-camera mr-1"></i><span class="d-none d-sm-inline">Camera</span>
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshCache"
                            title="Hard refresh cache data" style="min-height:31px">
                            <i class="fas fa-sync" id="refreshCacheIcon"></i>
                        </button>
                    </div>

                    <!-- Mode: Code -->
                    <div id="modeCode">
                        <form id="manualForm" autocomplete="off">
                            <div class="input-group">
                                <input id="manualCode" name="code" type="text" inputmode="text"
                                    autocapitalize="characters" spellcheck="false" placeholder="Code / Name / Phone"
                                    class="form-control form-control-lg text-uppercase font-weight-bold">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Find
                                    </button>
                                </div>
                            </div>
                        </form>
                        <div id="codeSuggest" class="list-group mt-1 d-none"></div>
                        <p class="text-muted mb-0 mt-2 small">
                            Type the 5-character code, name, or phone — or paste a URL <code>/p/XXXXX</code>.
                        </p>
                    </div>

                    <!-- Mode: Camera -->
                    <div id="modeCamera" class="d-none">
                        <div id="reader" class="scan-frame d-none"></div>
                        <p id="camHint" class="text-muted small mb-0 text-center">
                            Starting camera…
                        </p>
                    </div>
                </div>

                <div class="col-lg-7 col-md-6 mb-3">
                    <div id="resultCard" class="card card-outline card-secondary d-none">
                        <div id="resultBanner" class="card-header py-2 d-flex justify-content-between align-items-center">
                            <span id="resultStatus" class="text-xs font-weight-bold text-uppercase"></span>
                            <span id="resultCode" class="scan-code"></span>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-baseline mb-2 pb-2 border-bottom">
                                <p id="resultFloor" class="mb-0 font-weight-semibold"></p>
                                <p id="resultPhone" class="mb-0 text-muted small"></p>
                            </div>
                            <div class="mb-2 d-flex justify-content-between align-items-center">
                                <span class="text-muted text-uppercase" style="letter-spacing:0.12em;font-size:0.7rem;">Attendees</span>
                                <button type="button" class="btn btn-sm btn-outline-success d-none" id="btnCheckinAll">
                                    <i class="fas fa-check-double mr-1"></i><span id="btnCheckinAllLabel">Check-in All</span>
                                </button>
                            </div>
                            <ul id="resultList" class="list-unstyled mb-0"></ul>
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
                var searchUrl = <?php echo json_encode(site_url('activities/scan/data_search')); ?>;
                var seedUrl = <?php echo json_encode(site_url('activities/scan/data_seed')); ?>;
                var setStatusUrl = <?php echo json_encode(site_url('activities/scan/data_set_status')); ?>;
                var csrfName = document.querySelector('meta[name="csrf-token-name"]').getAttribute('content');
                var csrfValue = document.querySelector('meta[name="csrf-token-value"]').getAttribute('content');
                var currentCode = '';

                /* ===== Cache localStorage: semua registration (cari/scan lokal dulu, backend fallback) ===== */
                var SEED_KEY = 'glory26_scan_seed_v1';
                var SEED_TTL = 12 * 60 * 60 * 1000; /* 12 jam */
                var localRegs = null;
                var localByCode = {};

                function indexSeed(regs) {
                    localRegs = regs || [];
                    localByCode = {};
                    localRegs.forEach(function(r) {
                        if (r.ref_code) localByCode[String(r.ref_code).toUpperCase()] = r;
                    });
                }

                function saveSeed() {
                    if (!localRegs) return;
                    try {
                        localStorage.setItem(SEED_KEY, JSON.stringify({ t: Date.now(), regs: localRegs }));
                    } catch (e) { /* quota penuh — abaikan */ }
                }

                function loadSeed(force) {
                    if (!force) {
                        try {
                            var raw = localStorage.getItem(SEED_KEY);
                            if (raw) {
                                var p = JSON.parse(raw);
                                if (p && p.regs && Date.now() - (p.t || 0) < SEED_TTL) {
                                    indexSeed(p.regs);
                                    return; /* cache masih berlaku — pakai langsung */
                                }
                            }
                        } catch (e) { /* corrupt — refetch */ }
                    } else {
                        try { localStorage.removeItem(SEED_KEY); } catch (e) { /* noop */ }
                    }

                    var body = new URLSearchParams();
                    body.set(csrfName, csrfValue);
                    return fetch(seedUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body.toString(),
                            credentials: 'same-origin'
                        })
                        .then(function(r) { return r.json(); })
                        .then(function(j) {
                            if (j && j.success) {
                                indexSeed(j.data || []);
                                saveSeed();
                                return localRegs.length;
                            }
                            return -1;
                        })
                        .catch(function() { /* offline — coba cache basi kalau ada */ 
                            try {
                                var raw = localStorage.getItem(SEED_KEY);
                                if (raw) {
                                    var p = JSON.parse(raw);
                                    if (p && p.regs) indexSeed(p.regs);
                                }
                            } catch (e2) { /* noop */ }
                            return -1;
                        });
                }

                /* Hard refresh cache — buang localStorage, fetch ulang dari server */
                $('#btnRefreshCache').on('click', function() {
                    var $btn = $(this);
                    if ($btn.data('busy')) return;
                    $btn.data('busy', true);
                    $('#refreshCacheIcon').addClass('fa-spin');
                    loadSeed(true).then(function(n) {
                        $btn.data('busy', false);
                        $('#refreshCacheIcon').removeClass('fa-spin');
                        if (n > 0) {
                            Swal.fire({ toast: true, position: 'top-end', icon: 'success',
                                title: 'Cache refreshed — ' + n + ' registrations', showConfirmButton: false, timer: 1600 });
                        } else {
                            Swal.fire('Cache refresh failed', 'Could not reach server — old cache kept if any.', 'error');
                        }
                    });
                });

                function cacheLocalReg(reg) {
                    if (!reg || !reg.ref_code || !localRegs) return;
                    var code = String(reg.ref_code).toUpperCase();
                    for (var i = 0; i < localRegs.length; i++) {
                        if (String(localRegs[i].ref_code || '').toUpperCase() === code) {
                            localRegs[i] = reg;
                            localByCode[code] = reg;
                            saveSeed();
                            return;
                        }
                    }
                    localRegs.push(reg);
                    localByCode[code] = reg;
                    saveSeed();
                }

                function updateLocalStatus(attendeeid, status) {
                    if (!localRegs) return;
                    var id = Number(attendeeid);
                    localRegs.forEach(function(r) {
                        (r.attendees || []).forEach(function(a) {
                            if (Number(a.attendeeid) === id) a.status = Number(status);
                        });
                    });
                    saveSeed();
                }

                var manualForm = document.getElementById('manualForm');
                var manualCode = document.getElementById('manualCode');
                var codeSuggest = document.getElementById('codeSuggest');
                var resultCard = document.getElementById('resultCard');
                var emptyState = document.getElementById('emptyState');
                var emptyMsg = document.getElementById('emptyMsg');
                var modeCode = document.getElementById('modeCode');
                var modeCamera = document.getElementById('modeCamera');
                var readerEl = document.getElementById('reader');
                var camHint = document.getElementById('camHint');
                var currentMode = 'code';

                var html5Qr = null;
                var camRunning = false;
                var lastCode = '';
                var lastAt = 0;
                var looking = false;

                function statusLabel(s) {
                    s = String(s);
                    if (s === '3') return { text: 'Checked-in', cls: 'text-primary' };
                    if (s === '1') return { text: 'Confirmed', cls: 'text-success' };
                    if (s === '2') return { text: 'Cancelled', cls: 'text-danger' };
                    return { text: 'Pending', cls: 'text-warning' };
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
                    /* Secondary code (A1, C66…) — satu sumber dari server */
                    if (a.seat_sec) {
                        return { label: a.seat_sec, cls: 'badge-info' };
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
                    /* Header polos (tanpa warna penuh) — status hanya teks berwarna + titik */
                    banner.className = 'card-header py-2 d-flex justify-content-between align-items-center';
                    document.getElementById('resultStatus').innerHTML =
                        '<span class="' + st.cls + '">&#9679;</span> ' +
                        '<span class="' + st.cls + '">' + escapeHtml(st.text) + '</span>';
                    document.getElementById('resultStatus').className = 'text-xs font-weight-bold text-uppercase';
                    document.getElementById('resultCode').textContent = d.ref_code || '—';
                    document.getElementById('resultCode').className = 'scan-code';

                    var floorBits = [];
                    if (d.floor_name) floorBits.push(d.floor_name);
                    else if (d.floor) floorBits.push('Floor ' + d.floor);
                    document.getElementById('resultFloor').textContent = floorBits.join('') || 'Floor -';
                    document.getElementById('resultPhone').textContent = d.phone ? 'HP: ' + d.phone : '';

                    var list = document.getElementById('resultList');
                    list.innerHTML = '';
                    var people = d.attendees || [];

                    /* Tombol batch: tampil kalau ada attendee yang masih bisa diproses */
                    var btnAll = document.getElementById('btnCheckinAll');
                    var actionable = people.filter(function(a) { return !!actionForStatus(a.status); });
                    var hasCheckin = actionable.some(function(a) { return String(a.status) === '1'; });
                    document.getElementById('btnCheckinAllLabel').textContent = hasCheckin ? 'Check-in All' : 'Confirm All';
                    btnAll.classList.toggle('d-none', actionable.length === 0);
                    btnAll.disabled = false;

                    if (!people.length) {
                        list.innerHTML = '<li class="text-muted">No attendees.</li>';
                        return;
                    }
                    people.forEach(function(a, i) {
                        var as = attendeeStatus(a.status);
                        var seat = seatText(a);
                        var act = actionForStatus(a.status);
                        var li = document.createElement('li');
                        li.className = 'scan-person d-flex justify-content-between align-items-center';

                        var left =
                            '<div class="pr-2" style="min-width:0">' +
                            '<div class="font-weight-semibold">' +
                            (i + 1) + '. ' + escapeHtml(a.name || '-') +
                            (a.age ? ' <span class="text-muted font-weight-normal">(' + escapeHtml(String(a.age)) + ' yrs)</span>' : '') +
                            '</div>' +
                            (seat.label !== 'No seat yet'
                                ? '<div class="text-muted scan-seat">' + escapeHtml(seat.label) + '</div>'
                                : '<div class="text-muted scan-seat"><i class="fas fa-chair mr-1"></i>' + escapeHtml(seat.label) + '</div>') +
                            '</div>';

                        /* Ada aksi (Confirm/Check-in) → tombol di kanan, status implisit.
                           Tanpa aksi → teks status berwarna saja (tanpa badge solid). */
                        var right = act
                            ? '<button type="button" class="btn ' + act.cls + ' scan-act text-nowrap shrink-0" ' +
                              'data-attendee="' + Number(a.attendeeid || 0) + '" ' +
                              'data-action="' + act.action + '">' + act.label + '</button>'
                            : '<span class="' + as.cls.replace('badge-', 'text-') + ' font-weight-semibold text-nowrap shrink-0">' + as.text + '</span>';

                        li.innerHTML = left + right;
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
                                updateLocalStatus(attendeeid, j.status); /* sinkron cache lokal */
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

                /* Check-in / Confirm All — proses berurutan semua attendee yang masih bisa diproses */
                document.getElementById('btnCheckinAll').addEventListener('click', function() {
                    var btnAll = this;
                    var listEl = document.getElementById('resultList');
                    var tasks = [];
                    listEl.querySelectorAll('.scan-act').forEach(function(b) {
                        tasks.push({
                            attendeeid: b.getAttribute('data-attendee'),
                            action: b.getAttribute('data-action'),
                            label: b.textContent
                        });
                    });
                    if (!tasks.length) return;

                    btnAll.disabled = true;
                    var label = document.getElementById('btnCheckinAllLabel').textContent;
                    document.getElementById('btnCheckinAllLabel').textContent = 'Processing…';

                    var i = 0;
                    function next() {
                        if (i >= tasks.length) {
                            document.getElementById('btnCheckinAllLabel').textContent = label;
                            if (currentCode) lookup(currentCode, false);
                            return;
                        }
                        var t = tasks[i++];
                        var body = new URLSearchParams();
                        body.set('attendeeid', String(t.attendeeid));
                        body.set('action', t.action);
                        body.set(csrfName, csrfValue);

                        fetch(setStatusUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: body.toString(),
                                credentials: 'same-origin'
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(j) {
                                if (j && j.success) updateLocalStatus(t.attendeeid, j.status);
                                next();
                            })
                            .catch(function() { next(); });
                    }
                    next();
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
                    hideSuggest();
                    if (!code) {
                        showEmpty('Invalid code.');
                        return;
                    }
                    currentCode = code;

                    /* 1) Cari lokal (localStorage) dulu */
                    var local = localByCode[code.toUpperCase()];
                    if (local) {
                        showResult(local);
                        return;
                    }

                    /* 2) Fallback backend */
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
                                cacheLocalReg(j.data); /* simpan ke cache biar scan berikutnya lokal */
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
                    hideSuggest();
                    lookup(manualCode.value, true);
                });

                /* ===== Suggest: cari by nama / no HP / code → 3 opsi teratas ===== */
                var suggestTimer = null;
                var suggestSeq = 0;

                function hideSuggest() {
                    codeSuggest.classList.add('d-none');
                    codeSuggest.innerHTML = '';
                }

                function renderSuggest(rows) {
                    if (!rows.length) {
                        hideSuggest();
                        return;
                    }
                    codeSuggest.innerHTML = rows.map(function(r) {
                        var who = r.attendee_names || r.ref_code || '-';
                        if (who.length > 60) who = who.substring(0, 60) + '…';
                        var floor = r.floor_name || ('Floor ' + r.floor);
                        return '<button type="button" class="list-group-item list-group-item-action" data-code="' +
                            escapeHtml(r.ref_code || '') + '">' +
                            '<div class="d-flex justify-content-between align-items-center">' +
                            '<span class="sg-code">' + escapeHtml(r.ref_code || '-') + '</span>' +
                            '<small class="text-muted">' + escapeHtml(floor) + '</small></div>' +
                            '<div class="text-truncate">' + escapeHtml(who) + '</div>' +
                            (r.phone ? '<small class="text-muted">' + escapeHtml(r.phone) + '</small>' : '') +
                            '</button>';
                    }).join('');
                    codeSuggest.classList.remove('d-none');
                }

                manualCode.addEventListener('input', function() {
                    var q = manualCode.value.trim();
                    clearTimeout(suggestTimer);
                    if (q.length < 2 || currentMode !== 'code') {
                        hideSuggest();
                        return;
                    }
                    var seq = ++suggestSeq;
                    suggestTimer = setTimeout(function() {
                        /* 1) Cari lokal dulu */
                        if (localRegs) {
                            var ql = q.toLowerCase();
                            var hits = [];
                            for (var i = 0; i < localRegs.length && hits.length < 3; i++) {
                                var r = localRegs[i];
                                var atts = r.attendees || []; /* selalu diisi — jangan di dalam if(ok) */
                                var ok = String(r.ref_code || '').toLowerCase().indexOf(ql) >= 0 ||
                                    (!!r.phone && String(r.phone).indexOf(q) >= 0);
                                if (!ok) {
                                    for (var k = 0; k < atts.length; k++) {
                                        if (String(atts[k].name || '').toLowerCase().indexOf(ql) >= 0) { ok = true; break; }
                                    }
                                }
                                if (ok) {
                                    hits.push({
                                        ref_code: r.ref_code,
                                        phone: r.phone,
                                        floor: r.floor,
                                        floor_name: r.floor_name,
                                        attendee_names: atts.map(function(a) { return a.name; }).filter(Boolean).join(', ')
                                    });
                                }
                            }
                            if (hits.length) {
                                renderSuggest(hits);
                                return;
                            }
                        }

                        /* 2) Fallback backend */
                        var body = new URLSearchParams();
                        body.set('q', q);
                        body.set(csrfName, csrfValue);
                        fetch(searchUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: body.toString(),
                                credentials: 'same-origin'
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(j) {
                                if (seq !== suggestSeq) return; /* respons basi */
                                renderSuggest((j && j.success && j.data) || []);
                            })
                            .catch(function() { if (seq === suggestSeq) hideSuggest(); });
                    }, 300);
                });

                codeSuggest.addEventListener('click', function(e) {
                    var item = e.target.closest('[data-code]');
                    if (!item) return;
                    var code = item.getAttribute('data-code');
                    manualCode.value = code;
                    hideSuggest();
                    lookup(code, true);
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

                function startCamera() {
                    if (!window.Html5Qrcode) {
                        camHint.textContent = 'Camera library failed to load. Use Code mode.';
                        return;
                    }
                    if (camRunning) return;
                    readerEl.classList.remove('d-none');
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
                            readerEl.classList.add('d-none');
                            camHint.textContent = 'Camera not accessible (' + (err && err.message ? err.message : err) + '). Use Code mode.';
                        });
                }

                function stopCamera() {
                    if (!camRunning || !html5Qr) return;
                    html5Qr.stop().then(function() {
                        camRunning = false;
                        readerEl.classList.add('d-none');
                        camHint.textContent = 'Camera stopped.';
                    }).catch(function() {});
                }

                function setMode(mode) {
                    if (mode !== 'code' && mode !== 'camera') return;
                    currentMode = mode;
                    $('#scanModeToggle .btn').each(function() {
                        $(this).toggleClass('active', String($(this).data('mode')) === mode);
                    });
                    if (mode === 'camera') {
                        modeCode.classList.add('d-none');
                        modeCamera.classList.remove('d-none');
                        startCamera();
                    } else {
                        modeCamera.classList.add('d-none');
                        modeCode.classList.remove('d-none');
                        stopCamera();
                        manualCode.focus();
                    }
                }

                $('#scanModeToggle .btn').on('click', function() {
                    setMode(String($(this).data('mode')));
                });

                /* Muat cache seed (localStorage) — non-blocking */
                loadSeed();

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
