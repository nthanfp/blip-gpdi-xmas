<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Registration extends CI_Controller
{
    private $_menuid = 120;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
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
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $this->load->view('activities/registration');
    }

    public function data_list()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $page = $this->input->post('page', true) ?: $this->input->get('page', true) ?: 1;
        $per_page = $this->input->post('per_page', true) ?: $this->input->get('per_page', true) ?: 25;
        $search = $this->input->post('search', true) ?: $this->input->get('search', true) ?: '';
        $floor = $this->input->post('floor', true) ?: $this->input->get('floor', true) ?: '';
        $status = $this->input->post('status', true);
        if ($status === null || $status === false) {
            $status = $this->input->get('status', true);
        }
        if ($status === null || $status === false) {
            $status = '';
        }
        $sort_by = $this->input->post('sort_by', true) ?: $this->input->get('sort_by', true) ?: 'date';
        $sort_order = $this->input->post('sort_order', true) ?: $this->input->get('sort_order', true) ?: 'desc';

        $result = $this->Registration_Model->data_list($page, $per_page, $search, $floor, $status, $sort_by, $sort_order);
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination']
        ]);
    }

    public function data_stats()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $this->respond($this->Registration_Model->data_stats());
    }

    public function data_list_people()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $page = $this->input->post('page', true) ?: $this->input->get('page', true) ?: 1;
        $per_page = $this->input->post('per_page', true) ?: $this->input->get('per_page', true) ?: 25;
        $search = $this->input->post('search', true) ?: $this->input->get('search', true) ?: '';
        $floor = $this->input->post('floor', true) ?: $this->input->get('floor', true) ?: '';
        $status = $this->input->post('status', true);
        if ($status === null || $status === false) {
            $status = $this->input->get('status', true);
        }
        if ($status === null || $status === false) {
            $status = '';
        }
        $age_min = $this->input->post('age_min', true) ?: $this->input->get('age_min', true) ?: '';
        $age_max = $this->input->post('age_max', true) ?: $this->input->get('age_max', true) ?: '';
        $sort_by = $this->input->post('sort_by', true) ?: $this->input->get('sort_by', true) ?: 'date';
        $sort_order = $this->input->post('sort_order', true) ?: $this->input->get('sort_order', true) ?: 'desc';

        $result = $this->Registration_Model->data_list_people($page, $per_page, $search, $floor, $status, $sort_by, $sort_order, $age_min, $age_max);
        $this->respond($result);
    }

    public function data_list_duplicates()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $page = $this->input->post('page', true) ?: $this->input->get('page', true) ?: 1;
        $per_page = $this->input->post('per_page', true) ?: $this->input->get('per_page', true) ?: 25;
        $search = $this->input->post('search', true) ?: $this->input->get('search', true) ?: '';
        $floor = $this->input->post('floor', true) ?: $this->input->get('floor', true) ?: '';
        $status = $this->input->post('status', true);
        if ($status === null || $status === false) {
            $status = $this->input->get('status', true);
        }
        if ($status === null || $status === false) {
            $status = '';
        }
        $sort_by = $this->input->post('sort_by', true) ?: $this->input->get('sort_by', true) ?: 'phone';
        $sort_order = $this->input->post('sort_order', true) ?: $this->input->get('sort_order', true) ?: 'asc';

        $result = $this->Registration_Model->data_list_duplicates($page, $per_page, $search, $floor, $status, $sort_by, $sort_order);
        $this->respond($result);
    }

    public function data_detail()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }

        $id = $this->input->post('id', true) ?: $this->input->get('id', true);
        $this->respond($this->Registration_Model->data_detail($id));
    }

    public function data_status()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $id = $this->input->post('id', true);
        $status = $this->input->post('status', true);
        $attendees = $this->input->post('attendees', true);

        if ($id === null || $id === '' || $status === null || $status === '') {
            $this->respond(['success' => false, 'message' => 'ID and status are required']);
            return;
        }

        if (!is_array($attendees)) {
            $attendees = [];
        }

        $result = $this->Registration_Model->data_status($id, $status, $attendees);
        if (!empty($result['success'])) {
            $ref_row = $this->db->select('ref_code')->where('registrationid', (int) $id)->get('act_xmas_registration')->row();
            $ref = ($ref_row && $ref_row->ref_code) ? $ref_row->ref_code : ('#' . $id);
            $label = ((int) $status === 1) ? 'confirmed' : 'cancelled';
            $count = 0;
            foreach ((array) $attendees as $aid) {
                if ((int) $aid > 0) {
                    $count++;
                }
            }
            $this->log_activity('EDIT', 'Mark ' . $count . ' attendee(s) as ' . $label . ' (reg ' . $ref . ')');
        }
        $this->respond($result);
    }

    public function data_delete()
    {
        if (!$this->guard_menu_access($this->_menuid, 'delete')) {
            return;
        }

        $id = $this->input->post('id', true);

        if (!$id) {
            $this->respond(['success' => false, 'message' => 'Registration ID is required']);
            return;
        }

        $ref_row = $this->db->select('ref_code')->where('registrationid', (int) $id)->get('act_xmas_registration')->row();
        $ref = ($ref_row && $ref_row->ref_code) ? $ref_row->ref_code : ('#' . $id);

        $result = $this->Registration_Model->data_delete($id);
        if (!empty($result['success'])) {
            $this->log_activity('DELETE', 'Delete registration ' . $ref);
        }
        $this->respond($result);
    }

    public function data_delete_attendee()
    {
        if (!$this->guard_menu_access($this->_menuid, 'delete')) {
            return;
        }

        $id = $this->input->post('id', true);

        if (!$id) {
            $this->respond(['success' => false, 'message' => 'Attendee ID is required']);
            return;
        }

        $att = $this->db->query(
            'SELECT a.name, r.ref_code FROM act_xmas_attendee a
             LEFT JOIN act_xmas_registration r ON r.registrationid = a.registrationid
             WHERE a.attendeeid = ? LIMIT 1',
            [(int) $id]
        )->row();
        $name = $att && $att->name ? $att->name : ('#' . $id);
        $ref = ($att && $att->ref_code) ? $att->ref_code : '';

        $result = $this->Registration_Model->data_delete_attendee($id);
        if (!empty($result['success'])) {
            $this->log_activity('DELETE', 'Delete attendee ' . $name . ($ref ? ' (reg ' . $ref . ')' : ''));
        }
        $this->respond($result);
    }

    public function data_add_attendee()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $reg_id = $this->input->post('registrationid', true);
        $name = $this->input->post('name', true);
        $age = $this->input->post('age', true);

        if ($reg_id === null || $reg_id === '') {
            $this->respond(['success' => false, 'message' => 'Registration ID is required']);
            return;
        }

        $result = $this->Registration_Model->data_add_attendee($reg_id, $name, $age);
        if (!empty($result['success'])) {
            $ref_row = $this->db->select('ref_code')->where('registrationid', (int) $reg_id)->get('act_xmas_registration')->row();
            $ref = ($ref_row && $ref_row->ref_code) ? $ref_row->ref_code : ('#' . $reg_id);
            $this->log_activity('NEW', 'Add attendee ' . trim((string) $name) . ' (reg ' . $ref . ')');
        }
        $this->respond($result);
    }

    public function data_update_attendee()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $attendeeid = $this->input->post('attendeeid', true);
        $name = $this->input->post('name', true);
        $age = $this->input->post('age', true);

        if (!$attendeeid) {
            $this->respond(['success' => false, 'message' => 'Attendee ID is required']);
            return;
        }

        $result = $this->Registration_Model->data_update_attendee($attendeeid, $name, $age);
        if (!empty($result['success'])) {
            $this->log_activity('EDIT', 'Update attendee ' . trim((string) $name));
        }
        $this->respond($result);
    }

    /* Ubah no HP registrasi (dari modal Detail) */
    public function data_update_phone()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $reg_id = (int) $this->input->post('registrationid');
        $phone = preg_replace('/\D+/', '', (string) $this->input->post('phone'));

        if ($reg_id <= 0) {
            $this->respond(['success' => false, 'message' => 'Registration ID is required']);
            return;
        }
        if ($phone === '' || strlen($phone) < 8 || strlen($phone) > 16) {
            $this->respond(['success' => false, 'message' => 'Nomor tidak valid (8-16 digit)']);
            return;
        }

        $row = $this->db->get_where('act_xmas_registration', ['registrationid' => $reg_id])->row();
        if (!$row) {
            $this->respond(['success' => false, 'message' => 'Registration not found']);
            return;
        }

        $old = (string) $row->phone;
        $this->db->where('registrationid', $reg_id)->update('act_xmas_registration', ['phone' => $phone]);

        $this->log_activity('EDIT', 'Change phone of registration ' . ($row->ref_code ?: '#' . $reg_id)
            . ' from ' . ($old !== '' ? $old : '-') . ' to ' . $phone);
        $this->respond(['success' => true, 'message' => 'Nomor berhasil diubah', 'phone' => $phone]);
    }

    public function data_merge()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $target = $this->input->post('target_id', true);
        $sources = $this->input->post('source_ids', true);

        if ($target === null || $target === '') {
            $this->respond(['success' => false, 'message' => 'Target registration is required']);
            return;
        }

        if (!is_array($sources)) {
            $sources = [];
        }

        $result = $this->Registration_Model->data_merge($target, $sources);
        if (!empty($result['success'])) {
            $this->log_activity('EDIT', $result['message'] ?? ('Merge registrations into #' . $target));
        }
        $this->respond($result);
    }

    public function data_change_floor()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $id = $this->input->post('registrationid', true);
        $floor = $this->input->post('floor', true);

        if (!$id || $floor === null || $floor === '') {
            $this->respond(['success' => false, 'message' => 'Registration and target floor are required']);
            return;
        }

        $refRow = $this->db->get_where('act_xmas_registration', ['registrationid' => (int) $id])->row();
        $ref = $refRow ? $refRow->ref_code : ('#' . (int) $id);

        $result = $this->Registration_Model->data_change_floor($id, $floor);
        if (!empty($result['success'])) {
            $this->log_activity('EDIT', 'Change floor of registration ' . $ref . ' to Floor ' . (int) $floor);
        }
        $this->respond($result);
    }

    public function data_capacity()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        $cap1 = $this->input->post('capacity1', true);
        $cap2 = $this->input->post('capacity2', true);

        if ($cap1 === null || $cap1 === '' || $cap2 === null || $cap2 === '') {
            $this->respond(['success' => false, 'message' => 'Floor 1 and Floor 2 quota are required.']);
            return;
        }

        $result = $this->Registration_Model->data_update_capacity($cap1, $cap2);
        if (!empty($result['success'])) {
            $this->log_activity('EDIT', 'Update floor quota F1=' . $cap1 . ' F2=' . $cap2);
        }
        $this->respond($result);
    }

    /* Batas waktu pendaftaran (tanggal + jam) */
    public function data_deadline()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }

        if ($this->input->method(true) === 'POST') {
            $enabled = $this->input->post('enabled', true);
            $date = $this->input->post('date', true);
            $time = $this->input->post('time', true);
            $result = $this->Registration_Model->data_save_deadline($enabled, $date, $time);
            if (!empty($result['success'])) {
                $is_on = ($enabled === true || $enabled === 1 || $enabled === '1');
                $this->log_activity('EDIT', $is_on
                    ? ('Update deadline ' . $date . ' ' . $time)
                    : 'Disable deadline');
            }
            $this->respond($result);
            return;
        }

        $this->respond($this->Registration_Model->data_get_deadline());
    }

    /* Status GET untuk print — jangan pakai ?: '' ('0' itu falsy di PHP) */
    private function _print_status()
    {
        $status = $this->input->get('status', true);
        if ($status === null || $status === false) {
            return '';
        }
        return (string) $status;
    }

    private function print_params()
    {
        $search = $this->input->get('search', true);
        if ($search === null) {
            $search = '';
        }

        $floor = $this->input->get('floor', true);
        if ($floor === null) {
            $floor = '';
        }

        $status = $this->input->get('status', true);
        if ($status === null) {
            $status = '';
        }

        $sort_by = $this->input->get('sort_by', true);
        if ($sort_by === null || $sort_by === '') {
            $sort_by = 'date';
        }

        $sort_order = $this->input->get('sort_order', true);
        if ($sort_order === null || $sort_order === '') {
            $sort_order = 'desc';
        }

        return compact('search', 'floor', 'status', 'sort_by', 'sort_order');
    }

    private function print_query_string(array $params)
    {
        $parts = [];
        if ($params['search'] !== '') {
            $parts[] = 'search=' . urlencode($params['search']);
        }
        if ($params['floor'] !== '') {
            $parts[] = 'floor=' . urlencode($params['floor']);
        }
        if ($params['status'] !== '') {
            $parts[] = 'status=' . urlencode($params['status']);
        }
        $parts[] = 'sort_by=' . urlencode($params['sort_by']);
        $parts[] = 'sort_order=' . urlencode($params['sort_order']);

        return implode('&', $parts);
    }

    public function data_print()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $params = $this->print_params();

        /* Filter lantai wajib untuk print */
        if ($params['floor'] !== '1' && $params['floor'] !== '2') {
            show_error('Filter lantai wajib dipilih untuk print (Floor 1 atau Floor 2).', 400);
            return;
        }

        $this->log_activity('PRINT', 'Print individual Floor ' . $params['floor']);
        $query_string = $this->print_query_string($params);

        $pages = site_url('activities/registration/data_printhtml' . (!empty($query_string) ? '?' . $query_string : ''));
        $head = site_url('activities/registration/data_printhead?floor=' . urlencode($params['floor']));
        $current_user = $this->Auth_Model->current_user();
        $username = $current_user ? $current_user->username : 'Unknown';
        topdf($pages, $head, 20, 0, 0, 0, $username);
    }

    /* Judul print: "... - Lantai 1/2" (lantai sudah ada di judul, jadi kolom Lantai dihapus) */
    private function print_title($label)
    {
        $floor = $this->input->get('floor', true);
        if ($floor === '1' || $floor === '2') {
            return 'Daftar Pendaftaran (' . $label . ') - Lantai ' . $floor;
        }
        return 'Daftar Pendaftaran (' . $label . ')';
    }

    /* Baris header kolom print (dipakai printhead & export). Total lebar 970.
       $with_no = false untuk Group (tanpa kolom No.) */
    private function print_header_row($with_no = true)
    {
        if ($with_no) {
            return '
			<tr>
                <td class="headertd" width="40">No.</td>
                <td class="headertd" width="140">No. HP</td>
                <td class="headertd" width="380">Nama</td>
                <td class="headertd" width="240">Terdaftar Pada</td>
                <td class="headertd" width="170">Kode Pendaftaran</td>
            </tr>';
        }

        return '
			<tr>
                <td class="headertd" width="140">No. HP</td>
                <td class="headertd" width="330">Nama</td>
                <td class="headertd" width="60">Umur</td>
                <td class="headertd" width="80">Seat</td>
                <td class="headertd" width="190">Terdaftar Pada</td>
                <td class="headertd" width="170">Kode Pendaftaran</td>
            </tr>';
    }

    public function data_printhead()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $table = '<table border="0" width="970" class="tablerep">' . $this->print_header_row() . '</table>';

        $data['title'] = $this->print_title('Individual');
        $data['table'] = $table;

        $this->load->view('act/act_common_head', $data);
    }

    private function format_registered_date($value)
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
        $name = trim((string) $value);
        if ($name === '') {
            return '-';
        }
        return htmlspecialchars(ucwords(strtolower($name)), ENT_QUOTES, 'UTF-8');
    }

    public function data_printhtml($filename = '', $ex = 0)
    {
        $subperm = ((int) $ex === 1) ? 'export' : 'print';
        if (!$this->guard_menu_access($this->_menuid, $subperm)) {
            return;
        }

        $result = $this->Registration_Model->data_list_print_people(
            $this->input->get('search', true) ?: '',
            $this->input->get('floor', true) ?: '',
            $this->_print_status(),
            $this->input->get('sort_by', true) ?: 'date',
            $this->input->get('sort_order', true) ?: 'desc'
        );

        if (!$result['success']) {
            show_error($result['message']);
            return;
        }

        if ((int) $ex === 1) {
            $floor = $this->input->get('floor', true) ?: '-';
            $this->log_activity('EXPORT', 'Export individual Floor ' . $floor);
        }

        $rows = isset($result['data']) ? $result['data'] : [];
        $table = '<table border="0" width="970" class="tablerep">';

        if ($ex == 1) {
            $table .= $this->print_header_row();
        }

        $no = 1;
        foreach ($rows as $row) {
            $phone_raw = trim((string) $row->phone);
            $phone = htmlspecialchars($phone_raw !== '' ? $phone_raw : '-', ENT_QUOTES, 'UTF-8');
            $created_date = htmlspecialchars($this->format_registered_date($row->created_date), ENT_QUOTES, 'UTF-8');
            $code = $this->print_code_cell($row->ref_code);
            $name = $this->print_name($row->name);

            $table .= "
            <tr valign='top'>
                <td class='text' width='40'>{$no}</td>
                <td class='text' width='140'>{$phone}</td>
                <td class='text' width='380'>{$name}</td>
                <td class='text' width='240'>{$created_date}</td>
                <td class='text' width='170'>{$code}</td>
            </tr>";
            $no++;
        }

        $table .= '</table>';

        $output['title'] = $this->print_title('Individual');
        $output['table'] = $table;
        $output['ex'] = $ex;
        $output['filename'] = $filename;

        $this->load->view('act/common_print', $output);
    }

    public function data_print_group()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $params = $this->print_params();

        /* Lantai wajib kecuali "Print All Floors" (floor kosong, khusus Group) */
        if ($params['floor'] !== '' && $params['floor'] !== '1' && $params['floor'] !== '2') {
            show_error('Filter lantai tidak valid (Floor 1, Floor 2, atau All Floors).', 400);
            return;
        }

        $this->log_activity('PRINT', 'Print group ' . ($params['floor'] === '' ? 'All Floors' : 'Floor ' . $params['floor']));
        $query_string = $this->print_query_string($params);

        $pages = site_url('activities/registration/data_printhtml_group' . (!empty($query_string) ? '?' . $query_string : ''));
        $head = site_url('activities/registration/data_printhead_group?floor=' . urlencode($params['floor']));
        $current_user = $this->Auth_Model->current_user();
        $username = $current_user ? $current_user->username : 'Unknown';
        topdf($pages, $head, 20, 0, 0, 0, $username);
    }

    public function data_printhead_group()
    {
        if (!$this->guard_menu_access($this->_menuid, 'print')) {
            return;
        }

        $table = '<table border="0" width="970" class="tablerep">' . $this->print_header_row(false) . '</table>';

        $data['title'] = $this->print_title('Group');
        $data['table'] = $table;

        $this->load->view('act/act_common_head', $data);
    }

    public function data_printhtml_group($filename = '', $ex = 0)
    {
        $subperm = ((int) $ex === 1) ? 'export' : 'print';
        if (!$this->guard_menu_access($this->_menuid, $subperm)) {
            return;
        }

        $result = $this->Registration_Model->data_list_print_groups(
            $this->input->get('search', true) ?: '',
            $this->input->get('floor', true) ?: '',
            $this->_print_status(),
            $this->input->get('sort_by', true) ?: 'date',
            $this->input->get('sort_order', true) ?: 'desc'
        );

        if (!$result['success']) {
            show_error($result['message']);
            return;
        }

        $rows = isset($result['data']) ? $result['data'] : [];
        $table = '<table border="0" width="970" class="tablerep">';

        if ($ex == 1) {
            $table .= $this->print_header_row(false);
        }

        $sec_maps = [];
        foreach ($rows as $row) {
            $attendees = !empty($row->attendees) ? $row->attendees : [(object) ['name' => '-', 'age' => null, 'seat_number' => null]];
            $phone_raw = trim((string) $row->phone);
            $phone = htmlspecialchars($phone_raw !== '' ? $phone_raw : '-', ENT_QUOTES, 'UTF-8');
            $created_date = htmlspecialchars($this->format_registered_date($row->created_date), ENT_QUOTES, 'UTF-8');
            $code = $this->print_code_cell($row->ref_code);
            $has_children = count($attendees) > 1;
            $fid = (int) $row->floor;
            if (!isset($sec_maps[$fid])) {
                $sec_maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
            }

            foreach ($attendees as $idx => $att) {
                $name = $this->print_name(is_object($att) ? $att->name : $att);
                $age = (is_object($att) && $att->age !== null && $att->age !== '') ? (int) $att->age : '-';
                $seat_no = (is_object($att) && $att->seat_number !== null && $att->seat_number !== '') ? (int) $att->seat_number : null;
                $seat_label = '-';
                if ($seat_no !== null) {
                    $seat_label = $sec_maps[$fid][$seat_no] ?? (string) $seat_no;
                }
                $seat_cell = htmlspecialchars($seat_label, ENT_QUOTES, 'UTF-8');
                $age_cell = htmlspecialchars((string) $age, ENT_QUOTES, 'UTF-8');

                /* Tanpa kolom No.; no HP hanya di parent/orang ke-1.
                   Parent yang punya anak: nama bold. Anak: nama indent maju, tanggal & kode tetap tiap baris. */
                $is_parent = ((int) $idx === 0);
                $cell_phone = $is_parent ? $phone : '';
                $indent = $is_parent ? '' : ' style=\'padding-left:24px\'';
                if ($is_parent && $has_children) {
                    $name = '<strong>' . $name . '</strong>';
                }

                $table .= "
            <tr valign='top'>
                <td class='text' width='140'>{$cell_phone}</td>
                <td class='text' width='330'{$indent}>{$name}</td>
                <td class='text' width='60'>{$age_cell}</td>
                <td class='text' width='80'>{$seat_cell}</td>
                <td class='text' width='190'>{$created_date}</td>
                <td class='text' width='170'>{$code}</td>
            </tr>";
            }
        }

        $table .= '</table>';

        $output['title'] = $this->print_title('Group');
        $output['table'] = $table;
        $output['ex'] = $ex;
        $output['filename'] = $filename;

        $this->load->view('act/common_print', $output);
    }
}
