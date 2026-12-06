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

        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }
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

        $this->respond($this->Seating_Model->set_scan_status($attendeeid, $action));
    }
}
