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
}
