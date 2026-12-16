<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Wa_Model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Auth_Model');
    }

    public function msg_types()
    {
        return $this->db->where('suspended', 0)
            ->order_by('msgtypeid', 'ASC')
            ->get('set_wa_msgtype')
            ->result_array();
    }

    public function msg_type($msgtypeid)
    {
        return $this->db->where('msgtypeid', (int) $msgtypeid)
            ->get('set_wa_msgtype')
            ->row_array();
    }

    /* Pending tasks = grup per no HP yang masih punya >=1 kode belum done.
       Urut pendaftaran pertama (created ASC). Tiap task = semua kode utk 1 no HP. */
    public function pending_tasks($msgtypeid)
    {
        $msgtypeid = (int) $msgtypeid;
        $rows = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.created_date,
                    a.name AS primary_name,
                    (SELECT COUNT(*) FROM act_wa_done d
                      WHERE d.msgtypeid = ? AND d.ref_code = r.ref_code) AS is_done,
                    (SELECT GROUP_CONCAT(ax.name ORDER BY ax.is_primary DESC, ax.attendeeid ASC SEPARATOR ', ')
                       FROM act_xmas_attendee ax
                      WHERE ax.registrationid = r.registrationid AND ax.status <> 2) AS names
             FROM act_xmas_registration r
             LEFT JOIN act_xmas_attendee a ON a.attendeeid = (
                 SELECT a2.attendeeid FROM act_xmas_attendee a2
                 WHERE a2.registrationid = r.registrationid AND a2.status <> 2
                 ORDER BY a2.is_primary DESC, a2.attendeeid ASC LIMIT 1)
             WHERE r.status <> 2 AND r.phone <> ''
             ORDER BY r.created_date ASC, r.registrationid ASC",
            [$msgtypeid]
        )->result();

        $groups = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            if ($phone === '') {
                continue;
            }
            if (!isset($groups[$phone])) {
                $groups[$phone] = [
                    'phone' => $phone,
                    'greet' => $row->primary_name ?: '',
                    'created' => $row->created_date,
                    'regs' => [],
                ];
            }
            $groups[$phone]['regs'][] = [
                'ref_code' => trim((string) $row->ref_code),
                'names' => trim((string) $row->names),
                'is_done' => (int) $row->is_done === 1,
            ];
            if ($groups[$phone]['greet'] === '' && $row->primary_name) {
                $groups[$phone]['greet'] = $row->primary_name;
            }
        }

        $tasks = [];
        foreach ($groups as $g) {
            $pending = array_filter($g['regs'], function ($r) {
                return !$r['is_done'];
            });
            /* Sertakan juga yang sudah done (untuk dicari ulang via search) */
            $tasks[] = [
                'phone' => $g['phone'],
                'greet' => $g['greet'] !== '' ? $g['greet'] : 'Hadirin',
                'created' => $g['created'],
                'regs' => array_values($g['regs']),
                'pending_count' => count($pending),
                'is_done' => count($pending) === 0,
            ];
        }
        /* Pending dulu, baru done — supaya antrian kerja tetap di atas */
        usort($tasks, function ($a, $b) {
            if ($a['is_done'] === $b['is_done']) {
                return strcmp($a['created'], $b['created']);
            }
            return $a['is_done'] ? 1 : -1;
        });
        return $tasks;
    }

    /* Pending tasks untuk jenis pesan scope=booking: grup per no HP dari booking
       dgn tag tertentu (status aktif). ref_code sintetis 'BK{bookingid}' dipakai
       utk tracking di act_wa_done. Booking tanpa HP tetap muncul (kirim manual). */
    public function booking_tasks($msgtypeid, $tag)
    {
        $msgtypeid = (int) $msgtypeid;
        $rows = $this->db->query(
            "SELECT b.bookingid, b.name, b.phone, b.created_date,
                    (SELECT COUNT(*) FROM act_wa_done d
                      WHERE d.msgtypeid = ? AND d.ref_code = CONCAT('BK', b.bookingid)) AS is_done
             FROM act_xmas_booking b
             WHERE b.status = 0 AND b.tag = ?
             ORDER BY b.created_date ASC, b.bookingid ASC",
            [$msgtypeid, trim((string) $tag)]
        )->result();

        $groups = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            $key = $phone !== '' ? $phone : 'nohp:' . $row->bookingid;
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'phone' => $phone,
                    'greet' => trim((string) $row->name),
                    'created' => $row->created_date,
                    'regs' => [],
                ];
            }
            $groups[$key]['regs'][] = [
                'ref_code' => 'BK' . $row->bookingid,
                'names' => trim((string) $row->name),
                'is_done' => (int) $row->is_done === 1,
            ];
        }

        $tasks = [];
        foreach ($groups as $g) {
            $pending = array_filter($g['regs'], function ($r) {
                return !$r['is_done'];
            });
            $tasks[] = [
                'phone' => $g['phone'],
                'greet' => $g['greet'] !== '' ? $g['greet'] : 'Tamu',
                'created' => $g['created'],
                'regs' => array_values($g['regs']),
                'pending_count' => count($pending),
                'is_done' => count($pending) === 0,
            ];
        }
        usort($tasks, function ($a, $b) {
            if ($a['is_done'] === $b['is_done']) {
                return strcmp($a['created'], $b['created']);
            }
            return $a['is_done'] ? 1 : -1;
        });
        return $tasks;
    }

    /* Tasks versi "moved": pendaftar yang pernah dipindah lantai menurut log
       act_log_admin 'Change floor of registration {REF} to Floor {N}'.
       Ref muncul 1x (log terakhir per ref menentukan lantai tujuan akhir). */
    public function moved_tasks($msgtypeid)
    {
        $msgtypeid = (int) $msgtypeid;
        $logs = $this->db->query(
            "SELECT act_log_adminid, description FROM act_log_admin
             WHERE description LIKE 'Change floor of registration %'
             ORDER BY act_log_adminid ASC"
        )->result();

        $moves = []; /* ref_code => floor tujuan (log terakhir menang) */
        foreach ($logs as $lg) {
            if (preg_match('/^Change floor of registration (\S+) to Floor ([12])$/', trim($lg->description), $m)) {
                $moves[trim($m[1])] = (int) $m[2];
            }
        }
        if (!$moves) {
            return [];
        }

        $refs = array_keys($moves);
        $placeholders = implode(',', array_fill(0, count($refs), '?'));
        $bind = array_merge([$msgtypeid], $refs);
        $rows = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.created_date,
                    a.name AS primary_name,
                    (SELECT COUNT(*) FROM act_wa_done d
                      WHERE d.msgtypeid = ? AND d.ref_code = r.ref_code) AS is_done,
                    (SELECT GROUP_CONCAT(ax.name ORDER BY ax.is_primary DESC, ax.attendeeid ASC SEPARATOR ', ')
                       FROM act_xmas_attendee ax
                      WHERE ax.registrationid = r.registrationid AND ax.status <> 2) AS names
             FROM act_xmas_registration r
             LEFT JOIN act_xmas_attendee a ON a.attendeeid = (
                 SELECT a2.attendeeid FROM act_xmas_attendee a2
                 WHERE a2.registrationid = r.registrationid AND a2.status <> 2
                 ORDER BY a2.is_primary DESC, a2.attendeeid ASC LIMIT 1)
             WHERE r.status <> 2 AND r.phone <> '' AND r.ref_code IN ($placeholders)
             ORDER BY r.created_date ASC, r.registrationid ASC",
            $bind
        )->result();

        $groups = [];
        foreach ($rows as $row) {
            $phone = $this->_normalize_phone($row->phone);
            if ($phone === '') {
                continue;
            }
            if (!isset($groups[$phone])) {
                $groups[$phone] = [
                    'phone' => $phone,
                    'greet' => $row->primary_name ?: '',
                    'created' => $row->created_date,
                    'regs' => [],
                ];
            }
            $ref = trim((string) $row->ref_code);
            $groups[$phone]['regs'][] = [
                'ref_code' => $ref,
                'names' => trim((string) $row->names),
                'floor' => $moves[$ref] ?? 0,
                'is_done' => (int) $row->is_done === 1,
            ];
            if ($groups[$phone]['greet'] === '' && $row->primary_name) {
                $groups[$phone]['greet'] = $row->primary_name;
            }
        }

        $tasks = [];
        foreach ($groups as $g) {
            $pending = array_filter($g['regs'], function ($r) {
                return !$r['is_done'];
            });
            $tasks[] = [
                'phone' => $g['phone'],
                'greet' => $g['greet'] !== '' ? $g['greet'] : 'Hadirin',
                'created' => $g['created'],
                'regs' => array_values($g['regs']),
                'pending_count' => count($pending),
                'is_done' => count($pending) === 0,
            ];
        }
        usort($tasks, function ($a, $b) {
            if ($a['is_done'] === $b['is_done']) {
                return strcmp($a['created'], $b['created']);
            }
            return $a['is_done'] ? 1 : -1;
        });
        return $tasks;
    }

    /* Stats versi moved: total = ref pindah lantai (yg masih aktif & punya HP),
       done = ref tsb sudah ada di act_wa_done utk msgtypeid ini */
    public function moved_stats($msgtypeid)
    {
        $msgtypeid = (int) $msgtypeid;
        $logs = $this->db->query(
            "SELECT description FROM act_log_admin
             WHERE description LIKE 'Change floor of registration %'"
        )->result();
        $refs = [];
        foreach ($logs as $lg) {
            if (preg_match('/^Change floor of registration (\S+) to Floor [12]$/', trim($lg->description), $m)) {
                $refs[trim($m[1])] = true;
            }
        }
        if (!$refs) {
            return ['total' => 0, 'done' => 0, 'pending' => 0];
        }
        $refList = array_keys($refs);
        $placeholders = implode(',', array_fill(0, count($refList), '?'));
        $total = (int) $this->db->query(
            "SELECT COUNT(*) AS c FROM act_xmas_registration
             WHERE status <> 2 AND phone <> '' AND ref_code IN ($placeholders)",
            $refList
        )->row()->c;
        $done = (int) $this->db->query(
            "SELECT COUNT(*) AS c FROM act_wa_done
             WHERE msgtypeid = ? AND ref_code IN ($placeholders)",
            array_merge([$msgtypeid], $refList)
        )->row()->c;
        $done = min($done, $total);
        return ['total' => $total, 'done' => $done, 'pending' => max(0, $total - $done)];
    }

    /* Stats versi booking: total booking aktif dgn tag, done = ref_code 'BK{id}' di act_wa_done */
    public function booking_stats($msgtypeid, $tag)
    {
        $msgtypeid = (int) $msgtypeid;
        $total = (int) $this->db->query(
            "SELECT COUNT(*) AS c FROM act_xmas_booking
             WHERE status = 0 AND tag = ?",
            [trim((string) $tag)]
        )->row()->c;
        $done = (int) $this->db->query(
            "SELECT COUNT(*) AS c
             FROM act_wa_done d
             JOIN act_xmas_booking b
               ON b.bookingid = CAST(SUBSTRING(d.ref_code, 3) AS UNSIGNED)
             WHERE d.msgtypeid = ? AND b.status = 0 AND b.tag = ?",
            [$msgtypeid, trim((string) $tag)]
        )->row()->c;
        $done = min($done, $total);
        return ['total' => $total, 'done' => $done, 'pending' => max(0, $total - $done)];
    }

    public function mark_done($msgtypeid, $ref_codes)
    {
        $msgtypeid = (int) $msgtypeid;
        if (!$msgtypeid || !is_array($ref_codes) || !$ref_codes) {
            return ['success' => false, 'message' => 'Nothing to mark'];
        }
        $admin = $this->Auth_Model->current_user();
        $adminid = $admin ? (int) $admin->mst_adminid : null;
        $now = date('Y-m-d H:i:s');

        $n = 0;
        foreach ($ref_codes as $code) {
            $code = trim((string) $code);
            if ($code === '') {
                continue;
            }
            $sql = 'INSERT INTO act_wa_done (msgtypeid, ref_code, mst_adminid, done_date)
                    SELECT ?, ?, ?, ? FROM DUAL
                    WHERE NOT EXISTS (SELECT 1 FROM act_wa_done WHERE msgtypeid = ? AND ref_code = ?)';
            $this->db->query($sql, [$msgtypeid, $code, $adminid, $now, $msgtypeid, $code]);
            $n += $this->db->affected_rows();
        }
        return ['success' => true, 'message' => $n . ' kode undangan ditandai done', 'marked' => $n];
    }

    /* Mark done berdasarkan daftar no HP (dari CSV).
       Semua kode undangan utk tiap no HP di-mark; 1 HP > 1 kode → semua ikut. */
    public function mark_done_by_phones($msgtypeid, $phones)
    {
        $msgtypeid = (int) $msgtypeid;
        if (!$msgtypeid || !is_array($phones) || !$phones) {
            return ['success' => false, 'message' => 'No phone numbers'];
        }

        /* Normalisasi input (628xx) lalu cocokkan dgn phone mentah di DB (08xx/628xx) */
        $wanted = [];
        foreach ($phones as $p) {
            $n = $this->_normalize_phone($p);
            if ($n !== '') {
                $wanted[$n] = true;
            }
        }
        if (!$wanted) {
            return ['success' => false, 'message' => 'No valid phone numbers'];
        }

        $rows = $this->db->query(
            "SELECT ref_code, phone FROM act_xmas_registration
             WHERE status <> 2 AND phone <> ''"
        )->result();

        $codes = [];
        foreach ($rows as $row) {
            $n = $this->_normalize_phone($row->phone);
            if ($n !== '' && isset($wanted[$n])) {
                $codes[] = trim((string) $row->ref_code);
            }
        }
        $codes = array_values(array_unique(array_filter($codes)));

        if (!$codes) {
            return ['success' => false, 'message' => 'No registrations match the uploaded phone numbers'];
        }

        return $this->mark_done($msgtypeid, $codes);
    }

    public function stats($msgtypeid)
    {
        $msgtypeid = (int) $msgtypeid;
        $total = (int) $this->db->query(
            "SELECT COUNT(DISTINCT r.ref_code) AS c
             FROM act_xmas_registration r
             WHERE r.status <> 2 AND r.phone <> ''",
            []
        )->row()->c;
        $done = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM act_wa_done WHERE msgtypeid = ?',
            [$msgtypeid]
        )->row()->c;
        return ['total' => $total, 'done' => $done, 'pending' => max(0, $total - $done)];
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
}
