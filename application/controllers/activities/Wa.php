<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Wa extends CI_Controller
{
    private $_menuid = 137;

    function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('Auth_Model');
        $this->load->model('Setmenu_Model');
        $this->load->model('Wa_Model');

        if (!$this->Auth_Model->current_user()) {
            redirect(site_url('activities/authentication/login'));
            exit;
        }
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

    private function respond(array $response)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }

    public function index()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }
        $this->load->view('activities/wa');
    }

    /* Daftar jenis pesan */
    public function data_types()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }
        $this->respond(['success' => true, 'data' => $this->Wa_Model->msg_types()]);
    }

    /* Pending tasks + stats untuk jenis pesan tertentu */
    public function data_tasks()
    {
        if (!$this->guard_menu_access($this->_menuid, 'view')) {
            return;
        }
        $typeid = (int) ($this->input->get('msgtypeid', true) ?: 0);
        if (!$typeid) {
            $types = $this->Wa_Model->msg_types();
            $typeid = $types ? (int) $types[0]['msgtypeid'] : 0;
        }
        if (!$typeid) {
            $this->respond(['success' => false, 'message' => 'No message type found']);
            return;
        }

        $type = $this->Wa_Model->msg_type($typeid);
        $tasks = $this->Wa_Model->pending_tasks($typeid);
        $stats = $this->Wa_Model->stats($typeid);

        /* Render pesan per task (template + LIST) */
        $template = $type ? (string) $type['template'] : '';
        foreach ($tasks as &$t) {
            $blocks = [];
            foreach ($t['regs'] as $r) {
                $code = $r['ref_code'] !== '' ? $r['ref_code'] : '-';
                $block = 'Berikut daftar pendaftaran Kode *' . $code . '* atas nama Bapak/Ibu:';
                $names = $r['names'] !== '' ? explode(', ', $r['names']) : ['-'];
                $i = 1;
                foreach ($names as $nm) {
                    $block .= '\n' . $i . '. ' . $nm;
                    $i++;
                }
                $blocks[] = $block;
            }
            $list = count($t['regs']) === 1
                ? $blocks[0]
                : ('Berikut daftar pendaftaran atas nama Bapak/Ibu:\n'
                    . implode('\n', array_map(function ($r, $idx) {
                        $names = $r['names'] !== '' ? $r['names'] : '-';
                        $code = $r['ref_code'] !== '' ? $r['ref_code'] : '-';
                        return ($idx + 1) . '. ' . $names . ' (' . $code . ')';
                    }, $t['regs'], array_keys($t['regs']))));

            /* literal \n (dari PHP/list) → newline asli: untuk display browser & wa.me URL (%0A) */
            $msg = str_replace('\n', "\n", str_replace('{LIST}', $list, $template));
            $t['message'] = $msg;
            $t['wa_url'] = 'https://wa.me/' . $t['phone'] . '?text=' . rawurlencode($msg);
        }
        unset($t);

        $this->respond([
            'success' => true,
            'type' => $type,
            'tasks' => array_values($tasks),
            'stats' => $stats,
        ]);
    }

    /* Tandai done: semua kode di 1 task (1 no HP) */
    public function data_mark_done()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }
        $typeid = (int) $this->input->post('msgtypeid', true);
        $codes = $this->input->post('ref_codes', true);
        if (!is_array($codes)) {
            $codes = [];
        }
        $result = $this->Wa_Model->mark_done($typeid, $codes);
        $this->respond($result);
    }

    /* Import CSV: mark done semua kode utk no HP di daftar.
       1 no HP > 1 kode → semua kode di-mark. */
    public function data_mark_done_csv()
    {
        if (!$this->guard_menu_access($this->_menuid, 'update')) {
            return;
        }
        $typeid = (int) $this->input->post('msgtypeid', true);
        $phones = $this->input->post('phones', true);
        if (!is_array($phones)) {
            $phones = [];
        }
        $result = $this->Wa_Model->mark_done_by_phones($typeid, $phones);
        $this->respond($result);
    }
}
