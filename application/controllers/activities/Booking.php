<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Booking extends CI_Controller
{
    private $_menuid = 135;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
        $this->load->model('Booking_Model');
        $this->load->model('Registration_Model');
        $this->load->model('LogAdmin_Model');

        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }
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

    private function respond(array $response)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }

    private function guard_menu_access($subperm = null)
    {
        $result = $this->Setmenu_Model->check_menu($this->_menuid, $subperm);

        if (!$result['success'] || !$result['allowed']) {
            show_404();
            return false;
        }

        return true;
    }

    public function index()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $this->load->view('activities/booking');
    }

    public function data_list()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }
        $page = $this->input->post('page', true) ?: $this->input->get('page', true) ?: 1;
        $per_page = $this->input->post('per_page', true) ?: $this->input->get('per_page', true) ?: 50;
        $search = $this->input->post('search', true) ?: $this->input->get('search', true) ?: '';
        $floor = $this->input->post('floor', true) ?: $this->input->get('floor', true) ?: '';
        /* Default Active (0); '' = all */
        $status = $this->input->post('status', true);
        if ($status === null || $status === false || $status === '') {
            $status = $this->input->get('status', true);
        }
        if ($status === null || $status === false || $status === '') {
            $status = '0';
        }
        if (!in_array((string) $status, ['0', '1'], true)) {
            $status = '0';
        }
        $tag = $this->input->post('tag', true) ?: $this->input->get('tag', true) ?: '';
        $sort_by = $this->input->post('sort_by', true) ?: $this->input->get('sort_by', true) ?: 'tag';
        $sort_order = $this->input->post('sort_order', true) ?: $this->input->get('sort_order', true) ?: 'asc';

        $result = $this->Booking_Model->data_list($page, $per_page, $search, $floor, (string) $status, (string) $tag, (string) $sort_by, (string) $sort_order);
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination']
        ]);
    }

    /* Daftar tag unik untuk filter */
    public function data_tags()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }
        $this->respond($this->Booking_Model->data_tags());
    }

    public function data_stats()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $result = $this->Registration_Model->data_stats();
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data']
        ]);
    }

    public function data_new()
    {
        if (!$this->guard_menu_access('new')) {
            return;
        }

        $this->load->library('form_validation');
        $this->form_validation->set_rules($this->Booking_Model->rules('create'));

        if ($this->form_validation->run() == FALSE) {
            $this->respond(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $input = [
            'name' => $this->input->post('name', true),
            'phone' => $this->input->post('phone', true),
            'floor' => $this->input->post('floor', true),
            'seats' => $this->input->post('seats', true),
            'type' => $this->input->post('type', true),
            'max_responses' => $this->input->post('max_responses', true),
            'keterangan' => $this->input->post('keterangan', true),
            'tag' => $this->input->post('tag', true),
            'status' => $this->input->post('status', true)
        ];

        $result = $this->Booking_Model->data_new($input);
        if (!empty($result['success'])) {
            $this->log_activity('NEW', 'Create booking ' . ($input['name'] ?? '')
                . ' (Floor ' . ($input['floor'] ?? '?') . ', ' . ($input['seats'] ?? '?') . ' seats)');
        }
        $this->respond($result);
    }

    public function data_edit()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $id = $this->input->post('id', true);

        if (!$id) {
            $this->respond(['success' => false, 'message' => 'Booking ID is required']);
            return;
        }

        $result = $this->Booking_Model->data_edit($id);
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => isset($result['data']) ? $result['data'] : null
        ]);
    }

    public function data_update()
    {
        if (!$this->guard_menu_access('update')) {
            return;
        }

        $this->load->library('form_validation');
        $this->form_validation->set_rules($this->Booking_Model->rules('update'));

        if ($this->form_validation->run() == FALSE) {
            $this->respond(['success' => false, 'message' => validation_errors()]);
            return;
        }

        $id = $this->input->post('id', true);
        if (!$id) {
            $this->respond(['success' => false, 'message' => 'Booking ID is required']);
            return;
        }

        $input = [
            'name' => $this->input->post('name', true),
            'phone' => $this->input->post('phone', true),
            'floor' => $this->input->post('floor', true),
            'seats' => $this->input->post('seats', true),
            'type' => $this->input->post('type', true),
            'max_responses' => $this->input->post('max_responses', true),
            'keterangan' => $this->input->post('keterangan', true),
            'tag' => $this->input->post('tag', true),
            'status' => $this->input->post('status', true)
        ];

        $result = $this->Booking_Model->data_update($id, $input);
        if (!empty($result['success'])) {
            $this->log_activity('EDIT', 'Update booking #' . $id . ' ' . ($input['name'] ?? ''));
        }
        $this->respond($result);
    }

    public function data_delete()
    {
        if (!$this->guard_menu_access('delete')) {
            return;
        }

        $id = $this->input->post('id', true);

        if (!$id) {
            $this->respond(['success' => false, 'message' => 'Booking ID is required']);
            return;
        }

        $item = $this->db->get_where('act_xmas_booking', ['bookingid' => (int) $id])->row();
        $label = $item ? trim($item->name . ($item->keterangan ? ' / ' . $item->keterangan : '')) : ('#' . $id);

        $result = $this->Booking_Model->data_delete($id);
        if (!empty($result['success'])) {
            $this->log_activity('DELETE', 'Delete booking #' . $id . ' ' . $label);
        }
        $this->respond($result);
    }

    public function data_bulk_status()
    {
        if (!$this->guard_menu_access('update')) {
            return;
        }

        $ids = $this->input->post('ids');
        if (is_string($ids)) {
            $ids = json_decode($ids, true) ?: [];
        }
        if (!is_array($ids)) {
            $ids = [];
        }

        $status = $this->input->post('status', true);
        if ($status === '' || $status === null || !in_array((string) $status, ['0', '1'], true)) {
            $this->respond(['success' => false, 'message' => 'Status must be 0 (Active) or 1 (Cancelled).']);
            return;
        }

        $result = $this->Booking_Model->data_bulk_status($ids, (int) $status);
        if (!empty($result['success'])) {
            $label = ((int) $status === 1) ? 'cancel' : 'activate';
            $n = count($ids);
            $this->log_activity('EDIT', 'Bulk ' . $label . ' ' . $n . ' booking(s)');
        }
        $this->respond($result);
    }

    /* Daftar response undangan (konfirmasi kehadiran) untuk 1 booking */
    public function data_responses()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $id = (int) $this->input->post('id', true);
        if ($id <= 0) {
            $this->respond(['success' => false, 'message' => 'Booking ID is required.']);
            return;
        }

        $result = $this->Booking_Model->data_edit($id);
        if (!$result['success']) {
            $this->respond($result);
            return;
        }

        $booking = $result['data'];
        $type = isset($booking->type) && $booking->type === 'public' ? 'public' : 'private';
        $max_responses = $type === 'public' ? max(1, (int) ($booking->max_responses ?? 1)) : 1;
        $responses = $this->Booking_Model->responses($id);

        /* Legacy private: confirmed_count tanpa baris response */
        if ($type === 'private' && !$responses && $booking->confirmed_count !== null) {
            $responses = [(object) [
                'responseid' => 0,
                'name' => null,
                'phone' => $booking->phone,
                'seats' => (int) $booking->confirmed_count,
                'created_date' => $booking->confirmed_date
            ]];
        }

        /* Daftar kursi fisik (kode sekunder A1/B2… — fallback nomor utama) */
        $seat_rows = $this->db->query(
            'SELECT seat_number FROM act_seating_seat
             WHERE bookingid = ?
             ORDER BY floor_id, seat_number',
            [$id]
        )->result();
        $sec_map = $this->Registration_Model->seat_sec_map((int) $booking->floor);
        $seats_list = [];
        foreach ($seat_rows as $sr) {
            $sn = (int) $sr->seat_number;
            $seats_list[] = isset($sec_map[$sn]) ? $sec_map[$sn] : (string) $sn;
        }

        $this->respond([
            'success' => true,
            'message' => 'Responses retrieved successfully',
            'data' => [
                'bookingid' => (int) $booking->bookingid,
                'name' => $booking->name,
                'floor' => (int) $booking->floor,
                'seats' => (int) $booking->seats,
                'type' => $type,
                'max_responses' => $max_responses,
                'status' => (int) $booking->status,
                'seats_list' => $seats_list,
                'responses' => $responses
            ]
        ]);
    }

    /* Hapus 1 baris attendance */
    public function data_delete_response()
    {
        if (!$this->guard_menu_access('update')) {
            return;
        }
        $responseid = (int) $this->input->post('responseid', true);
        $bookingid = (int) $this->input->post('bookingid', true);
        $result = $this->Booking_Model->delete_response($responseid, $bookingid);
        if (!empty($result['success'])) {
            $this->log_activity('DELETE', 'Remove attendance entry booking #' . $bookingid);
        }
        $this->respond($result);
    }

    /* Kosongkan semua attendance 1 booking */
    public function data_clear_responses()
    {
        if (!$this->guard_menu_access('update')) {
            return;
        }
        $bookingid = (int) $this->input->post('bookingid', true);
        $item = $this->db->get_where('act_xmas_booking', ['bookingid' => $bookingid])->row();
        $name = $item ? $item->name : '';
        $result = $this->Booking_Model->clear_responses($bookingid);
        if (!empty($result['success'])) {
            $this->log_activity('DELETE', 'Clear attendance booking #' . $bookingid . ' ' . $name);
        }
        $this->respond($result);
    }

    /* ===== Print / Export (pola sama dengan Registration) ===== */

    private function print_params()
    {
        $search = $this->input->get('search', true);
        $floor = $this->input->get('floor', true);
        $status = $this->input->get('status', true);
        $tag = $this->input->get('tag', true);
        $sort_by = $this->input->get('sort_by', true);
        $sort_order = $this->input->get('sort_order', true);

        return [
            'search' => $search === null ? '' : $search,
            'floor' => $floor === null ? '' : $floor,
            'status' => $status === null ? '' : (string) $status,
            'tag' => $tag === null ? '' : $tag,
            'sort_by' => ($sort_by === null || $sort_by === '') ? 'tag' : $sort_by,
            'sort_order' => ($sort_order === null || $sort_order === '') ? 'asc' : $sort_order,
        ];
    }

    private function print_query_string(array $params)
    {
        $parts = [];
        foreach (['search', 'floor', 'status', 'tag', 'sort_by', 'sort_order'] as $k) {
            if ($params[$k] !== '') {
                $parts[] = $k . '=' . urlencode($params[$k]);
            }
        }
        return implode('&', $parts);
    }

    private function print_title()
    {
        $floor = $this->input->get('floor', true);
        if ($floor === '1' || $floor === '2') {
            return 'Daftar Booking & Invitation - Lantai ' . $floor;
        }
        return 'Daftar Booking & Invitation';
    }

    /* Header kolom print. Total lebar 970. */
    private function print_header_row()
    {
        return '
			<tr>
                <td class="headertd" width="50">No.</td>
                <td class="headertd" width="90">Lantai</td>
                <td class="headertd" width="80">Kursi</td>
                <td class="headertd" width="550">Name</td>
                <td class="headertd" width="200">Tag</td>
            </tr>';
    }

    private function format_print_date($value)
    {
        if (empty($value)) {
            return '-';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return '-';
        }
        $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $m = (int) date('n', $ts);
        return date('d', $ts) . ' ' . $months[$m] . ' ' . date('Y', $ts) . ' · ' . date('H:i', $ts);
    }

    public function data_print()
    {
        if (!$this->guard_menu_access('print')) {
            return;
        }

        $params = $this->print_params();
        $this->log_activity('PRINT', 'Print booking' . ($params['floor'] !== '' ? ' Floor ' . $params['floor'] : ''));
        $query_string = $this->print_query_string($params);

        $pages = site_url('activities/booking/data_printhtml' . (!empty($query_string) ? '?' . $query_string : ''));
        $head = site_url('activities/booking/data_printhead' . (!empty($query_string) ? '?' . $query_string : ''));
        $current_user = $this->Auth_Model->current_user();
        $username = $current_user ? $current_user->username : 'Unknown';
        topdf($pages, $head, 20, 0, 0, 0, $username);
    }

    public function data_printhead()
    {
        if (!$this->guard_menu_access('print')) {
            return;
        }

        $table = '<table border="0" width="970" class="tablerep">' . $this->print_header_row() . '</table>';

        $data['title'] = $this->print_title();
        $data['table'] = $table;

        $this->load->view('act/act_common_head', $data);
    }

    public function data_printhtml($filename = '', $ex = 0)
    {
        $subperm = ((int) $ex === 1) ? 'export' : 'print';
        if (!$this->guard_menu_access($subperm)) {
            return;
        }

        $params = $this->print_params();
        $result = $this->Booking_Model->data_list_print(
            $params['search'],
            $params['floor'],
            $params['status'],
            $params['tag'],
            $params['sort_by'],
            $params['sort_order']
        );

        if (!$result['success']) {
            show_error($result['message']);
            return;
        }

        if ((int) $ex === 1) {
            $this->log_activity('EXPORT', 'Export booking' . ($params['floor'] !== '' ? ' Floor ' . $params['floor'] : ''));
        }

        $rows = isset($result['data']) ? $result['data'] : [];
        $table = '<table border="0" width="970" class="tablerep">';

        if ((int) $ex === 1) {
            $table .= $this->print_header_row();
        }

        $e = function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };

        $no = 1;
        foreach ($rows as $row) {
            $floor = isset($row->floor) ? ((int) $row->floor === 2 ? 'Lantai 2' : 'Lantai 1') : '-';
            $seats = (int) $row->seats;
            $has_type = isset($row->type) && $row->type === 'public';
            $maxr = isset($row->max_responses) ? (int) $row->max_responses : 0;
            if ($has_type && $maxr > 0) {
                $seats = $seats . ' × ' . $maxr . ' = ' . ((int) $row->seats * $maxr);
            }
            $name = $e($row->name);
            $tag = $e($row->tag !== null && $row->tag !== '' ? $row->tag : '-');

            $table .= "
            <tr valign='top'>
                <td class='text' width='50'>{$no}</td>
                <td class='text' width='90'>{$floor}</td>
                <td class='text' width='80'>{$seats}</td>
                <td class='text' width='550'>{$name}</td>
                <td class='text' width='200'>{$tag}</td>
            </tr>";
            $no++;
        }

        $table .= '</table>';

        $output['title'] = $this->print_title();
        $output['table'] = $table;
        $output['ex'] = (int) $ex;
        $output['filename'] = $filename;

        $this->load->view('act/common_print', $output);
    }
}
