<!DOCTYPE html>
<html lang="en">

<head>
    <?php $this->load->view('partial/activities/head.php') ?>
    <style>
        .wa-msg {
            white-space: pre-wrap;
            font-size: 14px;
            line-height: 1.55;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: .4rem;
            padding: .85rem 1rem;
            max-height: 320px;
            overflow-y: auto;
        }
        .wa-meta .label-col {
            color: #6c757d;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .wa-meta .value-col {
            font-size: 15px;
            font-weight: 600;
        }
        .wa-progress {
            font-size: 13px;
        }
        #waEmpty {
            display: none;
        }
    </style>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">
        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">

            <!-- Type + progress -->
            <div class="card card-outline card-secondary mb-3">
                <div class="card-body py-2 px-3 d-flex align-items-center flex-wrap">
                    <div class="mr-3 mb-1">
                        <label class="mb-0 mr-2"><i class="fas fa-envelope-open-text mr-1"></i> Message Type</label>
                        <select class="form-control form-control-sm d-inline-block" id="waType" style="width:auto;"></select>
                    </div>
                    <div class="mr-3 mb-1">
                        <label class="mb-0 mr-2"><i class="fas fa-search mr-1"></i> Cari nama</label>
                        <input type="text" class="form-control form-control-sm d-inline-block" id="waSearch"
                            placeholder="nama penerima..." autocomplete="off" style="width:200px;">
                    </div>
                    <div class="wa-progress ml-auto mb-1" id="waStats">
                        <span class="badge badge-success">0 done</span>
                        <span class="badge badge-warning">0 pending</span>
                        <span class="badge badge-secondary">0 total</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-success ml-2 mb-1" data-toggle="modal" data-target="#modalImportCsv">
                        <i class="fas fa-file-import mr-1"></i> Import CSV Done
                    </button>
                </div>
            </div>

            <!-- Current task -->
            <div class="card card-outline card-secondary" id="waCard">
                <div class="card-header">
                    <h3 class="card-title"><i class="fab fa-whatsapp mr-1 text-success"></i> Send WhatsApp</h3>
                    <div class="card-tools">
                        <span class="badge badge-info" id="waIndex">-</span>
                    </div>
                </div>
                <div class="card-body">
                    <div id="waEmpty" class="text-center text-muted py-4">
                        <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                        <div class="font-weight-bold">All done!</div>
                        <small>Tidak ada pesan tersisa untuk jenis pesan ini.</small>
                    </div>

                    <div id="waContent">
                        <div class="row wa-meta mb-3 pb-3 border-bottom">
                            <div class="col-md-6 mb-2">
                                <div class="label-col">Name</div>
                                <div class="value-col" id="waName">-</div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="label-col">Number</div>
                                <div class="value-col" id="waPhone">-</div>
                            </div>
                        </div>

                        <div class="label-col mb-1">Message</div>
                        <div class="wa-msg" id="waMessage">-</div>

                        <div class="mt-3 d-flex flex-wrap">
                            <button type="button" class="btn btn-success mr-2 mb-1" id="btnWaSend">
                                <i class="fab fa-whatsapp mr-1"></i> Send
                            </button>
                            <button type="button" class="btn btn-outline-secondary mr-2 mb-1" id="btnWaDone">
                                <i class="fas fa-check mr-1"></i> Mark Done
                            </button>
                            <button type="button" class="btn btn-outline-primary mb-1" id="btnWaNext">
                                <i class="fas fa-arrow-right mr-1"></i> Next
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <b>Send</b> membuka WhatsApp (kirim manual). &middot;
                            <b>Mark Done</b> tandai selesai tanpa pindah. &middot;
                            <b>Next</b> tandai selesai lalu lanjut ke data berikutnya.
                        </small>
                    </div>
                </div>
            </div>

        </div>

        <!-- Modal: import CSV → mark done per phone -->
        <div class="modal fade" id="modalImportCsv" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-file-import mr-1"></i> Import CSV → Mark Done</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-sm mb-2">
                            Upload CSV hasil balasan (format <code>name,phone,message</code> / punya kolom nomor HP).
                            Semua kode undangan pada no HP di CSV akan ditandai <b>done</b> untuk jenis pesan ini —
                            jika 1 no HP punya &gt;1 kode, <b>semuanya di-mark</b>.
                        </p>
                        <div class="form-group mb-2">
                            <input type="file" class="form-control form-control-sm" id="csvFile" accept=".csv,text/csv">
                        </div>
                        <div class="alert alert-info py-2 px-3 mb-0 text-sm d-none" id="csvPreview"></div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success btn-sm" id="btnImportCsv" disabled>
                            <i class="fas fa-check mr-1"></i> Mark Done from CSV
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->load->view('partial/activities/footer.php') ?>
    </div>

    <?php $this->load->view('partial/activities/foot.php') ?>

    <script>
        $(function () {
            const endpoints = {
                types: '<?= site_url("activities/wa/data_types") ?>',
                tasks: '<?= site_url("activities/wa/data_tasks") ?>',
                markDone: '<?= site_url("activities/wa/data_mark_done") ?>',
                markDoneCsv: '<?= site_url("activities/wa/data_mark_done_csv") ?>'
            };

            let msgtypeid = 0;
            let allTasks = [];   /* penuh dari server */
            let tasks = [];      /* terfilter search */
            let currentIndex = 0;
            let searchQ = '';

            const escapeHtml = (v) => $('<div>').text(v == null ? '' : String(v)).html()

            /* tampil \n literal sebagai baris baru saat pre-wrap */
            /* pesan dari server sudah newline asli — tampilkan apa adanya */
            const displayMsg = (s) => escapeHtml(String(s || '').replace(/\\n/g, '\n'))

            const applySearch = () => {
                const q = searchQ.toLowerCase()
                if (!q) {
                    /* Tanpa search: hanya pending (antrian kerja) */
                    tasks = allTasks.filter(t => !t.is_done)
                } else {
                    /* Dengan search: termasuk yang sudah done (bisa diulang) */
                    tasks = allTasks.filter(function (t) {
                        const hay = ((t.greet || '') + ' ' + (t.phone || '') + ' ' +
                            (t.regs || []).map(r => (r.names || '') + ' ' + (r.ref_code || '')).join(' ')).toLowerCase()
                        return hay.indexOf(q) !== -1
                    })
                }
                currentIndex = 0
                renderCurrent()
            }

            const renderStats = (st) => {
                $('#waStats').html(
                    `<span class="badge badge-success mr-1">${st.done} done</span>` +
                    `<span class="badge badge-warning mr-1">${st.pending} pending</span>` +
                    `<span class="badge badge-secondary">${st.total} total</span>`
                )
            }

            const renderCurrent = () => {
                if (!tasks.length) {
                    $('#waContent').hide()
                    $('#waEmpty').show()
                    $('#waIndex').text('0 / 0')
                    return
                }
                $('#waEmpty').hide()
                $('#waContent').show()
                if (currentIndex >= tasks.length) currentIndex = 0
                const t = tasks[currentIndex]
                $('#waIndex').text((currentIndex + 1) + ' / ' + tasks.length)
                $('#waName').html(escapeHtml(t.greet || '-') +
                    (t.is_done ? ' <span class="badge badge-success">DONE</span>' : ''))
                $('#waPhone').text(t.phone)
                $('#waMessage').html(displayMsg(t.message))
                $('#btnWaSend').prop('disabled', !t.wa_url) /* booking tanpa no HP: kirim manual */
                $('#btnWaSend').attr('href', '#') // handled in click (window.open)
            }

            const loadTasks = () => {
                $.getJSON(endpoints.tasks, { msgtypeid: msgtypeid }, function (res) {
                    if (!res.success) {
                        Swal.fire('Error', res.message || 'Failed to load', 'error')
                        return
                    }
                    tasks = res.tasks || []
                    allTasks = tasks
                    currentIndex = 0
                    renderStats(res.stats || { done: 0, pending: 0, total: 0 })
                    applySearch()
                }).fail(function () {
                    Swal.fire('Error', 'Server error', 'error')
                })
            }

            const loadTypes = () => {
                $.getJSON(endpoints.types, {}, function (res) {
                    if (!res.success || !res.data || !res.data.length) {
                        $('#waType').html('<option value="0">No message type</option>')
                        return
                    }
                    const $sel = $('#waType').empty()
                    res.data.forEach(function (t) {
                        $sel.append(`<option value="${t.msgtypeid}">${escapeHtml(t.name)}</option>`)
                    })
                    msgtypeid = Number(res.data[0].msgtypeid)
                    loadTasks()
                })
            }

            $('#waType').on('change', function () {
                msgtypeid = Number($(this).val()) || 0
                loadTasks()
            })

            let searchTimer = null
            $('#waSearch').on('input', function () {
                clearTimeout(searchTimer)
                const v = $(this).val()
                searchTimer = setTimeout(function () {
                    searchQ = String(v || '').trim()
                    applySearch()
                }, 250)
            })

            const currentCodes = () => {
                if (!tasks.length) return []
                return (tasks[currentIndex].regs || []).map(r => r.ref_code)
            }

            const markDone = (cb) => {
                const codes = currentCodes()
                if (!codes.length) {
                    if (cb) cb()
                    return
                }
                $.post(endpoints.markDone, {
                    msgtypeid: msgtypeid,
                    ref_codes: codes
                }, function (res) {
                    if (!res.success) {
                        Swal.fire('Error', res.message || 'Mark failed', 'error')
                        return
                    }
                    if (cb) cb()
                }, 'json').fail(function () {
                    Swal.fire('Error', 'Server error', 'error')
                })
            }

            $('#btnWaSend').on('click', function (e) {
                e.preventDefault()
                if (!tasks.length) return
                const t = tasks[currentIndex]
                if (!t.wa_url) return
                window.open(t.wa_url, '_blank', 'noopener,noreferrer')
            })

            $('#btnWaDone').on('click', function () {
                if (!tasks.length) return
                markDone(function () {
                    toast('success', 'Marked done')
                    loadTasks()
                })
            })

            $('#btnWaNext').on('click', function () {
                if (!tasks.length) return
                markDone(function () {
                    loadTasks()
                })
            })

            function toast(icon, title) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: title,
                    showConfirmButton: false,
                    timer: 2500
                })
            }

            /* ===== Import CSV → mark done per phone ===== */
            let csvPhones = []

            const extractPhones = (text) => {
                const phones = new Set()
                const lines = String(text || '').split(/\r?\n/)
                lines.forEach(function (line, idx) {
                    if (!line.trim()) return
                    /* parse CSV sederhana: handle quoted field */
                    const cells = []
                    let cur = '', inQ = false
                    for (let i = 0; i < line.length; i++) {
                        const c = line[i]
                        if (c === '"') {
                            if (inQ && line[i + 1] === '"') { cur += '"'; i++ }
                            else inQ = !inQ
                        } else if (c === ',' && !inQ) { cells.push(cur); cur = '' }
                        else cur += c
                    }
                    cells.push(cur)

                    /* cari sel yang mirip nomor HP */
                    cells.forEach(function (cell) {
                        const digits = String(cell).replace(/\D/g, '')
                        if (digits.length >= 9 && digits.length <= 15) {
                            /* skip baris header */
                            if (idx === 0 && /[a-z]/i.test(cell)) return
                            phones.add(digits)
                        }
                    })
                })
                return Array.from(phones)
            }

            $('#csvFile').on('change', function () {
                const f = this.files && this.files[0]
                csvPhones = []
                $('#btnImportCsv').prop('disabled', true)
                $('#csvPreview').addClass('d-none')
                if (!f) return
                const rd = new FileReader()
                rd.onload = function (e) {
                    csvPhones = extractPhones(e.target.result)
                    if (csvPhones.length) {
                        $('#csvPreview').removeClass('d-none').html(
                            '<i class="fas fa-phone mr-1"></i> Ditemukan <b>' + csvPhones.length +
                            '</b> nomor HP. Semua kode undangan nomor ini akan di-mark done.'
                        )
                        $('#btnImportCsv').prop('disabled', false)
                    } else {
                        $('#csvPreview').removeClass('d-none').html(
                            '<i class="fas fa-exclamation-triangle mr-1"></i> Tidak ada nomor HP terdeteksi di file.'
                        )
                    }
                }
                rd.readAsText(f)
            })

            $('#btnImportCsv').on('click', function () {
                if (!csvPhones.length) return
                $.post(endpoints.markDoneCsv, {
                    msgtypeid: msgtypeid,
                    phones: csvPhones
                }, function (res) {
                    if (!res.success) {
                        Swal.fire('Error', res.message || 'Import failed', 'error')
                        return
                    }
                    $('#modalImportCsv').modal('hide')
                    $('#csvFile').val('')
                    toast('success', res.message || 'Marked done')
                    loadTasks()
                }, 'json').fail(function () {
                    Swal.fire('Error', 'Server error', 'error')
                })
            })

            loadTypes()
        })
    </script>
</body>

</html>
