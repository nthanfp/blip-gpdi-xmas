<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Head -->
    <?php $this->load->view('partial/activities/head.php') ?>

    <!-- Additional Style (Global) -->
    <style>
        .content-wrapper {
            position: relative;
            /* background: transparent !important; */
        }

        .content-wrapper::before {
            content: "";
            position: absolute;
            inset: 0;

            background: url('<?= base_url("assets/images/christmas/gpdi.webp") ?>') no-repeat center;
            background-size: 150px;

            opacity: 0.10;
            pointer-events: none;

            z-index: 0;
        }

        .dashboard-card {
            height: 100%;
        }

        .dashboard-card .card-body {
            padding: 0;
        }

        .dashboard-card .table th {
            border-top: 0;
            padding: 10px 12px;
            white-space: nowrap;
        }

        .dashboard-card .table td {
            padding: 8px 12px;
            vertical-align: middle;
            font-size: 13px;
            white-space: nowrap;
        }

        .dashboard-card .chart-wrap {
            padding: 16px;
            height: 310px;
        }

        .dashboard-card .chart-wrap canvas {
            width: 100% !important;
            height: 100% !important;
        }

        .info-box-wrap {
            display: block;
            cursor: pointer;
            text-decoration: none;
        }

        .info-box-wrap:hover .info-box {
            filter: brightness(1.08);
        }

        .greet-banner {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .greet-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #fff;
            flex-shrink: 0;
        }

        .greet-title {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            line-height: 1.3;
        }

        .greet-quote {
            margin: 2px 0 0;
            font-size: 12.5px;
            color: #6c757d;
            font-style: italic;
            line-height: 1.45;
        }

        .greet-quote b {
            font-style: normal;
            color: #495057;
        }

        /* Rekap: capslock semua isi tabel */
        .table-rekap {
            text-transform: uppercase;
        }
    </style>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">

        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">

            <!-- Sapaan + quote melayani -->
            <div class="card card-outline card-secondary mb-3">
                <div class="card-body py-2 px-3 greet-banner">
                    <span class="greet-icon bg-info" id="greetIcon"><i class="fas fa-sun"></i></span>
                    <div class="flex-grow-1">
                        <p class="greet-title" id="greetTitle">Selamat datang</p>
                        <p class="greet-quote" id="greetQuote"></p>
                    </div>
                </div>
            </div>

            <!-- Ringkasan -->
            <div class="row mt-3">
                <div class="col-md-6 col-xl-3">
                    <a class="info-box-wrap text-dark" href="<?= site_url('activities/registration') ?>">
                        <div class="info-box shadow-sm">
                            <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">People Registered</span>
                                <span class="info-box-number" id="dashPeople">-</span>
                                <span class="info-box-description" id="dashPeopleSub"></span>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="info-box-wrap text-dark" href="<?= site_url('activities/registration') ?>">
                        <div class="info-box shadow-sm">
                            <span class="info-box-icon bg-secondary" id="dashFloor1Icon"><i class="fas fa-layer-group"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Floor 1 — Remaining</span>
                                <span class="info-box-number" id="dashFloor1">-</span>
                                <span class="info-box-description" id="dashFloor1Sub"></span>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="info-box-wrap text-dark" href="<?= site_url('activities/registration') ?>">
                        <div class="info-box shadow-sm">
                            <span class="info-box-icon bg-secondary" id="dashFloor2Icon"><i class="fas fa-layer-group"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Floor 2 — Remaining</span>
                                <span class="info-box-number" id="dashFloor2">-</span>
                                <span class="info-box-description" id="dashFloor2Sub"></span>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-6 col-xl-3">
                    <a class="info-box-wrap text-dark" href="<?= site_url('activities/registration') ?>">
                        <div class="info-box shadow-sm">
                            <span class="info-box-icon bg-warning"><i class="fas fa-hourglass-half"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Pending Confirmation</span>
                                <span class="info-box-number" id="dashPending">-</span>
                                <span class="info-box-description">awaiting confirmation</span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Booking & Seating -->
            <div class="row mt-3">
                <div class="col-lg-4" id="cardBooking">
                    <div class="card card-outline card-secondary dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-envelope-open-text mr-1"></i>Booking &amp; Invitation</h3>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Active bookings</span>
                                <b id="bkBookings">-</b>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                <span class="text-muted">Seats held</span>
                                <b id="bkSeats">-</b>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">Invitations confirmed</span>
                                <b id="bkConfirmed">-</b>
                            </div>
                            <a class="btn btn-sm btn-outline-primary btn-block" href="<?= site_url('activities/booking') ?>">
                                Open Booking &amp; Invitation
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card card-outline card-secondary dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-chair mr-1"></i>Seating Occupancy</h3>
                        </div>
                        <div class="card-body p-3" id="seatingBox">
                            <div class="text-muted text-center py-3">Loading...</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grafik rentang umur -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card card-outline card-secondary dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i>Registrations by Age Range</h3>
                        </div>
                        <div class="card-body chart-wrap">
                            <canvas id="chartAge"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart & pendaftar terbaru -->
            <div class="row mt-3">
                <div class="col-lg-7">
                    <div class="card card-outline card-secondary dashboard-card" data-card-widget="collapse">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i>Registrations — Last 30 Days</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse/expand">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body chart-wrap">
                            <canvas id="chartDaily"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card card-outline card-secondary dashboard-card" data-card-widget="collapse">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-clock mr-1"></i>Latest Registrations</h3>
                            <div class="card-tools">
                                <a href="<?= site_url('activities/registration') ?>" class="mr-2">View all</a>
                                <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse/expand">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Code</th>
                                            <th>Name</th>
                                            <th class="text-center">Floor</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="latestBody">
                                        <tr><td colspan="4" class="text-center text-muted py-4">Loading...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer d-none" id="dupesFooter">
                            <a href="<?= site_url('activities/registration') ?>" id="dupesLink"></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Rekap (collapsible) -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card card-outline card-secondary dashboard-card" data-card-widget="collapse">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-clipboard-list mr-1"></i>Rekap Data Pendaftaran Natal 2026</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-xs btn-outline-secondary mr-1" id="btnPrintRekap">
                                    <i class="fas fa-print"></i>
                                </button>
                                <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse/expand">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0 table-rekap">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th class="text-center text-nowrap">Lantai 1</th>
                                            <th class="text-center text-nowrap">Lantai 2</th>
                                        </tr>
                                    </thead>
                                    <tbody id="rekapBody">
                                        <tr><td colspan="3" class="text-center text-muted py-4">Loading...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Downloads (paling bawah) -->
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card card-outline card-secondary dashboard-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-download mr-1"></i>Downloads</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;"></th>
                                            <th>File</th>
                                            <th class="text-muted d-none d-md-table-cell">Description</th>
                                            <th class="text-right" style="width:90px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-address-card text-primary"></i></td>
                                            <td><b>Kontak VCF</b> <small class="text-muted">(.vcf)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">Import ke Android / Google Contacts</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-primary" href="<?= site_url('activities/dashboard/data_export_contacts?format=vcf') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-file-csv text-primary"></i></td>
                                            <td><b>Kontak CSV</b> <small class="text-muted">(.csv)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">Import via Google Contacts</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-primary" href="<?= site_url('activities/dashboard/data_export_contacts?format=csv') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fab fa-whatsapp text-success"></i></td>
                                            <td><b>WA Confirm</b> <small class="text-muted">(.csv)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">name, phone, message — konfirmasi hari-H</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-success" href="<?= site_url('activities/dashboard/data_export_contacts?format=wa') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-chair text-success"></i></td>
                                            <td><b>WA Seat</b> <small class="text-muted">(.csv)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">name, phone, message, image — otomatis terpecah max 50 baris per file</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-success" href="#" id="dlWaSeat" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-file-alt text-secondary"></i></td>
                                            <td><b>CSV Template</b> <small class="text-muted">(.csv)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">Format contoh untuk tool WA</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-secondary" href="<?= site_url('activities/dashboard/data_export_contacts?format=template') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-th text-primary"></i></td>
                                            <td><b>Seat Grid (Canva)</b> <small class="text-muted">(.csv)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">15 slot per baris — Bulk Create Canva (1 baris = 1 halaman)</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-primary" href="<?= site_url('activities/dashboard/data_export_seats') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-center"><i class="fas fa-database text-danger"></i></td>
                                            <td><b>Backup SQL</b> <small class="text-muted">(.sql)</small></td>
                                            <td class="text-muted d-none d-md-table-cell">Full dump (schema + data) — import via phpMyAdmin</td>
                                            <td class="text-right">
                                                <a class="btn btn-xs btn-outline-danger" href="<?= site_url('activities/dashboard/data_export_sql') ?>" title="Download"><i class="fas fa-download"></i> Download</a>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Footer -->
        <?php $this->load->view('partial/activities/footer.php') ?>
    </div>

    <!-- Foot (js/library) -->
    <?php $this->load->view('partial/activities/foot.php') ?>

    <script type="text/javascript">
        $(function () {
            const endpoints = {
                summary: '<?= site_url("activities/dashboard/data_dashboard") ?>'
            };

            const escapeHtml = (v) => $('<div>').text(v == null ? '' : String(v)).html()

            /* Sapaan berdasar jam lokal + quote melayani */
            const greetByHour = (h) => {
                if (h >= 4 && h < 11) return { text: 'Selamat pagi', icon: 'fa-sun', color: 'bg-warning' }
                if (h >= 11 && h < 15) return { text: 'Selamat siang', icon: 'fa-cloud-sun', color: 'bg-info' }
                if (h >= 15 && h < 18) return { text: 'Selamat sore', icon: 'fa-cloud-sun', color: 'bg-primary' }
                return { text: 'Selamat malam', icon: 'fa-moon', color: 'bg-secondary' }
            }

            const SERVE_QUOTES = [
                { text: 'Melayani bukan soal pangkat atau keahlian, melainkan hati yang mau melihat sesama.', by: '— Panitia Natal' },
                { text: 'Barangsiapa mau menjadi besar di antara kamu, hendaklah ia menjadi pelayan.', by: '— Markus 10:43' },
                { text: 'Setiap pelayanan yang tulus, sekecil apa pun, menyala di mata Tuhan.', by: '— Panitia Natal' },
                { text: 'Kita melayani bukan karena orang pantas, tetapi karena kita pernah dilayani lebih dulu.', by: '— Panitia Natal' },
                { text: 'Hendaklah kasih karunia dan damai sejahtera menyertai kamu yang melayani dengan sukacita.', by: '— Panitia Natal' },
                { text: 'Pelayanan terbaik sering kali tak terlihat — ia hidup di senyum dan kesabaran kecil.', by: '— Panitia Natal' },
                { text: 'Apa pun yang kamu lakukan untuk saudara-saudaramu yang paling hina, itu kamu lakukan untuk Aku.', by: '— Matius 25:40' },
                { text: 'Melayani dengan ikhlas adalah cara paling sederhana untuk mencintai sesama.', by: '— Panitia Natal' },
                { text: 'Jadilah cahaya di tempat pelayanan; bahkan lilin kecil cukup menghangatkan ruangan.', by: '— Panitia Natal' },
                { text: 'Hati yang melayani tidak pernah kehabisan kekuatan, sebab sumbernya bukan diri sendiri.', by: '— Panitia Natal' },
                { text: 'Jika Tuhan melayani kita lebih dulu, alasan menolak melayani makin sedikit.', by: '— Panitia Natal' },
                { text: 'Pelayanan bukan menunggu waktunya tepat, melainkan melangkah saat masih ragu.', by: '— Panitia Natal' },
                { text: 'Bersiaplah melayani hari ini, sebab sukacita orang lain mungkin lahir dari kesediaanmu.', by: '— Panitia Natal' },
                { text: 'Siapa menabur kasih akan menuai damai; siapa menabur keluh kesah akan menuai lelah.', by: '— Panitia Natal' },
                { text: 'Pelayanan yang dijalani bersama, bebannya terasa ringan dan syukurnya melimpah.', by: '— Panitia Natal' },
                { text: 'Kemuliaan Natal bukan di hiasan, melainkan di hati yang rela melayani.', by: '— Panitia Natal' },
                { text: 'Pekerjaan kecil yang dikerjakan besar-besaran akan menjadi berkat yang besar.', by: '— Panitia Natal' },
                { text: 'Melayani dengan senyum hari ini menanam sebutir benih harapan untuk besok.', by: '— Panitia Natal' },
                { text: 'Kita tidak bisa melakukan semua hal, tapi kita bisa melakukan sesuatu dengan tangan yang terbuka.', by: '— Panitia Natal' },
                { text: 'Di setiap kursi yang terisi, ada cerita iman yang menunggu untuk didengar.', by: '— Panitia Natal' }
            ]

            const renderGreeting = () => {
                const now = new Date()
                const g = greetByHour(now.getHours())
                const quote = SERVE_QUOTES[Math.floor(Math.random() * SERVE_QUOTES.length)]
                const icon = $('#greetIcon')
                icon.removeClass('bg-warning bg-info bg-primary bg-secondary').addClass(g.color)
                icon.html(`<i class="fas ${g.icon}"></i>`)
                $('#greetTitle').text(`${g.text}, Admin!`)
                $('#greetQuote').html(`${escapeHtml(quote.text)} <b>${escapeHtml(quote.by)}</b>`)
            }
            renderGreeting()

            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

            const fmtDate = (s) => {
                if (!s) return ''
                const mo = parseInt(String(s).substr(5, 2), 10)
                const d = parseInt(String(s).substr(8, 2), 10)
                if (isNaN(mo) || isNaN(d)) return ''
                return `${d} ${MONTHS[mo - 1] || ''}`
            }

            const shortName = (n) => {
                const w = String(n).trim().split(/\s+/).filter(Boolean)
                if (w.length <= 2) return w.join(' ')
                return `${w[0]} ${w[1]} ${w[2].charAt(0).toUpperCase()}`
            }

            const displayName = (name, people) => {
                const base = name ? escapeHtml(shortName(name)) : '-'
                const p = Number(people || 0)
                if (p > 1) {
                    const extra = p - 1
                    return `${base} &amp; ${extra} person${extra > 1 ? 's' : ''}`
                }
                return base
            };

            const statusBadge = (s) => {
                s = Number(s)
                if (s === 1) return '<span class="badge badge-success">CONFIRMED</span>'
                if (s === 2) return '<span class="badge badge-danger">CANCELLED</span>'
                return '<span class="badge badge-warning">PENDING</span>'
            }

            const last30Labels = () => {
                const labels = []
                    const keys = []
                    const now = new Date()
                    for (let i = 29; i >= 0; i--) {
                        const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i)
                        const y = d.getFullYear()
                        const m = String(d.getMonth() + 1).padStart(2, '0')
                        const day = String(d.getDate()).padStart(2, '0')
                        keys.push(`${y}-${m}-${day}`)
                        labels.push(`${parseInt(day, 10)} ${MONTHS[d.getMonth()]}`)
                    }
                    return { labels, keys }
            }

            let dailyChart = null
            let ageChart = null

            const renderAgeChart = (ranges) => {
                const list = ranges || []
                const ctx = document.getElementById('chartAge').getContext('2d')
                if (ageChart) ageChart.destroy()
                ageChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: list.map(r => r.label),
                        datasets: [{
                            label: 'Attendees',
                            data: list.map(r => Number(r.count || 0)),
                            backgroundColor: 'rgba(13, 110, 253, 0.7)',
                            hoverBackgroundColor: 'rgba(13, 110, 253, 0.95)',
                            borderWidth: 0
                        }]
                    },
                    options: {
                        legend: { display: false },
                        title: { display: false },
                        maintainAspectRatio: false,
                        scales: {
                            xAxes: [{
                                gridLines: { display: false },
                                ticks: { maxRotation: 0, autoSkip: false, fontColor: '#6c757d' },
                                barPercentage: 0.7,
                                categoryPercentage: 0.8
                            }],
                            yAxes: [{
                                ticks: { beginAtZero: true, precision: 0, fontColor: '#6c757d', suggestedMin: 0 },
                                gridLines: { color: 'rgba(0, 0, 0, 0.06)' }
                            }]
                        },
                        tooltips: {
                            callbacks: {
                                label: (item) => ` ${item.yLabel} attendee(s)`
                            }
                        }
                    }
                })
            }

            const renderChart = (daily) => {
                const { labels, keys } = last30Labels()
                const data = keys.map(k => Number(daily[k] || 0))
                const ctx = document.getElementById('chartDaily').getContext('2d')
                if (dailyChart) dailyChart.destroy()
                dailyChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Registrations',
                            data: data,
                            backgroundColor: 'rgba(220, 53, 69, 0.75)',
                            hoverBackgroundColor: 'rgba(220, 53, 69, 0.95)',
                            borderWidth: 0
                        }]
                    },
                    options: {
                        legend: { display: false },
                        title: { display: false },
                        maintainAspectRatio: false,
                        scales: {
                            xAxes: [{
                                gridLines: { display: false },
                                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10, fontColor: '#6c757d' },
                                barPercentage: 0.7,
                                categoryPercentage: 0.8
                            }],
                            yAxes: [{
                                ticks: { beginAtZero: true, precision: 0, fontColor: '#6c757d', suggestedMin: 0 },
                                gridLines: { color: 'rgba(0, 0, 0, 0.06)' }
                            }]
                        },
                        tooltips: {
                            callbacks: {
                                label: (item) => ` ${item.yLabel} registration(s)`
                            }
                        }
                    }
                })
            }

            const renderSeating = (seating, floors) => {
                const map = {}
                ;(seating || []).forEach(s => { map[Number(s.floor_id)] = s })
                const html = (floors || []).map(f => {
                    const s = map[Number(f.floor)] || { seats: 0, assigned: 0, reserved: 0 }
                    const total = Number(s.seats) || 0
                    const assigned = Number(s.assigned) || 0
                    const reserved = Number(s.reserved) || 0
                    const pct = (n) => total > 0 ? Math.min(100, (n / total) * 100).toFixed(1) : 0
                    return `
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span><b>${escapeHtml(f.name || ('Floor ' + f.floor))}</b></span>
                                <small class="text-muted">${assigned + reserved} / ${total} seats occupied</small>
                            </div>
                            <div class="progress" style="height: 14px;">
                                <div class="progress-bar bg-info" style="width: ${pct(assigned)}%" title="Assigned to registrants"></div>
                                <div class="progress-bar bg-warning" style="width: ${pct(reserved)}%" title="Reserved for booking"></div>
                            </div>
                            <small class="text-muted">${assigned} assigned · ${reserved} reserved (booking)</small>
                        </div>`
                }).join('')
                $('#seatingBox').html(html || '<div class="text-muted text-center py-3">No floor data</div>')
            }

            const renderLatest = (latest) => {
                if (!latest || !latest.length) {
                    $('#latestBody').html('<tr><td colspan="4" class="text-center text-muted py-4">No registrations yet</td></tr>')
                    return
                }
                const html = latest.map(r => {
                    const date = fmtDate(r.created_date)
                    return `
                        <tr>
                            <td><code>${escapeHtml(r.ref_code)}</code><br><small class="text-muted">${escapeHtml(date)}</small></td>
                            <td>${displayName(r.name, r.people)}</td>
                            <td class="text-center">${Number(r.floor)}</td>
                            <td class="text-center">${statusBadge(r.status)}</td>
                        </tr>`
                }).join('')
                $('#latestBody').html(html)
            }

            const renderRekap = (d) => {
                const floors = d.floors || []
                let f1 = null
                let f2 = null
                floors.forEach(f => {
                    if (Number(f.floor) === 1) f1 = f
                    if (Number(f.floor) === 2) f2 = f
                })
                const cap = (f) => f ? Number(f.capacity || 0) : 0
                const reg = (f) => f ? Number(f.registered || 0) : 0
                const bkd = (f) => f ? Number(f.booked || 0) : 0
                const rem = (f) => f ? Number(f.remaining || 0) : 0

                const list = d.booking_list || []

                let html = '<tr class="font-weight-bold"><td>Registration</td><td></td><td></td></tr>'
                html += '<tr><td class="text-nowrap" style="padding-left:40px;">Jumlah Pendaftar</td>' +
                    `<td class="text-center">${reg(f1)}</td><td class="text-center">${reg(f2)}</td></tr>`
                html += '<tr><td class="text-nowrap" style="padding-left:40px;">Sudah Konfirmasi</td>' +
                    `<td class="text-center">${Number(f1 && f1.confirmed || 0)}</td><td class="text-center">${Number(f2 && f2.confirmed || 0)}</td></tr>`
                html += '<tr><td class="text-nowrap" style="padding-left:40px;">Belum Konfirmasi</td>' +
                    `<td class="text-center">${Number(f1 && f1.pending || 0)}</td><td class="text-center">${Number(f2 && f2.pending || 0)}</td></tr>`

                html += '<tr class="font-weight-bold"><td>Booking &amp; Invitation</td><td></td><td></td></tr>'
                if (list.length === 0) {
                    html += '<tr><td class="text-muted" style="padding-left:40px;">Tidak ada booking aktif</td>' +
                        '<td class="text-center text-muted">-</td><td class="text-center text-muted">-</td></tr>'
                } else {
                    list.forEach(b => {
                        const isF2 = Number(b.floor) === 2
                        const val = Number(b.seats || 0)
                        html += '<tr>' +
                            `<td class="text-nowrap" style="padding-left:40px;">${escapeHtml(b.name || '-')}</td>` +
                            `<td class="text-center">${isF2 ? '' : val}</td>` +
                            `<td class="text-center">${isF2 ? val : ''}</td></tr>`
                    })
                }

                html += '<tr><td colspan="3" style="border-top: 3px solid #343a40; padding: 0; height: 0;"></td></tr>'
                html += '<tr class="font-weight-bold"><td>Total Kursi</td>' +
                    `<td class="text-center">${cap(f1)}</td><td class="text-center">${cap(f2)}</td></tr>`
                html += '<tr class="font-weight-bold"><td>Total Terisi</td>' +
                    `<td class="text-center">${reg(f1) + bkd(f1)}</td><td class="text-center">${reg(f2) + bkd(f2)}</td></tr>`
                html += '<tr class="font-weight-bold"><td>Sisa Kursi</td>' +
                    `<td class="text-center">${rem(f1)}</td><td class="text-center">${rem(f2)}</td></tr>`

                $('#rekapBody').html(html)
            }

            const loadSummary = () => {
                $.ajax({
                    url: endpoints.summary,
                    type: 'GET',
                    dataType: 'json',
                    beforeSend: function () {
                        $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' })
                    },
                    complete: function () {
                        $.LoadingOverlay('hide')
                    },
                    success: function (res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to load dashboard', 'error')
                            return
                        }
                        const d = res.data || {}
                        const floors = d.floors || []
                        const t = d.totals || {}

                        $('#dashPeople').text(Number(t.people || 0))
                        $('#dashPeopleSub').text(`${Number(t.registration || 0)} registrations`)
                        $('#dashPending').text(Number(t.pending || 0))

                        floors.forEach(f => {
                            const n = Number(f.floor)
                            if (n !== 1 && n !== 2) return
                            const remaining = Number(f.remaining || 0)
                            const used = Number(f.registered || 0) + Number(f.booked || 0)
                            $(`#dashFloor${n}`).text(remaining)
                            $(`#dashFloor${n}Sub`).text(`${used}/${Number(f.capacity || 0)} used`)
                            const icon = $(`#dashFloor${n}Icon`)
                            icon.removeClass('bg-secondary bg-success bg-danger')
                            icon.addClass(remaining > 0 ? 'bg-success' : 'bg-danger')
                        })

                        if (d.booking) {
                            $('#bkBookings').text(Number(d.booking.bookings || 0))
                            $('#bkSeats').text(Number(d.booking.seats || 0))
                            $('#bkConfirmed').text(Number(d.booking.confirmed || 0))
                        } else {
                            $('#cardBooking').hide()
                        }

                        renderSeating(d.seating, floors)
                        renderChart(d.daily || {})
                        renderAgeChart(d.age_ranges || [])
                        renderLatest(d.latest)
                        renderRekap(d)

                        /* Auto-minimize setelah chart/render siap (canvas harus sudah punya ukuran) */
                        $('.card[data-card-widget="collapse"]').each(function () {
                            if (!$(this).hasClass('collapsed')) {
                                $(this).CardWidget('collapse')
                            }
                        })

                        const dupes = Number(d.dupes || 0)
                        if (dupes > 0) {
                            $('#dupesLink').html(
                                `<i class="fas fa-clone mr-1"></i>${dupes} duplicate group(s) found (same phone) &rarr;`
                            )
                            $('#dupesFooter').removeClass('d-none')
                        } else {
                            $('#dupesFooter').addClass('d-none')
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Failed to reach server', 'error')
                    }
                })
            }

            $('#btnPrintRekap').on('click', function (e) {
                e.stopPropagation()
                window.open('<?= site_url("activities/dashboard/data_print") ?>', '_blank', 'noopener,noreferrer')
            })

            /* WA Seat: 1 klik → download beberapa file CSV (max 50 baris per file) */
            $('#dlWaSeat').on('click', function (e) {
                e.preventDefault()
                const base = '<?= site_url("activities/dashboard/data_export_contacts") ?>'
                $.getJSON(base + '?format=seats_meta', function (res) {
                    if (!res || !res.success) {
                        Swal.fire('Error', (res && res.message) || 'Failed to load data', 'error')
                        return
                    }
                    const chunks = Number(res.chunks || 0)
                    if (chunks <= 0) {
                        Swal.fire('Info', 'No data to export', 'info')
                        return
                    }
                    for (let i = 1; i <= chunks; i++) {
                        setTimeout(() => {
                            const a = document.createElement('a')
                            a.href = base + '?format=seats&chunk=' + i
                            document.body.appendChild(a)
                            a.click()
                            a.remove()
                        }, (i - 1) * 500)
                    }
                }).fail(function () {
                    Swal.fire('Error', 'Failed to reach server', 'error')
                })
            })

            loadSummary()
        })
    </script>

</body>

</html>