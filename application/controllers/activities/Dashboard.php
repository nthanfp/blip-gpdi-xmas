<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
    }

    private function guard_menu_access($menuid, $subperm = null)
    {
        $result = $this->Setmenu_Model->check_menu($menuid, $subperm);

        if (!$result['success'] || !$result['allowed']) {
            show_404();
            return false;
        }

        return true;
    }

    public function index()
    {
        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }

        if (!$this->guard_menu_access(108, 'view')) {
            return;
        }

        $this->load->view('activities/dashboard', $this->_widget_permissions());
    }

    private function _widget_permissions()
    {
        $menus = [];

        $data = [];
        foreach ($menus as $key => $menuid) {
            $check = $this->Setmenu_Model->check_menu($menuid, 'view');
            $data[$key] = $check['success'] && $check['allowed'];
        }

        return $data;
    }

    public function data_dashboard()
    {
        if (!$this->guard_menu_access(108, 'view')) {
            return;
        }

        $this->load->model('Dashboard_Model');
        $result = $this->Dashboard_Model->data_summary();

        $this->output->set_content_type('application/json')
            ->set_output(json_encode($result));
    }

    public function data_print()
    {
        if (!$this->guard_menu_access(108, 'print')) {
            return;
        }

        $pages = site_url('activities/dashboard/data_printhtml');
        $head = site_url('activities/dashboard/data_printhead');
        $current_user = $this->Auth_Model->current_user();
        $username = $current_user ? $current_user->username : 'Unknown';
        topdf($pages, $head, 20, 0, 0, 0, $username);
    }

    /* Export kontak pendaftar → vCard (.vcf) atau CSV — untuk import ke Android/Google Contacts.
       Nama: "GLORY26 - {NAME}" — NAME caps, maks 2 kata penuh, sisanya inisial (NATHANAEL FERRY P R). */
    public function data_export_contacts()    {
        if (!$this->guard_menu_access(108, 'export')) {
            return;
        }

        $this->load->helper('download');

        $format = strtolower((string) ($this->input->get('format', true) ?: 'vcf'));
        if (!in_array($format, ['vcf', 'csv', 'wa', 'seats', 'seats_meta', 'template'], true)) {
            $format = 'vcf';
        }

        /* Template CSV (name,phone,message) — contoh baris untuk tool WA */
        if ($format === 'template') {
            $tpl = "name,phone,message\n"
                . '"Budi Santoso","6281234567890","Halo Bpk/Ibu,\\n\\nKami dari Panitia Natal GPdI Kopo Permai...\\n\\nSalam,\\nTuhan Yesus Memberkati"' . "\n";
            force_download('wa_template_glory26.csv', $tpl);
            return;
        }

        /* WA confirm: per no HP digabung semua kode registrasi → 1 baris, 1 pesan */
        if ($format === 'wa') {
            $out = $this->_export_wa_csv();
            force_download('wa_confirm_glory26.csv', $out);
            return;
        }

        /* WA seat: per no HP pesan nomor kursi + kolom image link (di-attach manual ke WA).
           Dipecah max 50 baris/file (limit kirim WA): ?format=seats&chunk=N → bagian ke-N;
           ?format=seats_meta → info jumlah bagian utk multi-download. */
        if ($format === 'seats' || $format === 'seats_meta') {
            $full = $this->_export_wa_seats_csv();
            $lines = explode("\n", rtrim($full, "\n"));
            $header = (string) array_shift($lines);
            $total = count($lines);

            if ($format === 'seats_meta') {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'success' => true,
                    'total' => $total,
                    'per_page' => 50,
                    'chunks' => (int) ceil($total / 50),
                ]));
                return;
            }

            $chunk = (int) $this->input->get('chunk');
            if ($chunk > 0) {
                $part = array_slice($lines, ($chunk - 1) * 50, 50);
                $out = $header . "\n" . ($part ? implode("\n", $part) . "\n" : '');
                force_download('wa_seat_glory26_part' . $chunk . '.csv', $out);
                return;
            }
            force_download('wa_seat_glory26.csv', $full);
            return;
        }

        $rows = $this->db->query(
            "SELECT r.phone,
                    (SELECT a.name FROM act_xmas_attendee a
                      WHERE a.registrationid = r.registrationid AND a.status <> 2
                      ORDER BY a.is_primary DESC, a.attendeeid ASC
                      LIMIT 1) AS name
             FROM act_xmas_registration r
             WHERE r.status <> 2 AND r.phone <> ''
             ORDER BY r.registrationid DESC"
        )->result();

        $seen = [];
        $contacts = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            if ($phone === '' || isset($seen[$phone])) {
                continue;
            }
            $seen[$phone] = true;
            $contacts[] = [
                'name' => $this->_contact_name($row->name),
                'phone' => $phone,
            ];
        }

        if ($format === 'csv') {
            $out = "Name,Phone\n";
            foreach ($contacts as $c) {
                $out .= '"' . str_replace('"', '""', $c['name']) . '","' . $c['phone'] . "\"\n";
            }
            $filename = 'contacts_glory26.csv';
            $mime = 'text/csv; charset=utf-8';
        } else {
            $out = '';
            foreach ($contacts as $c) {
                $out .= "BEGIN:VCARD\r\n"
                    . "VERSION:3.0\r\n"
                    . "N:;;" . $c['name'] . ";;\r\n"
                    . "FN:" . $c['name'] . "\r\n"
                    . "TEL;TYPE=CELL:" . $c['phone'] . "\r\n"
                    . "END:VCARD\r\n";
            }
            $filename = 'contacts_glory26.vcf';
            $mime = 'text/vcard; charset=utf-8';
        }

        force_download($filename, $out);
    }

    /* CSV list tempat duduk untuk Canva Bulk Create: 15 kolom (Item 1..15) per baris = 1 halaman desain.
       Isi = kode sekunder per lantai (Floor1 A1.., Floor2 G1..), urut per group huruf lalu nomor. */
    public function data_export_seats()
    {
        if (!$this->guard_menu_access(108, 'export')) {
            return;
        }

        $this->load->helper('download');
        $this->load->model('Registration_Model');

        $codes = [];
        foreach ([1, 2] as $floor) {
            $map = $this->Registration_Model->seat_sec_map($floor);
            foreach ($map as $code) {
                $codes[] = $code;
            }
        }

        /* Urut per group: huruf dulu (A..Z), lalu nomor di dalamnya */
        usort($codes, function ($a, $b) {
            preg_match('/^([A-Z]+)(\d+)$/', $a, $ma);
            preg_match('/^([A-Z]+)(\d+)$/', $b, $mb);
            $c = strcmp($ma[1] ?? '', $mb[1] ?? '');
            return $c !== 0 ? $c : ((int) ($ma[2] ?? 0)) <=> ((int) ($mb[2] ?? 0));
        });

        $per_page = 15;
        $out = '';
        for ($i = 1; $i <= $per_page; $i++) {
            $out .= ($i > 1 ? ',' : '') . 'Item ' . $i;
        }
        $out .= "\n";

        foreach (array_chunk($codes, $per_page) as $chunk) {
            $line = [];
            for ($i = 0; $i < $per_page; $i++) {
                $line[] = isset($chunk[$i]) ? $chunk[$i] : '';
            }
            $out .= implode(',', $line) . "\n";
        }

        force_download('seats_canva_glory26.csv', $out);
    }

    /* Backup database → file .sql (schema + data) — bisa di-import ulang via phpMyAdmin */
    public function data_export_sql()
    {
        if (!$this->guard_menu_access(108, 'export')) {
            return;
        }

        $this->load->helper('download');

        $tables = $this->db->list_tables();

        $out = "-- Backup Natal GPdI Kopo Permai (Glory 26)\n"
            . "-- Generated: " . date('Y-m-d H:i:s') . "\n"
            . "SET NAMES utf8mb4;\n"
            . "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $row = $this->db->query("SHOW CREATE TABLE `$table`")->row_array();
            if (!$row) {
                continue;
            }
            $cols = array_values($row);
            $ddl = isset($cols[1]) ? $cols[1] : end($cols);

            $out .= "DROP TABLE IF EXISTS `{$table}`;\n{$ddl};\n\n";

            $rows = $this->db->query("SELECT * FROM `{$table}`")->result_array();
            if (!$rows) {
                continue;
            }

            $col_names = '`' . implode('`,`', array_keys($rows[0])) . '`';
            foreach (array_chunk($rows, 200) as $chunk) {
                $tuples = [];
                foreach ($chunk as $r) {
                    $vals = [];
                    foreach ($r as $v) {
                        $vals[] = $this->db->escape($v);
                    }
                    $tuples[] = '(' . implode(',', $vals) . ')';
                }
                $out .= "INSERT INTO `{$table}` ({$col_names}) VALUES\n"
                    . implode(",\n", $tuples) . ";\n";
            }
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";

        force_download('backup_glory26_' . date('Ymd_His') . '.sql', $out);
    }

    /* "Nathanael Ferry Pratama Rudhi" → "GLORY26 - NATHANAEL FERRY P R"
       â‰¤2 kata: full uppercase; >2: 2 kata pertama + inisial sisanya. */
    private function _contact_name($name)
    {
        $words = preg_split('/\s+/', trim((string) $name));
        $words = array_values(array_filter($words, function ($w) {
            return $w !== '';
        }));

        if (!$words) {
            return 'GLORY26 - TANPA NAMA';
        }

        if (count($words) <= 2) {
            $n = strtoupper(implode(' ', $words));
        } else {
            $n = strtoupper($words[0] . ' ' . $words[1]);
            for ($i = 2; $i < count($words); $i++) {
                $n .= ' ' . strtoupper(substr($words[$i], 0, 1));
            }
        }

        return 'GLORY26 - ' . $n;
    }

    private function _normalize_phone($phone)
    {
        $n = preg_replace('/\D/', '', (string) $phone);
        if ($n === '') {
            return '';
        }
        if (substr($n, 0, 1) === '0') {
            $n = '62' . substr($n, 1);
        } elseif (substr($n, 0, 1) === '8') {
            $n = '62' . $n;
        }
        return $n;
    }

    /* CSV name,phone,message — konfirmasi kehadiran hari-H.
       1 no HP dengan >1 kode registrasi disatukan dalam 1 pesan.
       Baris baru = literal \n (parser eksternal mengonversi ke newline). */
    private function _export_wa_csv()
    {
        $rows = $this->db->query(
            "SELECT r.registrationid, r.phone, r.ref_code, a.name, a.is_primary
             FROM act_xmas_registration r
             JOIN act_xmas_attendee a ON a.registrationid = r.registrationid AND a.status <> 2
             WHERE r.status <> 2 AND r.phone <> ''
             ORDER BY r.created_date ASC, r.registrationid ASC, a.is_primary DESC, a.attendeeid ASC"
        )->result();

        $byPhone = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            if ($phone === '') {
                continue;
            }
            if (!isset($byPhone[$phone])) {
                $byPhone[$phone] = ['greet' => '', 'regs' => []];
            }
            $rid = (int) $row->registrationid;
            if (!isset($byPhone[$phone]['regs'][$rid])) {
                $byPhone[$phone]['regs'][$rid] = [
                    'code' => trim((string) $row->ref_code),
                    'names' => [],
                ];
            }
            $nm = trim((string) $row->name);
            if ($nm !== '') {
                $byPhone[$phone]['regs'][$rid]['names'][] = $nm;
            }
            if ($byPhone[$phone]['greet'] === '' && (int) $row->is_primary === 1 && $nm !== '') {
                $byPhone[$phone]['greet'] = $nm;
            }
        }

        $out = "name,phone,message\n";
        foreach ($byPhone as $phone => $g) {
            $regs = $g['regs'];
            if (!$regs) {
                continue;
            }
            /* Greeting: nama parent pertama; fallback nama pertama; fallback "Hadirin" */
            $greet = $g['greet'];
            if ($greet === '') {
                foreach ($regs as $r) {
                    if (!empty($r['names'][0])) {
                        $greet = $r['names'][0];
                        break;
                    }
                }
            }
            if ($greet === '') {
                $greet = 'Hadirin';
            }

            /* 1 kode  → "Kode XXXX daftarnya sebagai berikut:" + nama 1 baris/orang
               >1 kode → "1. Nama1, Nama2 (KODE)" per kode */
            if (count($regs) === 1) {
                $r = reset($regs);
                $code = $r['code'] !== '' ? $r['code'] : '-';
                $block = 'Berikut daftar pendaftaran Kode *' . $code . '* atas nama Bapak/Ibu:';
                $i = 1;
                if ($r['names']) {
                    foreach ($r['names'] as $nm) {
                        $block .= '\n' . $i . '. ' . $nm;
                        $i++;
                    }
                } else {
                    $block .= '\n1. -';
                }
                $list = $block;
            } else {
                $lines = [];
                $i = 1;
                foreach ($regs as $r) {
                    $names = $r['names'] ? implode(', ', $r['names']) : '-';
                    $code = $r['code'] !== '' ? $r['code'] : '-';
                    $lines[] = $i . '. ' . $names . ' (' . $code . ')';
                    $i++;
                }
                $list = 'Berikut daftar pendaftaran atas nama Bapak/Ibu:\n' . implode('\n', $lines);
            }

            $message = 'Halo Bpk/Ibu,\n\n'
                . 'Kami dari Panitia Natal GPdI Kopo Permai menginformasikan bahwa acara Perayaan Natal akan dilaksanakan pada Minggu, 20 Desember 2026 pukul 17.00 WIB.\n\n'
                . $list . '\n\n'
                . 'Mohon konfirmasi kehadiran Bapak/Ibu diwajibkan dengan membalas: *HADIR* atau *TIDAK HADIR*.\n\n'
                . 'Atas perhatian dan konfirmasi Bapak/Ibu, kami ucapkan terima kasih.\n'
                . 'Tuhan Yesus Memberkati';

            /* name = nama sapaan (plain), dipakai tool WA sebagai merge tag */
            $nameCol = $greet;
            $out .= '"'
                . str_replace('"', '""', $nameCol) . '","'
                . $phone . '","'
                . str_replace('"', '""', $message)
                . "\"\n";
        }

        return $out;
    }

    /* CSV name,phone,message,image — bagikan nomor kursi pendaftar.
       Pesan memuat kode pendaftaran + nomor kursi (kode sekunder A1..,G1..) per orang.
       Kolom image = link halaman gambar tiket /p/CODE/image (di-attach manual ke chat WA).
       1 no HP dengan >1 kode registrasi disatukan dalam 1 pesan. */
    private function _export_wa_seats_csv()
    {
        $this->load->model('Registration_Model');

        $rows = $this->db->query(
            "SELECT r.registrationid, r.phone, r.ref_code, r.floor, a.attendeeid, a.name, a.is_primary
             FROM act_xmas_registration r
             JOIN act_xmas_attendee a ON a.registrationid = r.registrationid AND a.status <> 2
             WHERE r.status <> 2 AND r.phone <> ''
             ORDER BY r.created_date ASC, r.registrationid ASC, a.is_primary DESC, a.attendeeid ASC"
        )->result();

        /* Nomor kursi per attendee (fallback per registrasi): kode sekunder per lantai */
        $seat_rows = $this->db->query(
            "SELECT s.registrationid, s.attendeeid, s.floor_id, s.seat_number
             FROM act_seating_seat s
             JOIN act_xmas_registration r ON r.registrationid = s.registrationid AND r.status <> 2
             WHERE s.registrationid > 0 AND s.attendeeid IS NOT NULL
             ORDER BY s.registrationid ASC, s.floor_id ASC, s.seat_number ASC"
        )->result();

        $sec_maps = [];
        $seat_by_att = [];   /* attendeeid => label kursi */
        $seats_by_reg = [];  /* registrationid => [label…] (fallback) */
        foreach ($seat_rows as $sr) {
            $fid = (int) $sr->floor_id;
            if (!isset($sec_maps[$fid])) {
                $sec_maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
            }
            $no = (int) $sr->seat_number;
            $label = $sec_maps[$fid][$no] ?? (string) $no;
            if ((int) $sr->attendeeid > 0) {
                $seat_by_att[(int) $sr->attendeeid] = $label;
            }
            $seats_by_reg[(int) $sr->registrationid][] = $label;
        }

        $byPhone = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            if ($phone === '') {
                continue;
            }
            if (!isset($byPhone[$phone])) {
                $byPhone[$phone] = ['greet' => '', 'regs' => []];
            }
            $rid = (int) $row->registrationid;
            if (!isset($byPhone[$phone]['regs'][$rid])) {
                $byPhone[$phone]['regs'][$rid] = [
                    'code' => trim((string) $row->ref_code),
                    'floor' => (int) $row->floor,
                    'people' => [],
                    'seats' => $seats_by_reg[$rid] ?? [],
                ];
            }
            $nm = trim((string) $row->name);
            if ($nm !== '') {
                $byPhone[$phone]['regs'][$rid]['people'][] = [
                    'name' => $nm,
                    'seat' => $seat_by_att[(int) $row->attendeeid] ?? '',
                ];
            }
            if ($byPhone[$phone]['greet'] === '' && (int) $row->is_primary === 1 && $nm !== '') {
                $byPhone[$phone]['greet'] = $nm;
            }
        }

        $out = "name,phone,message,image\n";
        foreach ($byPhone as $phone => $g) {
            $regs = $g['regs'];
            if (!$regs) {
                continue;
            }
            $greet = $g['greet'];
            if ($greet === '') {
                foreach ($regs as $r) {
                    if (!empty($r['people'][0]['name'])) {
                        $greet = $r['people'][0]['name'];
                        break;
                    }
                }
            }
            if ($greet === '') {
                $greet = 'Hadirin';
            }

            /* Daftar bernomor: "1. NAMA (KURSI)" per orang — kursi per attendee.
               1 orang saja tetap pakai format ringkas "Kode XXX — Nama / Nomor kursi". */
            $seat_lines = [];
            $total_people = 0;
            foreach ($regs as $r) {
                $total_people += count($r['people']);
                if ($r['code'] !== '') {
                    $seat_lines[] = $r['code'];
                }
            }

            if (count($regs) === 1 && $total_people <= 1) {
                $r = reset($regs);
                $code = $r['code'] !== '' ? $r['code'] : '-';
                $p = $r['people'][0] ?? null;
                $name = $p ? $p['name'] : '-';
                $seat = ($p && $p['seat'] !== '') ? $p['seat'] : 'belum ditentukan';
                $list = 'Kode *' . $code . '* — ' . $name . '\n'
                    . 'Nomor kursi: *' . $seat . '*';
            } else {
                $lines = [];
                $i = 1;
                foreach ($regs as $r) {
                    $code = $r['code'] !== '' ? $r['code'] : '-';
                    if (count($regs) > 1) {
                        $lines[] = 'Kode *' . $code . '*';
                    }
                    foreach ($r['people'] as $p) {
                        $seat = $p['seat'] !== '' ? $p['seat'] : 'belum ditentukan';
                        $lines[] = $i . '. ' . $p['name'] . ' (' . $seat . ')';
                        $i++;
                    }
                }
                $list = implode('\n', $lines);
            }

            /* Lantai (bold WA: *…*) — distinct dari semua kode di 1 no HP */
            $floors = [];
            foreach ($regs as $r) {
                if (!empty($r['floor'])) {
                    $floors[(int) $r['floor']] = true;
                }
            }
            ksort($floors);
            $floor_parts = [];
            foreach (array_keys($floors) as $fl) {
                $floor_parts[] = 'Lantai ' . $fl;
            }
            $floor_txt = $floor_parts ? implode(' & ', $floor_parts) : 'Lantai 1';
            $floor_bold = '*' . $floor_txt . '*';

            $message = 'Halo Bpk/Ibu ' . $greet . ',\n\n'
                . 'Kami dari Panitia Natal GPdI Kopo Permai menginformasikan nomor kursi Bapak/Ibu di ' . $floor_bold . ' untuk Perayaan Natal pada Minggu, 20 Desember 2026 pukul 17.00 WIB.\n\n'
                . $list . '\n\n'
                . 'Beberapa informasi untuk Bapak/Ibu:\n'
                . '- Open gate dimulai pukul 16.00 WIB. Bapak/Ibu dapat datang lebih awal agar lebih leluasa mempersiapkan diri.\n'
                . '- Mohon hadir tepat waktu agar dapat mengikuti seluruh rangkaian ibadah dan perayaan Natal bersama-sama.\n'
                . '- Setibanya di lobby, Bapak/Ibu tidak perlu khawatir mencari tempat duduk. Tim usher kami akan dengan senang hati membantu mengarahkan ke nomor kursi masing-masing.\n\n'
                . 'Kami sangat bersukacita dapat merayakan Natal bersama Bapak/Ibu sekeluarga. Sampai bertemu dalam perayaan Natal!\n\n'
                . 'Tuhan Yesus Memberkati';

            /* image = file PNG hasil capture (tickets/{CODE}.png) — SELALU production, di-attach manual ke chat WA */
            $imageCol = implode(' ', array_map(function ($code) {
                return 'https://natal.gpdikopopermai.my.id/tickets/' . rawurlencode($code) . '.png';
            }, $seat_lines));

            $out .= '"'
                . str_replace('"', '""', $greet) . '","'
                . $phone . '","'
                . str_replace('"', '""', $message) . '","'
                . $imageCol
                . "\"\n";
        }

        return $out;
    }

    public function data_printhead()
    {
        if (!$this->guard_menu_access(108, 'print')) {
            return;
        }

        $table = '<table border="0" width="970" class="tablerep">' . $this->print_header_row() . '</table>';

        $data['title'] = 'Rekap Data Pendaftaran Natal 2026';
        $data['table'] = $table;

        $this->load->view('act/act_common_head', $data);
    }

    private function print_header_row()
    {
        return '
			<tr>
                <td class="headertd" width="520"></td>
                <td class="headertd" width="150" style="text-align:right;">LANTAI 1</td>
                <td class="headertd" width="150" style="text-align:right;">LANTAI 2</td>
                <td class="headertd" width="150" style="text-align:right;">TOTAL</td>
            </tr>';
    }

    public function data_printhtml()
    {
        if (!$this->guard_menu_access(108, 'print')) {
            return;
        }

        $this->load->model('Dashboard_Model');
        $result = $this->Dashboard_Model->data_summary();
        if (empty($result['success'])) {
            show_error(isset($result['message']) ? $result['message'] : 'Gagal memuat rekap', 500);
            return;
        }
        $d = $result['data'];

        $f1 = null;
        $f2 = null;
        foreach (isset($d['floors']) ? $d['floors'] : [] as $f) {
            if ((int) $f['floor'] === 1) {
                $f1 = $f;
            }
            if ((int) $f['floor'] === 2) {
                $f2 = $f;
            }
        }
        $num = function ($f, $key) {
            return $f !== null && isset($f[$key]) ? (int) $f[$key] : 0;
        };
        $cap1 = $num($f1, 'capacity');
        $cap2 = $num($f2, 'capacity');
        $reg1 = $num($f1, 'registered');
        $reg2 = $num($f2, 'registered');
        $bkd1 = $num($f1, 'booked');
        $bkd2 = $num($f2, 'booked');
        $used1 = $reg1 + $bkd1;
        $used2 = $reg2 + $bkd2;
        $rem1 = $num($f1, 'remaining');
        $rem2 = $num($f2, 'remaining');

        $e = function ($v) {
            return strtoupper(htmlspecialchars($v, ENT_QUOTES, 'UTF-8'));
        };

        $totReg = $reg1 + $reg2;
        $conf1 = $num($f1, 'confirmed');
        $conf2 = $num($f2, 'confirmed');
        $totConf = $conf1 + $conf2;
        $pend1 = $num($f1, 'pending');
        $pend2 = $num($f2, 'pending');
        $totPend = $pend1 + $pend2;
        $totCap = $cap1 + $cap2;
        $totUsed = $used1 + $used2;
        $totRem = $rem1 + $rem2;

        $rows = '';
        $rows .= "<tr><td width='520' style='font-weight:bold;'>REGISTRATION</td><td width='150'></td><td width='150'></td><td width='150'></td></tr>";
        $rows .= "<tr><td width='520' style='padding-left:40px;'>JUMLAH PENDAFTAR</td>"
            . "<td width='150' style='text-align:right;'>{$reg1}</td>"
            . "<td width='150' style='text-align:right;'>{$reg2}</td>"
            . "<td width='150' style='text-align:right;'>{$totReg}</td></tr>";
        $rows .= "<tr><td width='520' style='padding-left:40px;'>SUDAH KONFIRMASI</td>"
            . "<td width='150' style='text-align:right;'>{$conf1}</td>"
            . "<td width='150' style='text-align:right;'>{$conf2}</td>"
            . "<td width='150' style='text-align:right;'>{$totConf}</td></tr>";
        $rows .= "<tr><td width='520' style='padding-left:40px;'>BELUM KONFIRMASI</td>"
            . "<td width='150' style='text-align:right;'>{$pend1}</td>"
            . "<td width='150' style='text-align:right;'>{$pend2}</td>"
            . "<td width='150' style='text-align:right;'>{$totPend}</td></tr>";

        $rows .= "<tr><td width='520' style='font-weight:bold;'>BOOKING &amp; INVITATION</td><td width='150'></td><td width='150'></td><td width='150'></td></tr>";
        $booking_list = isset($d['booking_list']) ? $d['booking_list'] : [];
        if (count($booking_list) === 0) {
            $rows .= "<tr><td width='520' style='padding-left:40px;color:#777;'>TIDAK ADA BOOKING AKTIF</td>"
                . "<td width='150' style='text-align:right;color:#777;'>-</td>"
                . "<td width='150' style='text-align:right;color:#777;'>-</td>"
                . "<td width='150' style='text-align:right;color:#777;'>-</td></tr>";
        } else {
            foreach ($booking_list as $b) {
                $is_f2 = (int) $b['floor'] === 2;
                $seats = (int) $b['seats'];
                $name = $e($b['name'] !== '' ? $b['name'] : '-');
                $c1 = $is_f2 ? '' : (string) $seats;
                $c2 = $is_f2 ? (string) $seats : '';
                $rows .= "<tr>
                    <td width='520' style='padding-left:40px;'>{$name}</td>
                    <td width='150' style='text-align:right;'>{$c1}</td>
                    <td width='150' style='text-align:right;'>{$c2}</td>
                    <td width='150' style='text-align:right;'>{$seats}</td>
                </tr>";
            }
        }

        $rows .= "<tr><td colspan='4' style='border-top:3px solid #343a40;padding:0;height:0;'></td></tr>";
        $rows .= "<tr style='font-weight:bold;'><td width='520'>TOTAL KURSI</td>"
            . "<td width='150' style='text-align:right;'>{$cap1}</td>"
            . "<td width='150' style='text-align:right;'>{$cap2}</td>"
            . "<td width='150' style='text-align:right;'>{$totCap}</td></tr>";
        $rows .= "<tr style='font-weight:bold;'><td width='520'>TOTAL TERISI</td>"
            . "<td width='150' style='text-align:right;'>{$used1}</td>"
            . "<td width='150' style='text-align:right;'>{$used2}</td>"
            . "<td width='150' style='text-align:right;'>{$totUsed}</td></tr>";
        $rows .= "<tr style='font-weight:bold;'><td width='520'>SISA KURSI</td>"
            . "<td width='150' style='text-align:right;'>{$rem1}</td>"
            . "<td width='150' style='text-align:right;'>{$rem2}</td>"
            . "<td width='150' style='text-align:right;'>{$totRem}</td></tr>";

        $table = '<table border="0" width="970" class="tablerep">' . $rows . '</table>';

        $output['title'] = 'Rekap Data Pendaftaran Natal 2026';
        $output['table'] = $table;
        $output['ex'] = 0;
        $output['filename'] = '';

        $this->load->view('act/common_print', $output);
    }
}
