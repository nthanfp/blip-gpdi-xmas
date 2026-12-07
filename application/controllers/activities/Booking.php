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

        $result = $this->Booking_Model->data_list($page, $per_page, $search, $floor, (string) $status);
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination']
        ]);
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
}
