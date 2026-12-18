<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Seating_Model extends CI_Model
{
    private $_seat = 'act_seating_seat';
    private $_attendee = 'act_xmas_attendee';
    private $_registration = 'act_xmas_registration';
    private $_booking = 'act_xmas_booking';

    /* Kuota kursi yang boleh di-reserve:
       Private = seats booking; Public = total isi response (SUM seats attendance);
       Public belum ada response → fallback held quota (seats × max_responses) supaya bisa pre-assign */
    private function effective_seat_limit($booking)
    {
        $seats = (int) $booking['seats'];
        $type = isset($booking['type']) ? $booking['type'] : 'private';
        if ($type !== 'public') {
            return $seats;
        }
        $filled = null;
        if (isset($booking['filled_seats']) && $booking['filled_seats'] !== null) {
            $filled = (int) $booking['filled_seats'];
        } elseif ($this->db->table_exists('act_xmas_booking_response')) {
            $filled = (int) $this->db->query(
                'SELECT COALESCE(SUM(seats), 0) AS s FROM act_xmas_booking_response WHERE bookingid = ?',
                [(int) $booking['bookingid']]
            )->row()->s;
        }
        if ($filled !== null && $filled > 0) {
            return $filled;
        }
        /* Belum ada response: boleh reserve sampai held quota */
        $max = 1;
        if ($this->db->field_exists('max_responses', $this->_booking)) {
            $m = $this->db->query('SELECT max_responses FROM ' . $this->_booking . ' WHERE bookingid = ?', [(int) $booking['bookingid']])->row();
            if ($m && (int) $m->max_responses > 0) {
                $max = (int) $m->max_responses;
            }
        }
        return $seats * $max;
    }

    private function booking_limit_sql()
    {
        $has_type = $this->db->field_exists('type', $this->_booking)
            && $this->db->field_exists('max_responses', $this->_booking);
        $type_col = $has_type ? 'b.type' : "'private'";
        $filled = $this->db->table_exists('act_xmas_booking_response')
            ? '(SELECT COALESCE(SUM(br.seats), 0) FROM act_xmas_booking_response br WHERE br.bookingid = b.bookingid)'
            : '0';
        /* Public: limit = filled; filled=0 → held (seats × max_responses) agar bisa pre-assign */
        $held = "b.seats * COALESCE(NULLIF(b.max_responses, 0), 1)";
        $public_limit = "CASE WHEN ({$filled}) > 0 THEN ({$filled}) ELSE {$held} END";
        return [
            'type_col' => $type_col,
            'filled_sql' => $filled,
            'limit_sql' => "CASE WHEN {$type_col} = 'public' THEN {$public_limit} ELSE b.seats END AS seats",
            'per_form_sql' => 'b.seats AS seats_per_form',
        ];
    }

    public function search_bookings($q)
    {
        $q = trim((string) $q);
        $like = '%' . $q . '%';
        $L = $this->booking_limit_sql();

        /* Kosong -> tampilkan booking aktif terbaru (memudahkan discovery) */
        if ($q === '') {
            $rows = $this->db->query(
                "SELECT b.bookingid, b.floor, b.name, b.phone, b.keterangan, b.status,
                        {$L['type_col']} AS type,
                        {$L['filled_sql']} AS filled_seats,
                        {$L['limit_sql']},
                        {$L['per_form_sql']},
                        f.name AS floor_name,
                        (SELECT COUNT(*) FROM {$this->_seat} s WHERE s.bookingid = b.bookingid) AS assigned_count
                 FROM {$this->_booking} b
                 LEFT JOIN set_xmas_floor f ON f.floor = b.floor
                 WHERE b.status = 0
                 ORDER BY b.bookingid DESC
                 LIMIT 12"
            )->result_array();
            return ['success' => true, 'message' => 'OK', 'data' => $rows];
        }

        $rows = $this->db->query(
            "SELECT b.bookingid, b.floor, b.name, b.phone, b.keterangan, b.status,
                    {$L['type_col']} AS type,
                    {$L['filled_sql']} AS filled_seats,
                    {$L['limit_sql']},
                    {$L['per_form_sql']},
                    f.name AS floor_name,
                    (SELECT COUNT(*) FROM {$this->_seat} s WHERE s.bookingid = b.bookingid) AS assigned_count
             FROM {$this->_booking} b
             LEFT JOIN set_xmas_floor f ON f.floor = b.floor
             WHERE b.status = 0
               AND (b.name LIKE ? OR b.phone LIKE ? OR b.keterangan LIKE ? OR CAST(b.bookingid AS CHAR) = ? OR f.name LIKE ?)
             ORDER BY b.bookingid DESC
             LIMIT 12",
            [$like, $like, $like, trim($q), $like]
        )->result_array();

        return ['success' => true, 'message' => 'OK', 'data' => $rows];
    }

    public function assign_booking_seats($bookingid, $seat_numbers, $floor_id, $admin_id = null)
    {
        $bookingid = (int) $bookingid;
        $floor_id = (int) $floor_id;
        $seats = array_values(array_unique(array_filter(array_map('intval', (array) $seat_numbers))));

        if (!$bookingid) {
            return ['success' => false, 'message' => 'Booking ID is required'];
        }
        if (!$floor_id || !$seats) {
            return ['success' => false, 'message' => 'Select seats to reserve'];
        }

        sort($seats);

        $this->db->trans_begin();

        $booking = $this->db->query(
            'SELECT bookingid, floor, seats, keterangan, status FROM ' . $this->_booking . ' WHERE bookingid = ? FOR UPDATE',
            [$bookingid]
        )->row_array();

        if (!$booking) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Booking not found'];
        }
        if ((int) $booking['status'] !== 0) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Only active bookings can reserve seats'];
        }
        if ((int) $booking['floor'] !== $floor_id) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Floor mismatch with booking'];
        }

        /* Type untuk pesan error (kuota via effective_seat_limit) */
        if ($this->db->field_exists('type', $this->_booking)) {
            $t = $this->db->query('SELECT type FROM ' . $this->_booking . ' WHERE bookingid = ?', [$bookingid])->row();
            $booking['type'] = $t ? $t->type : 'private';
        }
        $limit = $this->effective_seat_limit($booking);

        $seat_in = implode(',', array_fill(0, count($seats), '?'));
        $seat_rows = $this->db->query(
            "SELECT seat_number, attendeeid, registrationid, bookingid FROM {$this->_seat}
             WHERE floor_id = ? AND seat_number IN ({$seat_in})
             ORDER BY seat_number FOR UPDATE",
            array_merge([$floor_id], $seats)
        )->result_array();

        if (count($seat_rows) !== count($seats)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Some seats do not exist on this floor'];
        }

        $already_owned = 0;
        foreach ($seat_rows as $sr) {
            if ($sr['attendeeid'] !== null || $sr['registrationid'] !== null) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Seat ' . $sr['seat_number'] . ' is already assigned to a registration'];
            }
            if ($sr['bookingid'] !== null && (int) $sr['bookingid'] !== $bookingid) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Seat ' . $sr['seat_number'] . ' is reserved for another booking'];
            }
            if ($sr['bookingid'] !== null) {
                $already_owned++;
            }
        }

        /* Kuota booking: assigned sekarang (tanpa target) + target <= limit */
        $assigned_now = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM ' . $this->_seat . ' WHERE bookingid = ?',
            [$bookingid]
        )->row()->c;
        $already_in_target = $already_owned; /* sudah dihitung di assigned_now */
        $final_count = $assigned_now + (count($seats) - $already_in_target);

        if ($final_count > $limit) {
            $this->db->trans_rollback();
            $type = isset($booking['type']) ? $booking['type'] : 'private';
            $why = $type === 'public'
                ? 'total confirmed attendees'
                : 'booking seats';
            return [
                'success' => false,
                'message' => 'Booking limit is ' . $limit . ' seat(s) (' . $why . ') but would end up with ' . $final_count . '. Wait for more responses or edit the booking first.'
            ];
        }

        $now = date('Y-m-d H:i:s');
        foreach ($seats as $sn) {
            $upd = $this->db->where('floor_id', $floor_id)
                ->where('seat_number', $sn)
                ->update($this->_seat, [
                    'bookingid' => $bookingid,
                    'assigned_by' => $admin_id !== null ? (int) $admin_id : null,
                    'assigned_date' => $now,
                ]);
            if (!$upd) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Failed to reserve seat ' . $sn];
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to reserve seats. Please try again.'];
        }

        $this->db->trans_commit();
        return [
            'success' => true,
            'message' => count($seats) . ' seat(s) reserved for booking #' . $bookingid,
            'data' => ['seats' => $seats],
        ];
    }

    public function release_booking_seats($floor_id, $seat_numbers, $bookingid)
    {
        $floor_id = (int) $floor_id;
        $bookingid = (int) $bookingid;
        $seats = array_values(array_unique(array_filter(array_map('intval', (array) $seat_numbers))));

        if (!$bookingid) {
            return ['success' => false, 'message' => 'Booking ID is required'];
        }
        if (!$floor_id || !$seats) {
            return ['success' => false, 'message' => 'Select seats to release'];
        }

        $this->db->where('floor_id', $floor_id);
        $this->db->where_in('seat_number', $seats);
        $this->db->where('bookingid', $bookingid);
        $this->db->update($this->_seat, [
            'bookingid' => null,
            'assigned_by' => null,
            'assigned_date' => null,
        ]);
        $affected = $this->db->affected_rows();

        return [
            'success' => true,
            'message' => $affected . ' seat(s) released',
            'data' => ['released' => (int) $affected],
        ];
    }

    public function release_all_booking_seats($bookingid)
    {
        $bookingid = (int) $bookingid;
        if (!$bookingid) {
            return ['success' => true, 'message' => 'OK', 'data' => ['released' => 0]];
        }

        $this->db->where('bookingid', $bookingid);
        $this->db->update($this->_seat, [
            'bookingid' => null,
            'assigned_by' => null,
            'assigned_date' => null,
        ]);

        return ['success' => true, 'message' => 'OK', 'data' => ['released' => (int) $this->db->affected_rows()]];
    }

    public function booking_seat_count($bookingid)
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM ' . $this->_seat . ' WHERE bookingid = ?',
            [(int) $bookingid]
        )->row()->c;
    }

    public function search_registrations($q)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return ['success' => true, 'message' => 'OK', 'data' => []];
        }

        $like = '%' . $q . '%';
        $rows = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.floor, r.status,
                    f.name AS floor_name,
                    (SELECT GROUP_CONCAT(a.name ORDER BY a.is_primary DESC, a.attendeeid ASC SEPARATOR ', ')
                       FROM {$this->_attendee} a
                      WHERE a.registrationid = r.registrationid AND a.status <> 2) AS attendee_names,
                    (SELECT COUNT(*) FROM {$this->_attendee} a
                      WHERE a.registrationid = r.registrationid AND a.status = 1) AS confirmed_count,
                    (SELECT COUNT(*) FROM {$this->_attendee} a
                      WHERE a.registrationid = r.registrationid AND a.status = 0) AS pending_count,
                    (SELECT COUNT(*) FROM {$this->_attendee} a
                      JOIN {$this->_seat} s ON s.attendeeid = a.attendeeid
                      WHERE a.registrationid = r.registrationid AND a.status IN (0, 1)) AS seated_count
             FROM {$this->_registration} r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.status <> 2
               AND (
                    r.ref_code LIKE ?
                 OR r.phone LIKE ?
                 OR EXISTS (SELECT 1 FROM {$this->_attendee} a2
                            WHERE a2.registrationid = r.registrationid
                              AND a2.name LIKE ?)
               )
             ORDER BY (SELECT COUNT(*) FROM {$this->_attendee} a3
                       WHERE a3.registrationid = r.registrationid AND a3.status = 1) DESC,
                      r.created_date DESC
             LIMIT 12",
            [$like, $like, $like]
        )->result_array();

        return ['success' => true, 'message' => 'OK', 'data' => $rows];
    }

    public function registration_attendees($registrationid)
    {
        $registrationid = (int) $registrationid;
        if (!$registrationid) {
            return ['success' => false, 'message' => 'Registration ID is required'];
        }

        $reg = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.floor, r.status,
                    f.name AS floor_name
             FROM {$this->_registration} r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.registrationid = ?",
            [$registrationid]
        )->row_array();

        if (!$reg) {
            return ['success' => false, 'message' => 'Registration not found'];
        }

        $attendees = $this->db->query(
            "SELECT a.attendeeid, a.name, a.age, a.status, s.seat_number
             FROM {$this->_attendee} a
             LEFT JOIN {$this->_seat} s ON s.attendeeid = a.attendeeid
             WHERE a.registrationid = ?
             ORDER BY a.is_primary DESC, a.attendeeid ASC",
            [$registrationid]
        )->result_array();

        $reg['attendees'] = $attendees;
        return ['success' => true, 'message' => 'OK', 'data' => $reg];
    }

    /* Seed utk cache offline browser (localStorage) — semua registration + attendee + seat_sec.
       Bentuk data per reg sama dgn lookup_scan supaya showResult() bisa langsung dipakai. */
    public function scan_seed()
    {
        $regs = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.floor, r.status, r.created_date,
                    f.name AS floor_name
             FROM {$this->_registration} r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             ORDER BY r.registrationid ASC"
        )->result_array();

        if (!$regs) {
            return ['success' => true, 'message' => 'OK', 'data' => []];
        }

        $attendees = $this->db->query(
            "SELECT a.attendeeid, a.registrationid, a.name, a.age, a.status, a.is_primary,
                    s.seat_number, s.floor_id AS seat_floor_id, sr.label AS row_label, sf.name AS seat_floor_name
             FROM {$this->_attendee} a
             LEFT JOIN {$this->_seat} s ON s.attendeeid = a.attendeeid
             LEFT JOIN act_seating_row sr ON sr.id = s.row_id
             LEFT JOIN act_seating_floor sf ON sf.id = s.floor_id
             ORDER BY a.registrationid ASC, a.is_primary DESC, a.attendeeid ASC"
        )->result_array();

        $this->load->model('Registration_Model');
        $sec_maps = [];
        foreach ($attendees as &$att) {
            $att['seat_sec'] = null;
            if ($att['seat_number'] !== null && $att['seat_number'] !== '') {
                $fid = (int) $att['seat_floor_id'];
                if (!isset($sec_maps[$fid])) {
                    $sec_maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
                }
                $att['seat_sec'] = $sec_maps[$fid][(int) $att['seat_number']] ?? null;
            }
            unset($att['seat_floor_id']);
        }
        unset($att);

        $by = [];
        foreach ($attendees as $att) {
            $by[(int) $att['registrationid']][] = $att;
        }
        foreach ($regs as &$r) {
            $r['attendees'] = $by[(int) $r['registrationid']] ?? [];
        }
        unset($r);

        return ['success' => true, 'message' => 'OK', 'data' => $regs];
    }
    public function lookup_scan($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return ['success' => false, 'message' => 'Code is required'];
        }

        $code = $this->extract_ref_code($raw);
        if ($code === '') {
            return ['success' => false, 'message' => 'Invalid code format'];
        }

        $reg = $this->db->query(
            "SELECT r.registrationid, r.ref_code, r.phone, r.floor, r.status, r.created_date,
                    f.name AS floor_name
             FROM {$this->_registration} r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE UPPER(r.ref_code) = UPPER(?)
             LIMIT 1",
            [$code]
        )->row_array();

        if (!$reg) {
            return ['success' => false, 'message' => 'Registration not found for code ' . $code];
        }

        $attendees = $this->db->query(
            "SELECT a.attendeeid, a.name, a.age, a.status, a.is_primary,
                    s.seat_number, s.floor_id AS seat_floor_id, sr.label AS row_label, sf.name AS seat_floor_name
             FROM {$this->_attendee} a
             LEFT JOIN {$this->_seat} s ON s.attendeeid = a.attendeeid
             LEFT JOIN act_seating_row sr ON sr.id = s.row_id
             LEFT JOIN act_seating_floor sf ON sf.id = s.floor_id
             WHERE a.registrationid = ?
             ORDER BY a.is_primary DESC, a.attendeeid ASC",
            [(int) $reg['registrationid']]
        )->result_array();

        /* Secondary code (A1, C66, …) — 1 sumber: Registration_Model::seat_sec_map */
        $this->load->model('Registration_Model');
        $sec_maps = [];
        foreach ($attendees as &$att) {
            $att['seat_sec'] = null;
            if ($att['seat_number'] !== null && $att['seat_number'] !== '') {
                $fid = (int) $att['seat_floor_id'];
                if (!isset($sec_maps[$fid])) {
                    $sec_maps[$fid] = $this->Registration_Model->seat_sec_map($fid);
                }
                $att['seat_sec'] = $sec_maps[$fid][(int) $att['seat_number']] ?? null;
            }
        }
        unset($att);

        $reg['attendees'] = $attendees;
        return ['success' => true, 'message' => 'OK', 'data' => $reg];
    }

    /* Aksi scan hari-H: confirm (0→1) / checkin (1→3). Status 3 = Checked-in. */
    public function set_scan_status($attendeeid, $action)
    {
        $attendeeid = (int) $attendeeid;
        if ($attendeeid <= 0) {
            return ['success' => false, 'message' => 'Attendee is required'];
        }

        $map = [
            'confirm' => ['from' => 0, 'to' => 1],
            'checkin' => ['from' => 1, 'to' => 3],
        ];
        $action = (string) $action;
        if (!isset($map[$action])) {
            return ['success' => false, 'message' => 'Invalid action'];
        }

        $row = $this->db->query(
            "SELECT attendeeid, status FROM {$this->_attendee} WHERE attendeeid = ? LIMIT 1",
            [$attendeeid]
        )->row_array();

        if (!$row) {
            return ['success' => false, 'message' => 'Attendee not found'];
        }

        $current = (int) $row['status'];
        $from = $map[$action]['from'];
        $to = $map[$action]['to'];

        if ($current === $to) {
            return ['success' => true, 'message' => 'Already updated', 'status' => $to, 'noop' => true];
        }
        if ($current !== $from) {
            return ['success' => false, 'message' => 'Status transition not allowed from ' . $current . ' via ' . $action];
        }

        $update = ['status' => $to];
        if ($action === 'checkin') {
            $update['checkin_date'] = date('Y-m-d H:i:s'); /* timestamp check-in (data saja) */
        }
        $this->db->where('attendeeid', $attendeeid)
            ->where('status', $from)
            ->update($this->_attendee, $update);

        if ($this->db->affected_rows() < 1 && $this->db->error()['code'] !== 0) {
            return ['success' => false, 'message' => 'Failed to update status'];
        }

        return ['success' => true, 'message' => 'OK', 'status' => $to];
    }

    private function extract_ref_code($raw)
    {
        if (preg_match('#/p/([A-Za-z0-9]{4,12})#i', $raw, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/\b([A-Z0-9]{5})\b/i', $raw, $m)) {
            return strtoupper($m[1]);
        }
        $t = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $raw));
        if (strlen($t) >= 4 && strlen($t) <= 12) {
            return $t;
        }
        return '';
    }

    public function assign_seats($registrationid, $attendee_ids, $seat_numbers, $floor_id, $admin_id = null)
    {
        $registrationid = (int) $registrationid;
        $floor_id = (int) $floor_id;

        if (!$registrationid || !$floor_id) {
            return ['success' => false, 'message' => 'Registration and floor are required'];
        }

        $attendees = array_values(array_unique(array_filter(array_map('intval', (array) $attendee_ids))));
        $seats = array_values(array_unique(array_filter(array_map('intval', (array) $seat_numbers))));

        if (!$attendees || !$seats) {
            return ['success' => false, 'message' => 'Select attendees and seats'];
        }

        if (count($attendees) !== count($seats)) {
            return ['success' => false, 'message' => 'Attendee count (' . count($attendees) . ') must match seat count (' . count($seats) . ')'];
        }

        sort($seats);

        $reg = $this->db->get_where($this->_registration, ['registrationid' => $registrationid])->row_array();
        if (!$reg) {
            return ['success' => false, 'message' => 'Registration not found'];
        }
        if ((int) $reg['floor'] !== $floor_id) {
            return ['success' => false, 'message' => 'Floor mismatch with registration'];
        }

        $this->db->trans_begin();

        $seat_in = implode(',', array_fill(0, count($seats), '?'));
        $seat_rows = $this->db->query(
            "SELECT seat_number, attendeeid, bookingid FROM {$this->_seat}
             WHERE floor_id = ? AND seat_number IN ({$seat_in})
             ORDER BY seat_number FOR UPDATE",
            array_merge([$floor_id], $seats)
        )->result_array();

        if (count($seat_rows) !== count($seats)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Some seats do not exist on this floor'];
        }

        foreach ($seat_rows as $sr) {
            if ($sr['bookingid'] !== null) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Seat ' . $sr['seat_number'] . ' is reserved for a booking'];
            }
            if ($sr['attendeeid'] !== null) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Seat ' . $sr['seat_number'] . ' is already assigned'];
            }
        }

        $att_in = implode(',', array_fill(0, count($attendees), '?'));
        $att_rows = $this->db->query(
            "SELECT attendeeid FROM {$this->_attendee}
             WHERE attendeeid IN ({$att_in}) AND registrationid = ? AND status IN (0, 1)
             FOR UPDATE",
            array_merge($attendees, [$registrationid])
        )->result_array();

        if (count($att_rows) !== count($attendees)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Invalid attendees (must belong to this registration and not be cancelled)'];
        }

        /* Pindah kursi: lepas dulu kursi lama attendee ini */
        $this->db->query(
            "UPDATE {$this->_seat}
             SET attendeeid = NULL, registrationid = NULL, assigned_by = NULL, assigned_date = NULL
             WHERE attendeeid IN ({$att_in})",
            $attendees
        );

        $now = date('Y-m-d H:i:s');
        foreach ($attendees as $idx => $aid) {
            $upd = $this->db->where('floor_id', $floor_id)
                ->where('seat_number', $seats[$idx])
                ->update($this->_seat, [
                    'attendeeid' => $aid,
                    'registrationid' => $registrationid,
                    'assigned_by' => $admin_id !== null ? (int) $admin_id : null,
                    'assigned_date' => $now,
                ]);
            if (!$upd) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Failed to assign seat ' . $seats[$idx]];
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to assign seats. Please try again.'];
        }

        $this->db->trans_commit();
        return [
            'success' => true,
            'message' => count($attendees) . ' seat(s) assigned',
            'data' => ['pairs' => array_combine($attendees, $seats)],
        ];
    }

    public function release_seats($floor_id, $seat_numbers, $registrationid = null)
    {
        $floor_id = (int) $floor_id;
        $seats = array_values(array_unique(array_filter(array_map('intval', (array) $seat_numbers))));

        if (!$floor_id || !$seats) {
            return ['success' => false, 'message' => 'Floor and seats are required'];
        }

        $this->db->where('floor_id', $floor_id);
        $this->db->where_in('seat_number', $seats);
        if ($registrationid !== null) {
            $this->db->where('registrationid', (int) $registrationid);
        }
        $this->db->where('attendeeid IS NOT NULL', null, false);
        $this->db->update($this->_seat, [
            'attendeeid' => null,
            'registrationid' => null,
            'assigned_by' => null,
            'assigned_date' => null,
        ]);
        $affected = $this->db->affected_rows();

        return [
            'success' => true,
            'message' => $affected . ' seat(s) released',
            'data' => ['released' => (int) $affected],
        ];
    }

    public function release_attendee_seats($attendee_ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $attendee_ids))));
        if (!$ids) {
            return ['success' => true, 'message' => 'OK', 'data' => ['released' => 0]];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $this->db->query(
            "UPDATE {$this->_seat}
             SET attendeeid = NULL, registrationid = NULL, assigned_by = NULL, assigned_date = NULL
             WHERE attendeeid IN ({$in})",
            $ids
        );

        return ['success' => true, 'message' => 'OK', 'data' => ['released' => (int) $this->db->affected_rows()]];
    }
}
