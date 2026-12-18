<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Scan extends CI_Controller
{
    private $_menuid = 136;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
        $this->load->model('Seating_Model');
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

        $this->load->view('activities/scan');
    }

    public function data_lookup()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $code = $this->input->post('code', true);
        if ($code === null || $code === '') {
            $code = $this->input->get('code', true);
        }

        $result = $this->Seating_Model->lookup_scan($code);
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => isset($result['data']) ? $result['data'] : null,
        ]);
    }

    /* Search by name / phone / code → suggest teratas (3) */
    public function data_search()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $q = (string) $this->input->post('q', true);
        $result = $this->Seating_Model->search_registrations($q);
        if (!empty($result['success'])) {
            $result['data'] = array_slice((array) $result['data'], 0, 3);
        }
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => isset($result['data']) ? $result['data'] : [],
        ]);
    }

    /* Seed semua registration utk cache localStorage browser (cari/scan offline dulu) */
    public function data_seed()
    {
        if (!$this->guard_menu_access('view')) {
            return;
        }

        $result = $this->Seating_Model->scan_seed();
        $this->respond([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => isset($result['data']) ? $result['data'] : [],
        ]);
    }

    /* Aksi per attendee: confirm (Pending→Confirmed) / checkin (Confirmed→Checked-in) */
    public function data_set_status()
    {
        if (!$this->guard_menu_access('update')) {
            return;
        }

        $attendeeid = $this->input->post('attendeeid', true);
        $action = $this->input->post('action', true);

        if ($attendeeid === null || $attendeeid === '' || $action === null || $action === '') {
            $this->respond(['success' => false, 'message' => 'Attendee and action are required']);
            return;
        }

        $result = $this->Seating_Model->set_scan_status($attendeeid, $action);
        if (!empty($result['success']) && empty($result['noop'])) {
            $row = $this->db->query(
                'SELECT a.name, r.ref_code FROM act_xmas_attendee a
                 LEFT JOIN act_xmas_registration r ON r.registrationid = a.registrationid
                 WHERE a.attendeeid = ? LIMIT 1',
                [(int) $attendeeid]
            )->row();
            $name = $row && $row->name ? $row->name : ('#' . $attendeeid);
            $ref = ($row && $row->ref_code) ? $row->ref_code : '';
            $label = ((string) $action === 'confirm') ? 'Confirm' : 'Check-in';
            $this->log_activity('EDIT', $label . ' attendee ' . $name . ($ref ? ' (reg ' . $ref . ')' : ''));
        }
        $this->respond($result);
    }
}
