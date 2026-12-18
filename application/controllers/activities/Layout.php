<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Layout extends CI_Controller
{
    private $_menuid = 133;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
        $this->load->model('Seating_Model');
        $this->load->model('LogAdmin_Model');
    }

    private function log_activity($action, $description = '')
    {
        $current_user = $this->Auth_Model->current_user();

        if (!$current_user) {
            return false;
        }

        $description = trim((string) $description);
        if (strlen($description) > 200) {
            $description = substr($description, 0, 197) . '...';
        }

        $result = $this->LogAdmin_Model->data_new([
            'mst_adminid' => $current_user->mst_adminid,
            'set_menuid' => $this->_menuid,
            'action' => strtoupper(trim((string) $action)),
            'description' => $description,
            'ip_address' => $this->input->ip_address(),
            'ua' => $this->session->userdata('user_agent') ?: '',
            'mac' => $this->session->userdata('mac_address') ?: ''
        ]);

        return isset($result['success']) ? (bool) $result['success'] : false;
    }

    private function format_seat_list($seats)
    {
        $nums = array_values(array_unique(array_filter(array_map('intval', (array) $seats))));
        sort($nums);
        if (!$nums) {
            return '';
        }
        $list = implode(',', $nums);
        if (strlen($list) > 80) {
            return count($nums) . ' seats';
        }
        return $list;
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

    private function json_response($success, $message, $data = null)
    {
        $payload = ['success' => (bool) $success, 'message' => (string) $message];
        if ($data !== null) {
            $payload['data'] = $data;
        }
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    private function current_admin_id()
    {
        $user = $this->Auth_Model->current_user();
        return $user ? (int) $user->mst_adminid : null;
    }

    private function post_array($key)
    {
        $v = $this->input->post($key);
        if (is_array($v)) {
            return $v;
        }
        $v = trim((string) $v);
        if ($v === '') {
            return [];
        }
        $j = json_decode($v, true);
        if (is_array($j)) {
            return $j;
        }
        return array_filter(array_map('trim', explode(',', $v)), 'strlen');
    }

    public function index()
    {
        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }

        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $this->load->view('activities/layout');
    }

    /* Monitor check-in read-only: denah sama dgn layout, warna = status check-in,
       auto-polling tiap 5 detik (tanpa refresh manual). */
    public function monitor()
    {
        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }

        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $this->load->view('activities/layout', ['monitor' => true]);
    }

    /* Peta seat yang sudah check-in (status=3) — utk polling monitor */
    public function data_checkin_map()
    {
        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $rows = $this->db->query(
            'SELECT s.floor_id, s.seat_number
             FROM act_seating_seat s
             JOIN act_xmas_attendee a ON a.attendeeid = s.attendeeid
             WHERE a.status = 3
             ORDER BY s.floor_id, s.seat_number'
        )->result_array();

        $data = [];
        foreach ($rows as $r) {
            $data[] = [(int) $r['floor_id'], (int) $r['seat_number']];
        }

        $this->json_response(true, 'OK', $data);
    }

    public function seat_search()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $q = $this->input->get('q');
        $res = $this->Seating_Model->search_registrations($q);
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_attendees()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $registrationid = $this->input->get('registrationid');
        $res = $this->Seating_Model->registration_attendees($registrationid);
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_assign()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'update')) {
            return;
        }

        $registrationid = $this->input->post('registrationid');
        $floor_id = $this->input->post('floor_id');
        $seats = $this->post_array('seats');

        $res = $this->Seating_Model->assign_seats(
            $registrationid,
            $this->post_array('attendees'),
            $seats,
            $floor_id,
            $this->current_admin_id()
        );
        if (!empty($res['success'])) {
            $reg = $this->db->select('ref_code')->where('registrationid', (int) $registrationid)->get('act_xmas_registration')->row();
            $ref = ($reg && $reg->ref_code) ? $reg->ref_code : ('#' . $registrationid);
            $this->log_activity('EDIT', 'Assign seats ' . $this->format_seat_list($seats) . ' → ' . $ref);
        }
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_release()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'update')) {
            return;
        }

        $floor_id = $this->input->post('floor_id');
        $registrationid = $this->input->post('registrationid');
        $seats = $this->post_array('seats');

        $res = $this->Seating_Model->release_seats(
            $floor_id,
            $seats,
            $registrationid !== null && $registrationid !== '' ? (int) $registrationid : null
        );
        if (!empty($res['success'])) {
            $reg = $this->db->select('ref_code')->where('registrationid', (int) $registrationid)->get('act_xmas_registration')->row();
            $ref = ($reg && $reg->ref_code) ? $reg->ref_code : ('#' . $registrationid);
            $this->log_activity('EDIT', 'Release seats ' . $this->format_seat_list($seats) . ' from ' . $ref);
        }
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_booking_search()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'view')) {
            return;
        }

        $q = $this->input->get('q');
        $res = $this->Seating_Model->search_bookings($q);
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_booking_assign()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'update')) {
            return;
        }

        $bookingid = $this->input->post('bookingid');
        $seats = $this->post_array('seats');
        $res = $this->Seating_Model->assign_booking_seats(
            $bookingid,
            $seats,
            $this->input->post('floor_id'),
            $this->current_admin_id()
        );
        if (!empty($res['success'])) {
            $this->log_activity('EDIT', 'Reserve seats ' . $this->format_seat_list($seats) . ' for booking #' . (int) $bookingid);
        }
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    public function seat_booking_release()
    {
        if (!$this->Auth_Model->current_user()) {
            $this->json_response(false, 'Unauthorized');
            return;
        }
        if (!$this->guard_menu_access(133, 'update')) {
            return;
        }

        $bookingid = $this->input->post('bookingid');
        $seats = $this->post_array('seats');
        $res = $this->Seating_Model->release_booking_seats(
            $this->input->post('floor_id'),
            $seats,
            $bookingid
        );
        if (!empty($res['success'])) {
            $this->log_activity('EDIT', 'Release booking seats ' . $this->format_seat_list($seats) . ' from booking #' . (int) $bookingid);
        }
        $this->json_response($res['success'], $res['message'], $res['data'] ?? null);
    }

    /* ===== Print daftar kursi terisi: No. Kursi / Nama / Kode Pendaftaran ===== */

    /* Filter print: type=all|registration|booking (+ tag utk booking), sort=seat|name */
    private function print_params()
    {
        $type = strtolower(trim((string) $this->input->get('type')));
        if (!in_array($type, ['all', 'registration', 'booking'], true)) {
            $type = 'all';
        }
        $tag = trim((string) $this->input->get('tag'));
        if ($type !== 'booking') {
            $tag = '';
        }
        $sort = strtolower(trim((string) $this->input->get('sort')));
        if (!in_array($sort, ['seat', 'name'], true)) {
            $sort = 'seat';
        }
        return ['type' => $type, 'tag' => $tag, 'sort' => $sort];
    }

    private function print_title($params = null)
    {
        $params = $params ?: $this->print_params();
        $base = 'Daftar Nomor Kursi Terisi';
        if ($params['type'] === 'registration') {
            $base .= ' — Registration';
        } elseif ($params['type'] === 'booking') {
            $base .= ' — Booking' . ($params['tag'] !== '' ? ' (' . $params['tag'] . ')' : '');
        }
        if (($params['sort'] ?? 'seat') === 'name') {
            $base .= ' (A-Z Name)';
        }
        return $base;
    }

    /* Header 2 kolom (2×4 kolom + spacer 24) — lebar total 970, sejajar dgn .cols di body.
       Tiap sisi: No.(40) + No. Kursi(90) + Nama(243) + Kode(100) = 473; 473×2 + 24 = 970 */
    /* Header 2 kolom (2×4 kolom + spacer 24) — lebar total 970, sejajar dgn .cols di body.
       Tiap sisi: No.(40) + No. Kursi(90) + Nama(243) + Kode(100) = 473; 473×2 + 24 = 970 */
    private function print_header_row()
    {
        $side = '
                <td class="headertd" width="40" valign="middle" style="vertical-align: middle;">No.</td>
                <td class="headertd" width="60" valign="middle" style="vertical-align: middle;">No.<br>Kursi</td>
                <td class="headertd" width="273" valign="middle" style="vertical-align: middle;">Nama</td>
                <td class="headertd" width="100" valign="middle" style="vertical-align: middle;">Kode Pendaftaran</td>';

        return '
		<tr>' . $side . '
                <td width="24"></td>' . $side . '
            </tr>';
    }

    private function print_code_cell($code_raw)
    {
        $code = trim((string) $code_raw);
        if ($code === '') {
            return '-';
        }
        return '<span class="print-code">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    private function print_name($value)
    {
        $name = preg_replace('/\s+/', ' ', trim((string) $value));
        if ($name === '') {
            return '-';
        }

        $name = function_exists('mb_strtoupper')
            ? mb_strtoupper($name, 'UTF-8')
            : strtoupper($name);

        // Normalisasi spasi di dalam kurung angka, misal "( 2 )" -> "(2)"
        $name = preg_replace('/\(\s*(\d+)\s*\)/', '($1)', $name);

        $words = explode(' ', $name);
        if (count($words) > 2) {
            $result = [$words[0], $words[1]];
            for ($i = 2; $i < count($words); $i++) {
                if (preg_match('/^\(\d+\)$/', $words[$i])) {
                    $result[] = $words[$i];
                } else {
                    $result[] = function_exists('mb_substr')
                        ? mb_substr($words[$i], 0, 1, 'UTF-8')
                        : substr($words[$i], 0, 1);
                }
            }
            $name = implode(' ', $result);
        }

        return htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    }

    /* Kursi terisi = attendee non-cancelled (status<>2) atau booking.
       Nomor kursi = kode sekunder (A1.., G1.. — unik antar lantai), fallback nomor utama.
       Urut per group sekunder: huruf (A..J) dulu, lalu nomor naik — A bersein, dst.
       Grup = registrasi multi-kursi / booking multi-kursi.
       $params: type=all|registration|booking, tag (filter booking) */
    private function print_occupied_rows($params)
    {
        $this->load->model('Registration_Model');

        $q = $this->db->query(
            'SELECT s.floor_id, s.seat_number, s.registrationid, s.bookingid,
                    a.status AS attendee_status, a.name AS attendee_name,
                    r.ref_code, b.name AS booking_name, b.tag AS booking_tag
             FROM act_seating_seat s
             LEFT JOIN act_xmas_attendee a ON a.attendeeid = s.attendeeid
             LEFT JOIN act_xmas_registration r ON r.registrationid = s.registrationid
             LEFT JOIN act_xmas_booking b ON b.bookingid = s.bookingid
             ORDER BY s.floor_id, s.seat_number'
        );

        $rows = [];
        foreach ($q->result_array() as $sr) {
            $att_ok = $sr['attendee_status'] !== null && (int) $sr['attendee_status'] !== 2;
            $bid = (int) ($sr['bookingid'] ?? 0);
            if (!$att_ok && $bid <= 0) {
                continue;
            }

            /* Filter kategori */
            if ($params['type'] === 'registration' && !$att_ok) {
                continue;
            }
            if ($params['type'] === 'booking') {
                if ($att_ok || $bid <= 0) {
                    continue;
                }
                if ($params['tag'] !== '' && trim((string) ($sr['booking_tag'] ?? '')) !== $params['tag']) {
                    continue;
                }
            }

            $sr['_att_ok'] = $att_ok;
            $sr['_group'] = $att_ok
                ? ((int) ($sr['registrationid'] ?? 0) > 0 ? 'R' . (int) $sr['registrationid'] : '')
                : 'B' . $bid;
            $rows[] = $sr;
        }

        /* Label kursi = kode sekunder per lantai (A1.., G1..); fallback nomor utama */
        $sec_maps = [];
        foreach ($rows as &$sr) {
            $fid = (int) $sr['floor_id'];
            if (!isset($sec_maps[$fid])) {
                $sec_maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
            }
            $seat_no = (int) $sr['seat_number'];
            $code = $sec_maps[$fid][$seat_no] ?? null;
            if ($code !== null) {
                $sr['_label'] = $code;
                $sr['_letter'] = substr($code, 0, 1);
                $sr['_num'] = (int) substr($code, 1);
            } else {
                $sr['_label'] = (string) $seat_no;
                $sr['_letter'] = 'Z';
                $sr['_num'] = $seat_no;
            }
        }
        unset($sr);

        /* Urut: sort=seat (default) per group sekunder — huruf (A..J) dulu lalu nomor naik;
           sort=name — nama pendaftar/booking ASC */
        if (($params['sort'] ?? 'seat') === 'name') {
            usort($rows, function ($a, $b) {
                $na = $a['_att_ok']
                    ? trim((string) $a['attendee_name'])
                    : trim((string) $a['booking_name']);
                $nb = $b['_att_ok']
                    ? trim((string) $b['attendee_name'])
                    : trim((string) $b['booking_name']);
                $c = strcasecmp($na, $nb);
                if ($c !== 0) {
                    return $c;
                }
                /* tie-break stabil: kode sekunder lalu seat_number */
                $c = strcmp($a['_letter'], $b['_letter']);
                return $c !== 0 ? $c : ($a['_num'] <=> $b['_num']);
            });
        } else {
            usort($rows, function ($a, $b) {
                if ($a['_letter'] !== $b['_letter']) {
                    return strcmp($a['_letter'], $b['_letter']);
                }
                return $a['_num'] <=> $b['_num'];
            });
        }

        /* Jumlah kursi per grup — parent baru di-bold kalau grup >1 kursi (sama dgn print Group) */
        $counts = [];
        foreach ($rows as $sr) {
            if ($sr['_group'] !== '') {
                $counts[$sr['_group']] = ($counts[$sr['_group']] ?? 0) + 1;
            }
        }

        return [$rows, $counts];
    }

    public function data_print()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $params = $this->print_params();
        $qs = '?type=' . urlencode($params['type'])
            . ($params['type'] === 'booking' && $params['tag'] !== '' ? '&tag=' . urlencode($params['tag']) : '')
            . '&sort=' . urlencode($params['sort']);

        $this->log_activity('PRINT', 'Print daftar kursi terisi' . ($params['type'] !== 'all' ? ' [' . $params['type'] . ($params['tag'] !== '' ? ':' . $params['tag'] : '') . ']' : '') . ' (sort=' . $params['sort'] . ')');

        $pages = site_url('activities/layout/data_printhtml') . $qs;
        $head = site_url('activities/layout/data_printhead') . $qs;
        $current_user = $this->Auth_Model->current_user();
        $username = $current_user ? $current_user->username : 'Unknown';
        /* top 26mm: header 2 baris (judul + header kolom 2 sisi) lebih tinggi dari print lain */
        topdf($pages, $head, 26, 0, 0, 0, $username);
    }

    public function data_printhead()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $params = $this->print_params();
        $table = '<table border="0" width="970" class="tablerep">' . $this->print_header_row() . '</table>';

        $data['title'] = $this->print_title($params);
        $data['table'] = $table;

        $this->load->view('act/act_common_head', $data);
    }

    public function data_printhtml($filename = '', $ex = 0)
    {
        $subperm = ((int) $ex === 1) ? 'export' : 'print';
        if (!$this->guard_menu_access($this->_menuid, $subperm)) {
            return;
        }

        if ((int) $ex === 1) {
            $this->log_activity('EXPORT', 'Export daftar kursi terisi');
        }

        $params = $this->print_params();
        list($rows, $counts) = $this->print_occupied_rows($params);

        // Bagi per 80 row (1 halaman = 40 kolom kiri + 40 kolom kanan)
        $pages = array_chunk($rows, 80);
        $total_pages = count($pages);

        $inner = '';
        $no = 1;

        $render_column = function ($chunk) use (&$no, $counts) {
            $html = '';
            $seen = [];

            foreach ($chunk as $sr) {
                $seat_cell = htmlspecialchars($sr['_label'], ENT_QUOTES, 'UTF-8');

                $group = $sr['_group'];
                $is_child = ($group !== '' && isset($seen[$group]));

                if ($group !== '') {
                    $seen[$group] = true;
                }

                $indent = $is_child ? " style='padding-left:24px'" : '';

                if (!empty($sr['_att_ok'])) {
                    $name = $this->print_name($sr['attendee_name']);

                    if (!$is_child && ($counts[$group] ?? 0) > 1) {
                        $name = '<strong>' . $name . '</strong>';
                    }

                    $code = $this->print_code_cell($sr['ref_code']);
                } else {
                    $bn = trim((string) $sr['booking_name']);
                    $name = htmlspecialchars($bn !== '' ? $bn : '-', ENT_QUOTES, 'UTF-8');

                    if (!$is_child && ($counts[$group] ?? 0) > 1) {
                        $name = '<strong>' . $name . '</strong>';
                    }

                    $code = '-';
                }

                $html .= "
                <div class='r'>
                    <div class='c n'>{$no}</div>
                    <div class='c k'>{$seat_cell}</div>
                    <div class='c nm'{$indent}>{$name}</div>
                    <div class='c g'>{$code}</div>
                </div>";

                $no++;
            }

            return $html;
        };

        foreach ($pages as $p_idx => $page_rows) {
            /* Halaman <40 baris: split rata 2 kolom (ceil kiri) supaya imbang —
               sisa 40 ke atas tetap 40 + sisanya */
            $n = count($page_rows);
            if ($n > 0 && $n < 40) {
                $half = (int) ceil($n / 2);
                $cols = [array_slice($page_rows, 0, $half), array_slice($page_rows, $half)];
            } else {
                $cols = array_chunk($page_rows, 40);
            }
            $left_html = $render_column($cols[0] ?? []);
            $right_html = $render_column($cols[1] ?? []);
            $break_style = ($p_idx < $total_pages - 1) ? ' style="page-break-after: always;"' : '';

            $inner .= '
            <table class="page-grid" width="970" cellspacing="0" cellpadding="0"' . $break_style . '>
                <tr>
                    <td class="print-column" width="473" valign="top">' . $left_html . '</td>
                    <td width="24"></td>
                    <td class="print-column" width="473" valign="top">' . $right_html . '</td>
                </tr>
            </table>';
        }

        $table = '
    <style>
        .cols {
            width: 970px;
            font-family: "Segoe UI", Calibri, Arial, Helvetica, sans-serif;
            font-size: 11pt;
            color: #1a1a1a;
        }

        .page-grid {
            width: 970px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .print-column {
            width: 473px;
            vertical-align: top;
        }

        .cols .r {
            display: table;
            table-layout: fixed;
            width: 100%;
            page-break-inside: avoid;
        }

        .cols .r:nth-child(even) {
            background: #f4f7f4;
        }

        .cols .c {
            display: table-cell;
            padding: 4px 6px;
            border-bottom: 1px solid #e2e6e2;
            vertical-align: top;
            overflow: hidden;
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
        }

        /* Disamakan dgn print_header_row(): 40 + 90 + 243 + 100 = 473 */
        /* Total: 40 + 60 + 273 + 100 = 473 */
        .cols .n {
            width: 40px;
            white-space: nowrap;
        }

        .cols .k {
            width: 60px;
            white-space: nowrap;
        }

        .cols .nm {
            width: 273px;
            word-wrap: break-word;
        }

        .cols .g {
            width: 100px;
            white-space: nowrap;
        }
    </style>

    <div class="cols">' . $inner . '</div>';

        $output['title'] = $this->print_title($params);
        $output['table'] = $table;
        $output['ex'] = $ex;
        $output['filename'] = $filename;

        $this->load->view('act/common_print', $output);
    }
}
