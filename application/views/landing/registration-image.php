<!DOCTYPE html>
<html lang="id">

<head>
    <?php $this->load->view('partial/landing/head.php') ?>
    <!-- QR generator (client-side) — tools/capture_ticket.py menunggu canvas ini -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        /* Halaman khusus capture: lebar tetap, tanpa animasi/interaksi */
        html,
        body {
            overflow: hidden !important;
            height: auto !important;
        }

        #capture-card {
            width: 760px;
            margin: 0 auto;
        }
    </style>
</head>

<body class="bg-red-950 text-stone-200 antialiased">

    <!-- Background sama dgn registration-success (hero + overlay + glow + dots) -->
    <div class="fixed inset-0 z-0 bg-cover bg-center bg-no-repeat"
         style="background-image: url('<?php echo site_url('assets/images/christmas/hero.webp'); ?>');"
         aria-hidden="true"></div>
    <div class="fixed inset-0 z-0 bg-red-950/80" aria-hidden="true"></div>
    <div class="fixed inset-0 z-0 bg-[radial-gradient(ellipse_at_center,_rgba(212,175,55,0.12)_0%,_transparent_60%)]"
         aria-hidden="true"></div>
    <div class="fixed inset-0 z-0 opacity-[0.04]"
         style="background-image: radial-gradient(circle, #f5edd6 1px, transparent 1px); background-size: 24px 24px;"
         aria-hidden="true"></div>

    <div class="relative z-10 py-10 px-5" id="capture-card">

        <!-- Logo (w-40: kelas w-64 tidak ada di build tailwind.css → natural width 1080px) -->
        <div class="text-center mb-4">
            <img src="<?php echo site_url('assets/images/christmas/from-glory.png'); ?>" alt="From Glory to Glory"
                 class="mx-auto w-40 h-auto drop-shadow-[0_4px_12px_rgba(0,0,0,0.5)]">
        </div>

        <!-- Card utama -->
        <div class="bg-white rounded-2xl border border-gold-200/70 ring-1 ring-gold-400/25 shadow-2xl shadow-black/40 p-8 space-y-5">

            <div class="space-y-2 text-center">
                <h1 class="text-3xl font-bold text-stone-800">Entry Confirmed</h1>
                <p class="text-lg text-stone-500 leading-relaxed whitespace-nowrap">
                    Tunjukkan QR code atau kode registrasi ini saat check-in.
                </p>
            </div>

            <!-- QR Code -->
            <div class="text-center">
                <div class="inline-block bg-white p-3 rounded-xl border border-gold-200 ring-1 ring-gold-100 shadow-sm">
                    <div id="qr-box" class="w-44 h-44 mx-auto flex items-center justify-center"></div>
                    <div id="qr-fallback" class="hidden w-44 px-2">
                        <p class="text-[10px] text-stone-400 mb-1">Kode registrasi Anda</p>
                        <p class="text-xl font-black tracking-widest text-stone-800 break-all"><?php echo html_escape($reg->ref_code); ?></p>
                    </div>
                </div>
                <p class="text-xs text-stone-400 mt-2">Scan untuk membuka halaman ini kembali</p>
            </div>

            <!-- Kode registrasi -->
            <div class="bg-gold-50 border border-gold-200 rounded-xl px-4 py-4 space-y-1 text-center">
                <p class="text-xs font-semibold tracking-[0.2em] uppercase text-stone-400">Kode Registrasi</p>
                <p class="text-4xl font-black tracking-[0.15em] text-stone-800"><?php echo html_escape($reg->ref_code); ?></p>
            </div>

            <!-- Ringkasan -->
            <div class="flex items-center justify-center gap-4 text-2xl font-semibold text-stone-600 flex-wrap">
                <span class="inline-flex items-center gap-1">
                    <i class="fas fa-layer-group text-gold-500 mr-1.5"></i> Lantai <?php echo (int) $reg->floor; ?>
                </span>
                <span class="text-stone-300">|</span>
                <span class="inline-flex items-center gap-1">
                    <i class="fas fa-users text-gold-500 mr-1.5"></i> <?php echo count($attendees); ?> peserta
                </span>
            </div>

            <!-- Daftar peserta + kursi secondary (jika sudah assigned) -->
            <?php if ($attendees) : ?>
            <div class="text-left bg-stone-50 rounded-xl px-4 py-3 space-y-2 border border-stone-100">
                <p class="text-base font-semibold tracking-[0.2em] uppercase text-stone-400 mb-2">Peserta &amp; Kursi</p>
                <?php foreach ($attendees as $i => $a) :
                    $seat_label = $seats[(int) $a->attendeeid] ?? null; ?>
                <p class="text-lg text-stone-600 flex items-center justify-between gap-2">
                    <span>
                        <span class="text-stone-400 mr-1"><?php echo $i + 1; ?>.</span><?php echo html_escape($a->name); ?>
                        <span class="text-stone-400 ml-1"><?php echo html_escape($a->age); ?> th</span>
                    </span>
                    <?php if ($seat_label !== null) : ?>
                    <span class="font-bold text-stone-800 bg-gold-50 border border-gold-200 rounded px-2 py-0.5 tracking-wide text-lg"><?php echo html_escape($seat_label); ?></span>
                    <?php else : ?>
                    <span class="text-stone-300">—</span>
                    <?php endif; ?>
                </p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <p class="text-base text-stone-400 leading-relaxed text-center">
                Simpan gambar ini sebagai tiket masuk.<br>Sampai jumpa — 20 Desember 2026, 17.00 WIB.
            </p>
        </div>

        <!-- Footer -->
        <p class="text-center text-xs text-stone-400 mt-3 tracking-wider">
            GPdI Kopo Permai &mdash; From Glory to Glory Christmas 2026
        </p>
    </div>

    <script>
        (function () {
            var url = <?php echo json_encode($qr_url); ?>;
            var box = document.getElementById('qr-box');
            var fallback = document.getElementById('qr-fallback');

            function useFallback() {
                box.classList.add('hidden');
                fallback.classList.remove('hidden');
                window.__qrReady = true;
            }

            if (typeof QRCode === 'undefined') {
                setTimeout(function () {
                    if (typeof QRCode === 'undefined') useFallback();
                }, 1500);
                return;
            }

            try {
                new QRCode(box, {
                    text: url,
                    width: 176,
                    height: 176,
                    colorDark: '#1c1917',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                window.__qrReady = true;
            } catch (e) {
                useFallback();
            }
        })();
    </script>
</body>

</html>
