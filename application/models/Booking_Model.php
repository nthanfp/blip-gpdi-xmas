<?php

class Booking_Model extends CI_Model
{
    private $_table = 'act_xmas_booking';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Global_Model');
        $this->load->helper('global');
    }

    private function current_user_id()
    {
        $CI =& get_instance();
        if (!isset($CI->Auth_Model)) {
            $CI->load->model('Auth_Model');
        }
        $current_user = $CI->Auth_Model->current_user();
        return $current_user ? $current_user->mst_adminid : null;
    }

    public function rules($mode = 'create')
    {
        return [
            [
                'field' => 'name',
                'label' => 'Name',
                'rules' => 'required|max_length[100]'
            ],
            [
                'field' => 'floor',
                'label' => 'Floor',
                'rules' => 'required|integer'
            ],
            [
                'field' => 'seats',
                'label' => 'Seats',
                'rules' => 'required|integer|greater_than[0]'
            ],
            [
                'field' => 'type',
                'label' => 'Type',
                'rules' => 'required|in_list[private,public]'
            ],
            [
                'field' => 'max_responses',
                'label' => 'Max Responses',
                'rules' => 'integer|greater_than[0]'
            ],
            [
                'field' => 'phone',
                'label' => 'Phone',
                'rules' => 'max_length[20]'
            ],
            [
                'field' => 'keterangan',
                'label' => 'Notes',
                'rules' => 'required|max_length[255]'
            ]
        ];
    }

    /* Kursi yang di-hold 1 booking: private = seats; public = seats × max_responses */
    public function held_seats($seats, $type, $max_responses)
    {
        $seats = (int) $seats;
        if ($type === 'public') {
            $max = max(1, (int) $max_responses);
            return $seats * $max;
        }
        return $seats;
    }

    private function has_type_columns()
    {
        return $this->db->field_exists('type', $this->_table)
            && $this->db->field_exists('max_responses', $this->_table);
    }

    /* Total kursi yang ditahan (booking aktif) per lantai => [floor => seats] */
    public function booked_by_floor($exclude_bookingid = null)
    {
        if (!$this->db->table_exists($this->_table)) {
            return [];
        }

        if ($this->has_type_columns()) {
            $sql = 'SELECT floor, COALESCE(SUM(
                        CASE WHEN type = \'public\' AND max_responses > 0
                             THEN seats * max_responses
                             ELSE seats END
                    ), 0) AS seats
                    FROM ' . $this->_table . '
                    WHERE status = 0';
        } else {
            $sql = 'SELECT floor, COALESCE(SUM(seats), 0) AS seats
                    FROM ' . $this->_table . '
                    WHERE status = 0';
        }
        $bind = [];

        if ($exclude_bookingid !== null) {
            $sql .= ' AND bookingid <> ?';
            $bind[] = (int) $exclude_bookingid;
        }

        $sql .= ' GROUP BY floor';

        $rows = $this->db->query($sql, $bind)->result();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r->floor] = (int) $r->seats;
        }
        return $map;
    }

    /* Response undangan (public: banyak; private: ≤1) */
    public function responses($bookingid)
    {
        if (!$this->db->table_exists('act_xmas_booking_response')) {
            return [];
        }
        return $this->db->query(
            'SELECT responseid, name, phone, seats, created_date
             FROM act_xmas_booking_response
             WHERE bookingid = ?
             ORDER BY responseid ASC',
            [(int) $bookingid]
        )->result();
    }

    public function response_count($bookingid)
    {
        if (!$this->db->table_exists('act_xmas_booking_response')) {
            return 0;
        }
        return (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM act_xmas_booking_response WHERE bookingid = ?',
            [(int) $bookingid]
        )->row()->c;
    }

    /* Kapasitas responden: private = 1; public = max_responses */
    public function max_respondents($type, $max_responses)
    {
        if ($type === 'public') {
            return max(1, (int) $max_responses);
        }
        return 1;
    }

    private function normalize_type_input(array $input)
    {
        $type = strtolower(trim((string) ($input['type'] ?? 'private')));
        if (!in_array($type, ['private', 'public'], true)) {
            $type = 'private';
        }
        $max = null;
        if ($type === 'public') {
            $max = (int) ($input['max_responses'] ?? 0);
            if ($max < 1) {
                return ['error' => 'Max Responses must be at least 1 for Public booking.'];
            }
        }
        return ['type' => $type, 'max_responses' => $max];
    }

    /* Jemaat terdaftar (bukan cancelled) per lantai => [floor => people] */
    private function registered_by_floor()
    {
        $rows = $this->db->query(
            'SELECT r.floor, COUNT(a.attendeeid) AS people
             FROM act_xmas_registration r
             JOIN act_xmas_attendee a ON a.registrationid = r.registrationid
             WHERE r.status <> 2 AND a.status <> 2
             GROUP BY r.floor'
        )->result();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r->floor] = (int) $r->people;
        }
        return $map;
    }

    public function data_list($page = 1, $per_page = 10, $search = '', $floor = '', $status = '0', $tag = '', $sort_by = 'tag', $sort_order = 'asc')
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        /* Select eksplisit: b.name dan f.name sama-sama kolom "name" —
           SELECT * membuat nama floor menimpa nama booking (collision). */
        $has_type = $this->has_type_columns();
        $resp_join = $this->db->table_exists('act_xmas_booking_response') ? 'LEFT JOIN act_xmas_booking_response br ON br.bookingid = b.bookingid' : '';
        $resp_cols = $resp_join !== ''
            ? ', COUNT(br.responseid) AS response_count, COALESCE(SUM(br.seats), 0) AS filled_seats'
            : ', 0 AS response_count, 0 AS filled_seats';
        $type_cols = $has_type ? ', b.type, b.max_responses' : ", 'private' AS type, NULL AS max_responses";
        /* Jumlah kursi fisik yang sudah di-assign di Seating Layout */
        $assigned_cols = ', (SELECT COUNT(*) FROM act_seating_seat s WHERE s.bookingid = b.bookingid) AS assigned_seats';

        $this->db->select('b.*, f.name AS floor_name' . $type_cols . $resp_cols . $assigned_cols, false);
        $this->db->from($this->_table . ' b');
        $this->db->join('set_xmas_floor f', 'f.floor = b.floor', 'left');
        if ($resp_join !== '') {
            $this->db->join('act_xmas_booking_response br', 'br.bookingid = b.bookingid', 'left');
        }

        if ($search !== '') {
            $this->db->group_start()
                ->like('b.name', $search)
                ->or_like('b.phone', $search)
                ->or_like('b.keterangan', $search)
                ->or_like('f.name', $search)
                ->group_end();
        }

        if ($floor !== '' && $floor !== null) {
            $this->db->where('b.floor', (int) $floor);
        }

        /* Status: '' = all; '0'|'1' = filter (default Active dari controller) */
        if ($status === '' || $status === null) {
            /* tampilkan semua */
        } elseif ((string) $status === '1') {
            $this->db->where('b.status', 1);
        } else {
            $this->db->where('b.status', 0);
        }

        if ($tag !== '' && $tag !== null) {
            $this->db->where('b.tag', $tag);
        }

        $total = $this->db->count_all_results('', false);

        $sortable = [
            'type' => 'b.type',
            'floor' => 'b.floor',
            'seats' => 'b.seats',
            'tag' => 'b.tag',
            'name' => 'b.name',
            'phone' => 'b.phone',
            'keterangan' => 'b.keterangan',
            'status' => 'b.status',
            'modified' => 'b.modified_date',
        ];
        $order_field = $sortable[$sort_by] ?? 'b.tag';
        $order_dir = strtolower((string) $sort_order) === 'desc' ? 'DESC' : 'ASC';

        $this->db->group_by('b.bookingid');
        /* tag null diurutkan paling akhir saat ASC (MySQL default: NULL dulu) */
        if ($order_field === 'b.tag') {
            $this->db->order_by('b.tag IS NULL', 'ASC', false);
        }
        $this->db->order_by($order_field, $order_dir);
        $this->db->order_by('b.bookingid', 'DESC');
        $this->db->limit($per_page, $offset);
        $rows = $this->db->get()->result();

        return [
            'success' => true,
            'message' => 'Booking retrieved successfully',
            'data' => $rows,
            'pagination' => [
                'page' => $page,
                'per_page' => $per_page,
                'total' => (int) $total,
                'total_pages' => (int) ceil($total / $per_page),
                'has_prev' => $page > 1,
                'has_next' => ($page * $per_page) < $total
            ]
        ];
    }

    /* Full list (tanpa pagination) untuk print/export — filter sama dengan data_list */
    public function data_list_print($search = '', $floor = '', $status = '0', $tag = '', $sort_by = 'tag', $sort_order = 'asc')
    {
        $has_type = $this->has_type_columns();
        $type_cols = $has_type ? ', b.type, b.max_responses' : ", 'private' AS type, NULL AS max_responses";

        $this->db->select('b.*, f.name AS floor_name' . $type_cols, false);
        $this->db->from($this->_table . ' b');
        $this->db->join('set_xmas_floor f', 'f.floor = b.floor', 'left');

        if ($search !== '') {
            $this->db->group_start()
                ->like('b.name', $search)
                ->or_like('b.phone', $search)
                ->or_like('b.keterangan', $search)
                ->or_like('f.name', $search)
                ->group_end();
        }
        if ($floor !== '' && $floor !== null) {
            $this->db->where('b.floor', (int) $floor);
        }
        if ($status === '' || $status === null) {
            /* all */
        } elseif ((string) $status === '1') {
            $this->db->where('b.status', 1);
        } else {
            $this->db->where('b.status', 0);
        }
        if ($tag !== '' && $tag !== null) {
            $this->db->where('b.tag', $tag);
        }

        $sortable = [
            'type' => 'b.type',
            'floor' => 'b.floor',
            'seats' => 'b.seats',
            'tag' => 'b.tag',
            'name' => 'b.name',
            'phone' => 'b.phone',
            'keterangan' => 'b.keterangan',
            'status' => 'b.status',
            'modified' => 'b.modified_date',
        ];
        $order_field = $sortable[$sort_by] ?? 'b.tag';
        $order_dir = strtolower((string) $sort_order) === 'desc' ? 'DESC' : 'ASC';
        if ($order_field === 'b.tag') {
            $this->db->order_by('b.tag IS NULL', 'ASC', false);
        }
        $this->db->order_by($order_field, $order_dir);
        $this->db->order_by('b.bookingid', 'DESC');

        $rows = $this->db->get()->result();

        return ['success' => true, 'message' => 'OK', 'data' => $rows];
    }

    /* Daftar tag unik (untuk filter dropdown) */
    public function data_tags()
    {
        $rows = $this->db->query(
            "SELECT DISTINCT tag FROM " . $this->_table . "
             WHERE tag IS NOT NULL AND tag <> ''
             ORDER BY tag ASC"
        )->result();
        $tags = [];
        foreach ($rows as $r) {
            $tags[] = $r->tag;
        }
        return ["success" => true, "data" => $tags];
    }

    public function data_new(array $input)
    {
        $floor = (int) ($input['floor'] ?? 0);
        $seats = (int) ($input['seats'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $keterangan = trim((string) ($input['keterangan'] ?? ''));
        $tag = trim((string) ($input['tag'] ?? ''));
        $status = !empty($input['status']) ? 1 : 0;

        $norm = $this->normalize_type_input($input);
        if (isset($norm['error'])) {
            return ['success' => false, 'message' => $norm['error']];
        }
        $type = $norm['type'];
        $max_responses = $norm['max_responses'];

        if ($name === '' || mb_strlen($name) > 100) {
            return ['success' => false, 'message' => 'Name is required (max 100 characters).'];
        }
        if ($phone !== '' && mb_strlen($phone) > 20) {
            return ['success' => false, 'message' => 'Phone must be max 20 characters.'];
        }
        if ($keterangan === '' || mb_strlen($keterangan) > 255) {
            return ['success' => false, 'message' => 'Notes are required (max 255 characters).'];
        }
        if ($tag !== '' && mb_strlen($tag) > 50) {
            return ['success' => false, 'message' => 'Tag must be max 50 characters.'];
        }
        if ($seats < 1) {
            return ['success' => false, 'message' => 'Number of seats must be at least 1.'];
        }

        $held = $this->held_seats($seats, $type, $max_responses);

        $this->db->trans_begin();

        $floor_row = $this->db->query(
            'SELECT floor, name, capacity FROM set_xmas_floor WHERE floor = ? FOR UPDATE',
            [$floor]
        )->row();

        if (!$floor_row) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Floor not found.'];
        }

        if ($status === 0) {
            $registered_map = $this->registered_by_floor();
            $booked_map = $this->booked_by_floor();
            $registered = $registered_map[$floor] ?? 0;
            $booked = $booked_map[$floor] ?? 0;
            $remaining = max(0, (int) $floor_row->capacity - $registered - $booked);

            if ($held > $remaining) {
                $this->db->trans_rollback();
                return [
                    'success' => false,
                    'message' => 'Remaining quota for ' . $floor_row->name . ' is only ' . $remaining . ' seat(s). Booking requires ' . $held . ' seat(s) (' . ($type === 'public' ? 'seats × max responses' : 'seats') . ') and cannot exceed the remaining quota.'
                ];
            }
        }

        $bookingid = $this->Global_Model->get_autoid_seq($this->_table);
        if ($bookingid === null) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to generate booking ID.'];
        }

        $admin_id = $this->current_user_id();

        $insert = [
            'bookingid' => $bookingid,
            'floor' => $floor,
            'seats' => $seats,
            'name' => $name,
            'phone' => $phone !== '' ? $phone : null,
            'keterangan' => $keterangan,
            'tag' => $tag !== '' ? $tag : null,
            'status' => $status,
            'created_by' => $admin_id,
            'created_date' => date('Y-m-d H:i:s')
        ];
        if ($this->has_type_columns()) {
            $insert['type'] = $type;
            $insert['max_responses'] = $max_responses;
        }
        $insert = $this->db->insert($this->_table, $insert);

        if (!$insert || $this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to save booking.'];
        }

        $this->db->trans_commit();

        return ['success' => true, 'message' => 'Booking added successfully'];
    }

    public function data_edit($id)
    {
        $item = $this->db->get_where($this->_table, ['bookingid' => (int) $id])->row();

        if (!$item) {
            return ['success' => false, 'message' => 'Booking not found.'];
        }

        return ['success' => true, 'message' => 'Booking retrieved successfully', 'data' => $item];
    }

    public function data_update($id, array $input)
    {
        $id = (int) $id;
        $item = $this->db->get_where($this->_table, ['bookingid' => $id])->row();
        if (!$item) {
            return ['success' => false, 'message' => 'Booking not found'];
        }

        $floor = (int) ($input['floor'] ?? 0);
        $seats = (int) ($input['seats'] ?? 0);
        $name = trim((string) ($input['name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $keterangan = trim((string) ($input['keterangan'] ?? ''));
        $tag = trim((string) ($input['tag'] ?? ''));
        $status = !empty($input['status']) ? 1 : 0;

        $has_type = $this->has_type_columns();
        if ($has_type) {
            $norm = $this->normalize_type_input($input);
            if (isset($norm['error'])) {
                return ['success' => false, 'message' => $norm['error']];
            }
            $type = $norm['type'];
            $max_responses = $norm['max_responses'];
        } else {
            $type = 'private';
            $max_responses = null;
        }

        if ($name === '' || mb_strlen($name) > 100) {
            return ['success' => false, 'message' => 'Name is required (max 100 characters).'];
        }
        if ($phone !== '' && mb_strlen($phone) > 20) {
            return ['success' => false, 'message' => 'Phone must be max 20 characters.'];
        }
        if ($keterangan === '' || mb_strlen($keterangan) > 255) {
            return ['success' => false, 'message' => 'Notes are required (max 255 characters).'];
        }
        if ($tag !== '' && mb_strlen($tag) > 50) {
            return ['success' => false, 'message' => 'Tag must be max 50 characters.'];
        }
        if ($seats < 1) {
            return ['success' => false, 'message' => 'Number of seats must be at least 1.'];
        }

        $held = $this->held_seats($seats, $type, $max_responses);

        /* Kursi yang sudah di-assign di Seating Layout tidak boleh dilepas diam-diam */
        $assigned = (int) $this->db->where('bookingid', $id)->count_all_results('act_seating_seat');
        if ($held < $assigned) {
            return [
                'success' => false,
                'message' => 'This booking already has ' . $assigned . ' seat(s) assigned in Seating Layout. Cannot reduce held quota to ' . $held . ' — release the seats first.'
            ];
        }

        /* Response private ≤1; public ≤ max_responses */
        $rc = $this->response_count($id);
        $max_resp = $this->max_respondents($type, $max_responses);
        if ($rc > $max_resp) {
            return [
                'success' => false,
                'message' => 'This booking already has ' . $rc . ' response(s). Cannot lower the limit below that (current limit ' . $max_resp . ').'
            ];
        }

        $this->db->trans_begin();

        $floor_row = $this->db->query(
            'SELECT floor, name, capacity FROM set_xmas_floor WHERE floor = ? FOR UPDATE',
            [$floor]
        )->row();

        if (!$floor_row) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Floor not found.'];
        }

        if ($status === 0) {
            $registered_map = $this->registered_by_floor();
            $booked_map = $this->booked_by_floor($id);
            $registered = $registered_map[$floor] ?? 0;
            $booked = $booked_map[$floor] ?? 0;
            $remaining = max(0, (int) $floor_row->capacity - $registered - $booked);

            if ($held > $remaining) {
                $this->db->trans_rollback();
                return [
                    'success' => false,
                    'message' => 'Remaining quota for ' . $floor_row->name . ' is only ' . $remaining . ' seat(s). Booking requires ' . $held . ' seat(s) and cannot exceed the remaining quota.'
                ];
            }
        }

        /* Admin id diambil SEBELUM where() diset — current_user() menjalankan query
           sendiri; jika dipanggil saat Query Builder masih punya where pending,
           where itu ikut ter-compile ke query mst_admin (error 1054). */
        $admin_id = $this->current_user_id();

        $update_data = [
            'floor' => $floor,
            'seats' => $seats,
            'name' => $name,
            'phone' => $phone !== '' ? $phone : null,
            'keterangan' => $keterangan,
            'tag' => $tag !== '' ? $tag : null,
            'status' => $status,
            'modified_by' => $admin_id,
            'modified_date' => date('Y-m-d H:i:s')
        ];
        if ($has_type) {
            $update_data['type'] = $type;
            $update_data['max_responses'] = $max_responses;
        }

        $update = $this->db->where('bookingid', $id)->update($this->_table, $update_data);

        if (!$update || $this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to update booking.'];
        }

        /* Booking dibatalkan -> lepas semua kursi yang ditahan di Seating Layout */
        if ($status === 1) {
            $this->db->where('bookingid', $id);
            $this->db->update('act_seating_seat', [
                'bookingid' => null,
                'assigned_by' => null,
                'assigned_date' => null,
            ]);
        }

        $this->db->trans_commit();

        return ['success' => true, 'message' => 'Booking updated successfully'];
    }

    public function data_delete($id)
    {
        $item = $this->db->get_where($this->_table, ['bookingid' => (int) $id])->row();
        if (!$item) {
            return ['success' => false, 'message' => 'Booking not found.'];
        }

        $delete = $this->db->delete($this->_table, ['bookingid' => (int) $id]);

        return [
            'success' => (bool) $delete,
            'message' => $delete ? 'Booking deleted successfully.' : 'Failed to delete booking.'
        ];
    }

    /* Hapus 1 response attendance; sinkron confirmed_count di booking */
    public function delete_response($responseid, $bookingid)
    {
        $responseid = (int) $responseid;
        $bookingid = (int) $bookingid;
        if ($responseid <= 0 || $bookingid <= 0) {
            return ['success' => false, 'message' => 'Invalid response ID.'];
        }
        if (!$this->db->table_exists('act_xmas_booking_response')) {
            return ['success' => false, 'message' => 'Response table not found.'];
        }

        $row = $this->db->get_where('act_xmas_booking_response', [
            'responseid' => $responseid,
            'bookingid' => $bookingid
        ])->row();
        if (!$row) {
            return ['success' => false, 'message' => 'Response not found.'];
        }

        $this->db->trans_begin();
        $this->db->delete('act_xmas_booking_response', ['responseid' => $responseid]);

        $sum = (int) $this->db->query(
            'SELECT COALESCE(SUM(seats), 0) AS s FROM act_xmas_booking_response WHERE bookingid = ?',
            [$bookingid]
        )->row()->s;

        $update = ['confirmed_count' => $sum > 0 ? $sum : null];
        if ($sum === 0) {
            $update['confirmed_date'] = null;
        }
        $this->db->where('bookingid', $bookingid)->update($this->_table, $update);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to delete response.'];
        }
        $this->db->trans_commit();

        return [
            'success' => true,
            'message' => 'Attendance entry removed.',
            'data' => ['filled' => $this->response_count($bookingid)]
        ];
    }

    /* Kosongkan semua response 1 booking */
    public function clear_responses($bookingid)
    {
        $bookingid = (int) $bookingid;
        if ($bookingid <= 0) {
            return ['success' => false, 'message' => 'Invalid booking ID.'];
        }
        if (!$this->db->table_exists('act_xmas_booking_response')) {
            return ['success' => false, 'message' => 'Response table not found.'];
        }

        $this->db->trans_begin();
        $this->db->delete('act_xmas_booking_response', ['bookingid' => $bookingid]);
        $this->db->where('bookingid', $bookingid)->update($this->_table, [
            'confirmed_count' => null,
            'confirmed_date' => null
        ]);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to clear responses.'];
        }
        $this->db->trans_commit();

        return ['success' => true, 'message' => 'All attendance entries cleared.'];
    }

    /* Ubah status banyak booking sekaligus (0=Active, 1=Cancelled).
       Cancelled → kursi di Seating Layout dilepas; Active → cek sisa kuota per lantai. */
    public function data_bulk_status(array $ids, $status)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return ['success' => false, 'message' => 'No bookings selected.'];
        }
        $status = $status ? 1 : 0;

        if (!$this->db->table_exists($this->_table)) {
            return ['success' => false, 'message' => 'Booking table not found.'];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT bookingid, floor, seats, status FROM {$this->_table} WHERE bookingid IN ({$in})";
        if ($this->has_type_columns()) {
            $sql = "SELECT bookingid, floor, seats, status, type, max_responses FROM {$this->_table} WHERE bookingid IN ({$in})";
        }
        $rows = $this->db->query($sql, $ids)->result();

        if (!$rows) {
            return ['success' => false, 'message' => 'Bookings not found.'];
        }

        /* Reactivasi (status 0): pastikan total kursi baru per lantai masih muat sisa kuota */
        if ($status === 0) {
            $add = [];
            foreach ($rows as $r) {
                if ((int) $r->status === 0) continue;
                $f = (int) $r->floor;
                $type = isset($r->type) ? $r->type : 'private';
                $maxr = isset($r->max_responses) ? $r->max_responses : null;
                $add[$f] = ($add[$f] ?? 0) + $this->held_seats($r->seats, $type, $maxr);
            }

            if ($add) {
                $registered_map = $this->registered_by_floor();
                $booked_map = $this->booked_by_floor();
                $floors = $this->db->get('set_xmas_floor')->result();
                $cap = [];
                foreach ($floors as $f) {
                    $cap[(int) $f->floor] = (int) $f->capacity;
                }

                foreach ($add as $floor => $extra) {
                    if (!isset($cap[$floor])) {
                        return ['success' => false, 'message' => 'Floor ' . $floor . ' not found.'];
                    }
                    $registered = $registered_map[$floor] ?? 0;
                    $booked = $booked_map[$floor] ?? 0;
                    $remaining = max(0, $cap[$floor] - $registered - $booked);
                    if ($extra > $remaining) {
                        $fname = '';
                        foreach ($floors as $f) {
                            if ((int) $f->floor === $floor) { $fname = $f->name; break; }
                        }
                        return [
                            'success' => false,
                            'message' => 'Remaining quota for ' . ($fname ?: ('Floor ' . $floor)) . ' is only ' .
                                $remaining . ' seat(s) — cannot reactivate ' . $extra . ' seat(s) at once.'
                        ];
                    }
                }
            }
        }

        $admin_id = $this->current_user_id();
        $now = date('Y-m-d H:i:s');

        $this->db->trans_begin();

        $update = $this->db->where_in('bookingid', $ids)->update($this->_table, [
            'status' => $status,
            'modified_by' => $admin_id,
            'modified_date' => $now
        ]);

        if (!$update || $this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to update booking status.'];
        }

        if ($status === 1) {
            $this->db->where_in('bookingid', $ids);
            $this->db->update('act_seating_seat', [
                'bookingid' => null,
                'assigned_by' => null,
                'assigned_date' => null,
            ]);
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to update booking status.'];
        }

        $this->db->trans_commit();

        $label = $status === 1 ? 'cancelled' : 'activated';
        return ['success' => true, 'message' => count($ids) . ' booking(s) ' . $label . '.'];
    }
}
