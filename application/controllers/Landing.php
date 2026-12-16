<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Landing extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (file_exists(APPPATH . 'config/db_bypass.php')) {
            return;
        }
        $this->load->model('Setpref_Model');
        $this->load->model('Registration_Model');
        $this->load->model('Faq_Model');
        $this->load->library('user_agent');
    }

    private function respond(array $response)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }

    private function _tg_escape($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    private function _telegram_registration_text($ref_code, $floor, $phone, array $clean, $seat_count)
    {
        $lines = [];
        $lines[] = '🎄 <b>Pendaftaran Baru</b>';
        $lines[] = '';
        $lines[] = '<b>Nama:</b>';
        if (count($clean) > 4) {
            $lines[] = '- ' . $this->_tg_escape($clean[0]['name']) . ' +' . (count($clean) - 1) . ' orang lainnya';
        } else {
            foreach ($clean as $c) {
                $lines[] = '- ' . $this->_tg_escape($c['name']);
            }
        }
        $lines[] = '';
        $lines[] = '<b>HP:</b> ' . $this->_tg_escape($phone);
        $lines[] = '<b>Lantai:</b> ' . (int) $floor . ' (' . (int) $seat_count . ' orang)';
        $lines[] = '<b>Kode:</b> <code>' . $this->_tg_escape($ref_code) . '</code>';
        $lines[] = '<a href="' . $this->_tg_escape(site_url('p/' . $ref_code)) . '">Lihat detail</a>';

        return implode("\n", $lines);
    }

    private function _is_maintenance()
    {
        if (!isset($this->Setpref_Model)) return false;
        return $this->Setpref_Model->get_pref('maintenance_mode') === '1';
    }

    private function _require_mobile()
    {
        if (!$this->agent->is_mobile()) {
            $this->load->view('landing/mobile_only');
            return false;
        }
        return true;
    }

    public function index()
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        $this->load->view('landing/index');
    }

    public function complete()
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        if (!$this->_require_mobile()) return;

        $this->load->view('landing/complete');
    }

    public function example()
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        if (!$this->_require_mobile()) return;
    }

    public function invite($slug = null)
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        /* FAQ dari database (fallback kosong bila model/db belum siap) */
        $faqs = [];
        if (isset($this->Faq_Model) && $this->db->table_exists('set_faq')) {
            $faqs = $this->Faq_Model->get_active();
        }

        $this->load->view('landing/invite', ['slug' => $slug, 'faqs' => $faqs]);
    }

    /* Sisa kursi real-time (publik, untuk form pendaftaran di invite.php) */
    public function registration_seats()
    {
        $this->respond($this->Registration_Model->data_stats());
    }

    /* Submit pendaftaran (publik) */
    public function registration_submit()
    {
        /* Tolak bila batas waktu pendaftaran sudah lewat */
        $dl = $this->Registration_Model->registration_deadline_status();
        if (!empty($dl['closed'])) {
            $this->respond([
                'success' => false,
                'message' => 'Pendaftaran sudah ditutup.' . (!empty($dl['label']) ? ' ' . $dl['label'] : '')
            ]);
            return;
        }

        $phone = trim((string) $this->input->post('phone', true));
        $floor = (int) $this->input->post('floor', true);
        $attendees = $this->input->post('attendees', true);

        /* Validasi server-side */
        if (!preg_match('/^0[0-9]{9,13}$/', $phone)) {
            $this->respond(['success' => false, 'message' => 'No. Handphone tidak valid.']);
            return;
        }

        if (!in_array($floor, [1, 2], true)) {
            $this->respond(['success' => false, 'message' => 'Silakan pilih lantai terlebih dahulu.']);
            return;
        }

        if (!is_array($attendees) || count($attendees) === 0) {
            $this->respond(['success' => false, 'message' => 'Minimal harus ada 1 jemaat.']);
            return;
        }

        $clean = [];
        foreach ($attendees as $i => $a) {
            $name = isset($a['name']) ? trim((string) $a['name']) : '';
            $age = isset($a['age']) ? $a['age'] : '';

            if ($name === '' || mb_strlen($name) > 50) {
                $this->respond(['success' => false, 'message' => 'Nama jemaat wajib diisi (maks 50 karakter).']);
                return;
            }
            if ($age === '' || !ctype_digit((string) $age) || (int) $age > 120) {
                $this->respond(['success' => false, 'message' => 'Umur setiap jemaat wajib diisi (0-120).']);
                return;
            }

            $clean[] = [
                'name' => $name,
                'age' => (int) $age,
                'is_primary' => $i === 0 ? 1 : 0
            ];
        }

        /* Cek nomor sudah pernah daftar — minta konfirmasi daftar ulang */
        if ($this->input->post('confirm') !== '1') {
            $dup = $this->db->query(
                'SELECT COUNT(x.attendeeid) AS people, MAX(r.created_date) AS last_at
                 FROM act_xmas_registration r
                 JOIN act_xmas_attendee x ON x.registrationid = r.registrationid AND x.status <> 2
                 WHERE r.phone = ? AND r.status <> 2',
                [$phone]
            )->row();

            if ($dup && (int) $dup->people > 0) {
                $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $ts = strtotime($dup->last_at);
                $this->respond([
                    'success' => false,
                    'requires_confirm' => true,
                    'message' => 'Nomor ini sudah pernah mendaftar.',
                    'data' => [
                        'count' => (int) $dup->people,
                        'registered_at' => date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, H:i', $ts)
                    ]
                ]);
                return;
            }
        }

        $seat_count = count($clean);

        /* Transaksi: cek sisa kursi (FOR UPDATE per lantai) lalu insert */
        $this->db->trans_begin();

        $floor_row = $this->db->query(
            'SELECT floor, name, capacity FROM set_xmas_floor WHERE floor = ? FOR UPDATE',
            [$floor]
        )->row();

        if (!$floor_row) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Lantai tidak ditemukan.']);
            return;
        }

        $registered = $this->db->query(
            'SELECT COUNT(a.attendeeid) AS people
             FROM act_xmas_registration r
             JOIN act_xmas_attendee a ON a.registrationid = r.registrationid
             WHERE r.floor = ? AND r.status <> 2 AND a.status <> 2',
            [$floor]
        )->row()->people;

        /* Kursi yang ditahan booking aktif mengurangi sisa kuota.
           Public booking held = seats × max_responses (sama dengan booked_by_floor). */
        $booked = 0;
        if ($this->db->table_exists('act_xmas_booking')) {
            $this->load->model('Booking_Model');
            $bookedMap = $this->Booking_Model->booked_by_floor();
            $booked = isset($bookedMap[$floor]) ? (int) $bookedMap[$floor] : 0;
        }

        $remaining = max(0, (int) $floor_row->capacity - (int) $registered - $booked);
        if ($seat_count > $remaining) {
            $this->db->trans_rollback();
            $this->respond([
                'success' => false,
                'message' => 'Kursi Lantai ' . (int) $floor_row->floor . ' tinggal ' . $remaining . ' lagi. Kurangi jumlah jemaat.'
            ]);
            return;
        }

        /* Ref code unik: 5 karakter acak (huruf+angka tanpa karakter ambigu) */
        $ref_code = null;
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($i = 0; $i < 5; $i++) {
            $candidate = '';
            for ($j = 0; $j < 5; $j++) {
                $candidate .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $exists = $this->db->where('ref_code', $candidate)->count_all_results('act_xmas_registration');
            if (!$exists) {
                $ref_code = $candidate;
                break;
            }
        }
        if ($ref_code === null) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Gagal membuat kode registrasi. Coba lagi.']);
            return;
        }

        $this->db->insert('act_xmas_registration', [
            'phone' => $phone,
            'floor' => $floor,
            'status' => 0,
            'ref_code' => $ref_code,
            'ip_address' => $this->input->ip_address(),
            'ua' => isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 300) : '',
            'created_date' => date('Y-m-d H:i:s')
        ]);
        $registrationid = $this->db->insert_id();

        if (!$registrationid) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Gagal menyimpan pendaftaran. Coba lagi.']);
            return;
        }

        $rows = [];
        foreach ($clean as $c) {
            $rows[] = [
                'registrationid' => $registrationid,
                'name' => $c['name'],
                'age' => $c['age'],
                'is_primary' => $c['is_primary'],
                'created_date' => date('Y-m-d H:i:s')
            ];
        }
        $this->db->insert_batch('act_xmas_attendee', $rows);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Gagal menyimpan data jemaat. Coba lagi.']);
            return;
        }

        $this->db->trans_commit();

        /* Notifikasi Telegram — best effort, tidak boleh mengganggu respons */
        try {
            $this->load->model('Telegram_Model');
            if ($this->Telegram_Model->is_configured()) {
                $this->Telegram_Model->send_message(
                    $this->_telegram_registration_text($ref_code, $floor, $phone, $clean, $seat_count)
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Telegram registration notify failed: ' . $e->getMessage());
        }

        $this->respond([
            'success' => true,
            'message' => 'Pendaftaran berhasil.',
            'data' => [
                'ref_code' => $ref_code,
                'floor' => $floor,
                'attendees' => $seat_count
            ]
        ]);
    }

    /* ═══ Cari pendaftaran via no HP → arahkan ke /p/{ref_code} ═══ */

    public function find()
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        $this->load->view('landing/find');
    }

    public function find_ajax()
    {
        if ($this->_is_maintenance()) {
            $this->respond(['success' => false, 'message' => 'Situs sedang dalam pemeliharaan.']);
            return;
        }

        $phone = preg_replace('/\D+/', '', (string) $this->input->post('phone'));
        if ($phone === '') {
            $this->respond(['success' => false, 'message' => 'Masukkan nomor HP terlebih dahulu.']);
            return;
        }

        /* Normalisasi: 62xxx / +62 / 08xx / 8xx → kandidat pencocokan */
        $candidates = [$phone];
        if (strpos($phone, '62') === 0 && strlen($phone) > 4) {
            $candidates[] = '0' . substr($phone, 2);
        } elseif (strpos($phone, '0') === 0) {
            $candidates[] = '62' . substr($phone, 1);
        } elseif (strpos($phone, '8') === 0) {
            $candidates[] = '0' . $phone;
            $candidates[] = '62' . $phone;
        }
        $candidates = array_values(array_unique($candidates));

        if (!$this->db->table_exists('act_xmas_registration')) {
            $this->respond(['success' => false, 'message' => 'Data pendaftaran tidak ditemukan.']);
            return;
        }

        $in = implode(',', array_fill(0, count($candidates), '?'));
        $rows = $this->db->query(
            "SELECT r.ref_code, r.floor, r.status, r.created_date, f.name AS floor_name
             FROM act_xmas_registration r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.phone IN ({$in}) AND r.status <> 2
             ORDER BY r.registrationid DESC",
            $candidates
        )->result();

        if (!$rows) {
            $this->respond([
                'success' => false,
                'message' => 'Nomor <b>' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</b> tidak ditemukan di daftar pendaftaran. Periksa kembali nomor Anda atau daftar dulu.'
            ]);
            return;
        }

        if (count($rows) === 1) {
            $this->respond([
                'success' => true,
                'redirect' => site_url('p/' . rawurlencode($rows[0]->ref_code)),
                'ref_code' => $rows[0]->ref_code
            ]);
            return;
        }

        /* Lebih dari satu pendaftaran — tampilkan pilihan */
        $list = [];
        foreach ($rows as $r) {
            $list[] = [
                'ref_code' => $r->ref_code,
                'floor' => (int) $r->floor,
                'floor_name' => (string) ($r->floor_name ?: ('Floor ' . (int) $r->floor)),
                'redirect' => site_url('p/' . rawurlencode($r->ref_code)),
            ];
        }
        $this->respond([
            'success' => true,
            'multi' => true,
            'list' => $list
        ]);
    }

    /* Halaman sukses pendaftaran: /p/{ref_code} (+ QR) */
    public function registration_success($code = null)
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        $ref = strtoupper(trim((string) $code));
        if ($ref === '' || !$this->db->table_exists('act_xmas_registration')) {
            show_404();
            return;
        }

        $reg = $this->db->query(
            'SELECT r.*, f.name AS floor_name
             FROM act_xmas_registration r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.ref_code = ?',
            [$ref]
        )->row();

        if (!$reg) {
            show_404();
            return;
        }

        $attendees = $this->db->query(
            'SELECT name, age, status
             FROM act_xmas_attendee
             WHERE registrationid = ?
             ORDER BY is_primary DESC, attendeeid ASC',
            [(int) $reg->registrationid]
        )->result();

        $this->load->view('landing/registration-success', [
            'reg' => $reg,
            'attendees' => $attendees,
            'qr_url' => $this->_ticket_url($reg->ref_code),
        ]);
    }

    /* URL tiket untuk QR — SELALU production, agar capture dari lokal tetap scan ke live */
    private function _ticket_url($ref)
    {
        return 'https://natal.gpdikopopermai.my.id/p/' . rawurlencode((string) $ref);
    }

    /* Halaman image (/p/{code}/image): card fixed-width utk di-capture jadi PNG
       oleh tools/capture_ticket.py (Selenium). Tanpa animasi/tombol. */
    public function registration_image($code = null)
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        $ref = strtoupper(trim((string) $code));
        if ($ref === '' || !$this->db->table_exists('act_xmas_registration')) {
            show_404();
            return;
        }

        $reg = $this->db->query(
            'SELECT r.*, f.name AS floor_name
             FROM act_xmas_registration r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.ref_code = ?',
            [$ref]
        )->row();

        if (!$reg) {
            show_404();
            return;
        }

        $attendees = $this->db->query(
            'SELECT attendeeid, name, age, status
             FROM act_xmas_attendee
             WHERE registrationid = ?
             ORDER BY is_primary DESC, attendeeid ASC',
            [(int) $reg->registrationid]
        )->result();

        /* Kursi secondary per attendee (A1, B3…) — jika sudah di-assign */
        $seats = [];
        if ($this->db->table_exists('act_seating_seat')) {
            $seat_rows = $this->db->query(
                'SELECT attendeeid, seat_number, floor_id
                 FROM act_seating_seat
                 WHERE registrationid = ? AND attendeeid IS NOT NULL',
                [(int) $reg->registrationid]
            )->result();
            if ($seat_rows) {
                $this->load->model('Registration_Model');
                $maps = [];
                foreach ($seat_rows as $sr) {
                    $fid = (int) $sr->floor_id;
                    if (!isset($maps[$fid])) {
                        $maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
                    }
                    $sn = (int) $sr->seat_number;
                    $seats[(int) $sr->attendeeid] = $maps[$fid][$sn] ?? (string) $sn;
                }
            }
        }

        $this->load->view('landing/registration-image', [
            'reg' => $reg,
            'attendees' => $attendees,
            'seats' => $seats,
            'qr_url' => $this->_ticket_url($reg->ref_code),
        ]);
    }

    /* ═══ API tiket (publik, JSON) — dipakai tools/capture_ticket.py ═══ */

    /* Kursi secondary per registrasi → list label (A1, B3…), urut attendee */
    private function _api_seats_by_reg($registrationid)
    {
        $labels = [];
        if (!$this->db->table_exists('act_seating_seat')) {
            return $labels;
        }
        $seat_rows = $this->db->query(
            'SELECT attendeeid, seat_number, floor_id
             FROM act_seating_seat
             WHERE registrationid = ? AND attendeeid IS NOT NULL
             ORDER BY attendeeid ASC, seat_number ASC',
            [(int) $registrationid]
        )->result();
        if (!$seat_rows) {
            return $labels;
        }
        $this->load->model('Registration_Model');
        $maps = [];
        foreach ($seat_rows as $sr) {
            $fid = (int) $sr->floor_id;
            if (!isset($maps[$fid])) {
                $maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
            }
            $sn = (int) $sr->seat_number;
            $labels[] = $maps[$fid][$sn] ?? (string) $sn;
        }
        return $labels;
    }

    /* GET /api/tickets — semua registrasi aktif + kursi */
    public function api_tickets()
    {
        if (!$this->db->table_exists('act_xmas_registration')) {
            $this->respond(['success' => false, 'message' => 'Data tidak tersedia']);
            return;
        }
        $regs = $this->db->query(
            'SELECT registrationid, ref_code, floor
             FROM act_xmas_registration
             WHERE status <> 2 AND ref_code <> \'\'
             ORDER BY registrationid ASC'
        )->result();
        $tickets = [];
        foreach ($regs as $r) {
            $tickets[] = [
                'code' => (string) $r->ref_code,
                'floor' => (int) $r->floor,
                'seats' => $this->_api_seats_by_reg((int) $r->registrationid),
            ];
        }
        $this->respond(['success' => true, 'tickets' => $tickets]);
    }

    /* GET /api/tickets/{CODE} — data 1 kode (untuk capture satuan) */
    public function api_ticket($code = null)
    {
        $ref = strtoupper(trim((string) $code));
        if ($ref === '' || !$this->db->table_exists('act_xmas_registration')) {
            $this->respond(['success' => false, 'message' => 'Kode tidak valid']);
            return;
        }
        $reg = $this->db->query(
            'SELECT registrationid, ref_code, floor, status
             FROM act_xmas_registration
             WHERE ref_code = ?',
            [$ref]
        )->row();
        if (!$reg || (int) $reg->status === 2) {
            $this->respond(['success' => false, 'message' => 'Kode tidak ditemukan']);
            return;
        }
        $names = $this->db->query(
            'SELECT name FROM act_xmas_attendee
             WHERE registrationid = ? AND status <> 2
             ORDER BY is_primary DESC, attendeeid ASC',
            [(int) $reg->registrationid]
        )->result();
        $this->respond([
            'success' => true,
            'ticket' => [
                'code' => (string) $reg->ref_code,
                'floor' => (int) $reg->floor,
                'seats' => $this->_api_seats_by_reg((int) $reg->registrationid),
                'names' => array_map(function ($n) {
                    return (string) $n->name;
                }, $names),
            ],
        ]);
    }

    /* ═══ Invitation landing (public): /invitation/{bookingid} ═══ */

    private function _get_invitation($bookingid)
    {
        if (!$this->db->table_exists('act_xmas_booking')) {
            return null;
        }
        return $this->db->query(
            'SELECT b.*, f.name AS floor_name
             FROM act_xmas_booking b
             LEFT JOIN set_xmas_floor f ON f.floor = b.floor
             WHERE b.bookingid = ?',
            [(int) $bookingid]
        )->row();
    }

    /* Slug URL undangan: lowercase, spasi/karakter non-ascii-alnum jadi '-' */
    private function _invitation_slug($name)
    {
        $slug = strtolower(trim((string) $name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }

    public function invitation($code = null, $slug = null)
    {
        if ($this->_is_maintenance()) {
            $this->load->view('landing/maintenance');
            return;
        }

        $bookingid = (int) $code; /* '004' -> 4 */
        if ($bookingid <= 0) {
            show_404();
            return;
        }

        $booking = $this->_get_invitation($bookingid);
        if (!$booking) {
            show_404();
            return;
        }

        /* URL kanonik: /invitation/{id}/{slug-nama} — selalu redirect menuju itu
           (slug salah/kosong → perbaiki otomatis; nama kosong → tanpa slug) */
        $canonical = $this->_invitation_slug($booking->name);
        if ($canonical !== '') {
            $wanted = 'invitation/' . $bookingid . '/' . $canonical;
            $current = 'invitation/' . $bookingid . ($slug !== null && $slug !== '' ? '/' . $slug : '');
            if ($current !== $wanted) {
                redirect(site_url($wanted));
                return;
            }
        }

        $faqs = [];
        if (isset($this->Faq_Model) && $this->db->table_exists('set_faq')) {
            $faqs = $this->Faq_Model->get_active();
        }

        $type = isset($booking->type) && $booking->type === 'public' ? 'public' : 'private';
        $max_responses = $type === 'public'
            ? max(1, (int) ($booking->max_responses ?? 1))
            : 1;
        $responses = [];
        if ($this->db->table_exists('act_xmas_booking_response')) {
            $responses = $this->db->query(
                'SELECT name, phone, seats, created_date
                 FROM act_xmas_booking_response
                 WHERE bookingid = ?
                 ORDER BY responseid ASC',
                [(int) $bookingid]
            )->result();
        }
        /* Legacy private: confirmed_count tanpa baris response → 1 entri sintetis */
        if ($type === 'private' && !$responses && $booking->confirmed_count !== null) {
            $responses = [(object) [
                'name' => null,
                'phone' => $booking->phone,
                'seats' => (int) $booking->confirmed_count,
                'created_date' => $booking->confirmed_date
            ]];
        }
        $filled = count($responses);
        $is_full = $filled >= $max_responses || (int) $booking->status !== 0;

        $this->load->view('landing/invitation', [
            'booking' => $booking,
            'faqs' => $faqs,
            'inv_type' => $type,
            'inv_max_responses' => $max_responses,
            'inv_responses' => $responses,
            'inv_filled' => $filled,
            'inv_is_full' => $is_full
        ]);
    }
    /* Submit konfirmasi kehadiran undangan (publik)
       Private: 1x isi (HP + jumlah). Public: nama + HP + jumlah, s/d Max Responses. */
    public function invitation_confirm()
    {
        $bookingid = (int) $this->input->post('bookingid', true);
        $count = (int) $this->input->post('count', true);
        $phone = trim((string) $this->input->post('phone', true));
        $name = trim((string) $this->input->post('name', true));

        if ($bookingid <= 0) {
            $this->respond(['success' => false, 'message' => 'Undangan tidak valid.']);
            return;
        }

        /* No. HP wajib + valid */
        if ($phone === '') {
            $this->respond(['success' => false, 'message' => 'No. Handphone wajib diisi.']);
            return;
        }
        if (!preg_match('/^0[0-9]{9,13}$/', $phone)) {
            $this->respond(['success' => false, 'message' => 'Format No. Handphone tidak valid.']);
            return;
        }

        $booking = $this->_get_invitation($bookingid);
        if (!$booking) {
            $this->respond(['success' => false, 'message' => 'Undangan tidak ditemukan.']);
            return;
        }
        if ((int) $booking->status !== 0) {
            $this->respond(['success' => false, 'message' => 'Undangan ini sudah tidak aktif.']);
            return;
        }

        $type = isset($booking->type) && $booking->type === 'public' ? 'public' : 'private';
        $max_responses = $type === 'public'
            ? max(1, (int) ($booking->max_responses ?? 1))
            : 1;

        $seats = (int) $booking->seats;
        if ($count < 1 || $count > $seats) {
            $this->respond([
                'success' => false,
                'message' => 'Jumlah orang yang hadir harus antara 1 sampai ' . $seats . '.'
            ]);
            return;
        }

        if ($type === 'public') {
            if ($name === '' || mb_strlen($name) > 100) {
                $this->respond(['success' => false, 'message' => 'Nama wajib diisi (maks 100 karakter).']);
                return;
            }
        } else {
            $name = null;
        }

        if (!$this->db->table_exists('act_xmas_booking_response')) {
            $this->respond(['success' => false, 'message' => 'Fitur response belum tersedia.']);
            return;
        }

        $this->db->trans_begin();

        $filled = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM act_xmas_booking_response WHERE bookingid = ?',
            [$bookingid]
        )->row()->c;

        /* Legacy private: confirmed_count sudah ada tapi belum ada baris response */
        if ($type === 'private' && $filled === 0 && $booking->confirmed_count !== null) {
            $this->db->insert('act_xmas_booking_response', [
                'bookingid' => $bookingid,
                'name' => null,
                'phone' => $booking->phone ?: $phone,
                'seats' => (int) $booking->confirmed_count,
                'created_date' => $booking->confirmed_date ?: date('Y-m-d H:i:s')
            ]);
            $filled = 1;
        }

        if ($filled >= $max_responses) {
            $this->db->trans_rollback();
            $this->respond([
                'success' => false,
                'message' => $type === 'public'
                    ? 'Undangan ini sudah penuh (' . $filled . '/' . $max_responses . ' responden).'
                    : 'Undangan ini sudah terisi.'
            ]);
            return;
        }

        $insert = $this->db->insert('act_xmas_booking_response', [
            'bookingid' => $bookingid,
            'name' => $name,
            'phone' => $phone,
            'seats' => $count,
            'created_date' => date('Y-m-d H:i:s')
        ]);

        if (!$insert || $this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Gagal menyimpan konfirmasi. Coba lagi.']);
            return;
        }

        /* Sinkronkan confirmed_count di booking.
           Phone booking HANYA diupdate untuk Private — Public tidak mengubah data booking. */
        $sum = (int) $this->db->query(
            'SELECT COALESCE(SUM(seats), 0) AS s FROM act_xmas_booking_response WHERE bookingid = ?',
            [$bookingid]
        )->row()->s;

        $update = [
            'confirmed_count' => $sum,
            'confirmed_date' => date('Y-m-d H:i:s')
        ];
        if ($type !== 'public') {
            $update['phone'] = $phone;
        }
        $this->db->where('bookingid', $bookingid)->update('act_xmas_booking', $update);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->respond(['success' => false, 'message' => 'Gagal menyimpan konfirmasi. Coba lagi.']);
            return;
        }

        $this->db->trans_commit();

        $filled++;
        $this->respond([
            'success' => true,
            'message' => 'Terima kasih, konfirmasi kehadiran Anda sudah kami catat.',
            'data' => [
                'confirmed_count' => $count,
                'seats' => $seats,
                'filled' => $filled,
                'max_responses' => $max_responses,
                'is_full' => $filled >= $max_responses
            ]
        ]);
    }
}
