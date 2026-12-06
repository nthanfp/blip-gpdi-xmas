<!-- Footer -->
<footer class="relative bg-red-950 text-white pt-12 pb-40 px-5 sm:px-8 sm:pb-12 overflow-hidden">
    <!-- Warm gradient close -->
    <div class="absolute inset-0 bg-gradient-to-b from-red-950 via-red-900/40 to-red-950"></div>
    <!-- Radial gold glow -->
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom,_rgba(212,175,55,0.08)_0%,_transparent_60%)]"></div>
    <div class="relative z-10 max-w-md lg:max-w-lg mx-auto text-center space-y-6">

        <!-- Logo -->
        <img src="<?php echo site_url('assets/images/christmas/gpdi.webp'); ?>" alt="GPdI Kopo Permai"
            class="w-12 h-auto mx-auto drop-shadow-[0_4px_12px_rgba(0,0,0,0.5)]">

        <!-- Call to action (teks berbeda: landing registrasi vs halaman undangan) -->
        <?php if (empty($booking)) : ?>
        <div class="space-y-2">
            <p class="text-sm sm:text-base font-bold text-gold-400">
                Ayo Daftar Sekarang!
            </p>
            <p class="text-xs text-stone-400 leading-relaxed">
                Amankan kursi Anda dan keluarga<br>untuk merayakan Natal bersama kami.
            </p>
        </div>

        <!-- CTA Button (hanya di landing registrasi) -->
        <div>
            <a href="#sec-register"
                class="inline-block px-8 py-3 rounded-full bg-gold-500 hover:bg-gold-600 text-red-950 font-semibold text-sm tracking-wide transition-all duration-300 hover:shadow-lg hover:shadow-gold-500/25">
                <i class="fas fa-pen-to-square mr-2"></i> Daftar Sekarang
            </a>
        </div>
        <?php else : ?>
        <div class="space-y-2">
            <p class="text-sm sm:text-base font-bold text-gold-400">
                Sampai Jumpa di Perayaan Natal!
            </p>
            <p class="text-xs text-stone-400 leading-relaxed">
                Kami menantikan kehadiran Anda dan keluarga<br>20 Desember 2026 di GPdI Kopo Permai.
            </p>
        </div>
        <?php endif; ?>

        <!-- Decorative line -->
        <div class="flex items-center justify-center gap-3">
            <span class="block w-8 h-px bg-gold-400/30"></span>
            <span class="block w-1 h-1 rounded-full bg-gold-400/40"></span>
            <span class="block w-8 h-px bg-gold-400/30"></span>
        </div>

        <!-- Copyright + Credit (rapat) -->
        <div class="space-y-1">
            <p class="text-[11px] text-stone-500">
                &copy; 2026 <span class="text-gold-400 font-semibold">GPdI Kopo Permai</span>. All rights reserved.
            </p>
            <p class="text-[11px] text-stone-500">Made with <i class="fas fa-heart text-red-500 animate-pulse"></i> by <a href="https://blipdigital.my.id" target="_blank" rel="noopener noreferrer" class="font-semibold text-gold-400 hover:text-gold-300 transition-colors hover:underline underline-offset-2">BLIP Digital</a></p>
        </div>

    </div>
</footer>
