<?php

class Registration_Model extends CI_Model
{
    private $_table = 'act_xmas_registration';
    private $_attendee = 'act_xmas_attendee';
    private static $_sec_cache = [];

    /* Pindahan tampilan (UI saja — penempatan fisik di DB tidak berubah), 1 sumber untuk
       layout.php + semua pemakai seat_sec_map (print, list, detail, export, tiket).
       Format: [anchor, [seat_pindahan…]] — seat pindahan tampil di kanan anchor,
       secondary lanjut alur section D (counter asli tetap jalan). */
    public static function display_moves($floor_id)
    {
        $floor_id = (int) $floor_id;
        if ($floor_id !== 1) {
            return [];
        }
        return [
            [284, [299, 300, 301]],
            [303, [304, 305, 306]],
        ];
    }

    /* Peta seat_number -> kode sekunder (A1, B2, …) — meniru logika seating_render_rows di layout.php */
    public function seat_sec_map($floor_id)
    {
        $floor_id = (int) $floor_id;
        if ($floor_id <= 0) {
            return [];
        }
        if (isset(self::$_sec_cache[$floor_id])) {
            return self::$_sec_cache[$floor_id];
        }

        $map = [];
        $letter_offset = ($floor_id === 2) ? 6 : 0; /* floor1 A–D; floor2 G–I, row no_aisle = J */
        $floor = $this->db->get_where('act_seating_floor', ['id' => $floor_id])->row();
        if (!$floor) {
            return $map;
        }

        /* Set seat pindahan + anchor (lihat display_moves) */
        $moved_set = [];
        foreach (self::display_moves($floor_id) as $_mv) {
            foreach ((array) ($_mv[1] ?? []) as $_sn) {
                $moved_set[(int) $_sn] = true;
            }
        }

        $n = (int) $floor->start_number;
        $sec_counters = [];
        $rows = $this->db->order_by('sort_order')
            ->get_where('act_seating_row', ['floor_id' => $floor_id])
            ->result_array();

        foreach ($rows as $row) {
            $reverse = (((int) $row['sort_order']) % 2 === 0) && empty($row['force_forward']);
            $row_no_aisle = !empty($row['no_aisle']);

            $section = 0;
            $visual = []; /* sec_idx per seat, urutan visual kiri->kanan */
            $slots = $this->db->order_by('sort_order')
                ->get_where('act_seating_slot', ['row_id' => $row['id']])
                ->result_array();
            foreach ($slots as $sl) {
                if ($sl['type'] === 'aisle') {
                    $section++;
                } elseif ($sl['type'] === 'seat') {
                    $cnt = (int) $sl['seat_count'];
                    for ($s = 0; $s < $cnt; $s++) {
                        $visual[] = $row_no_aisle ? 9 : ($section + $letter_offset);
                    }
                }
            }

            $count = count($visual);
            if ($count === 0) {
                continue;
            }
            $row_last = $n + $count - 1;
            foreach ($visual as $i => $sec_idx) {
                $no = $reverse ? ($row_last - $i) : ($n + $i);
                $letter = chr(65 + min($sec_idx, 25));
                $sec_counters[$sec_idx] = ($sec_counters[$sec_idx] ?? 0) + 1; /* counter asli tetap jalan (A72… dst tidak bergeser) */
                $map[$no] = $letter . $sec_counters[$sec_idx];
                if (isset($moved_set[$no])) {
                    /* seat pindahan: secondary lanjut alur section D (D74, D75, …) */
                    $d_idx = 3 + $letter_offset;
                    $sec_counters[$d_idx] = ($sec_counters[$d_idx] ?? 0) + 1;
                    $map[$no] = chr(65 + min($d_idx, 25)) . $sec_counters[$d_idx];
                }
            }
            $n += $count;
        }

        self::$_sec_cache[$floor_id] = $map;
        return $map;
    }

    public function data_list($page = 1, $per_page = 10, $search = '', $floor = '', $status = '', $sort_by = 'date', $sort_order = 'desc')
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;
        $search = trim((string) $search);

        $sortable = [
            'code'      => 'r.ref_code',
            'phone'     => 'r.phone',
            'floor'     => 'r.floor',
            'attendees' => 'attendee_count',
            'status'    => 'confirmed_count',
            'date'      => 'r.created_date',
        ];
        $orderField = $sortable[$sort_by] ?? 'r.created_date';
        $orderDir = strtolower((string) $sort_order) === 'asc' ? 'ASC' : 'DESC';

        $where = [];
        $binds = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.phone LIKE ? OR r.ref_code LIKE ? OR EXISTS (SELECT 1 FROM ' . $this->_attendee . ' ax WHERE ax.registrationid = r.registrationid AND ax.name LIKE ?))';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }
        if ($floor !== '' && $floor !== null) {
            $where[] = 'r.floor = ?';
            $binds[] = (int) $floor;
        }
        if ($status !== '' && $status !== null) {
            $where[] = 'r.status = ?';
            $binds[] = (int) $status;
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = $this->db->query(
            'SELECT COUNT(*) AS total FROM ' . $this->_table . ' r' . $whereSql,
            $binds
        )->row()->total;

        $sql = 'SELECT r.registrationid, r.phone, r.floor, r.status, r.ref_code, r.created_date,
                       f.name AS floor_name,
                       COUNT(CASE WHEN a.status <> 2 THEN a.attendeeid END) AS attendee_count,
                       SUM(CASE WHEN a.status = 1 THEN 1 ELSE 0 END) AS confirmed_count,
                       GROUP_CONCAT(CASE WHEN a.status <> 2 THEN a.name END ORDER BY a.is_primary DESC, a.attendeeid ASC SEPARATOR ", ") AS attendee_names
                FROM ' . $this->_table . ' r
                LEFT JOIN set_xmas_floor f ON f.floor = r.floor
                LEFT JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid'
            . $whereSql . '
                GROUP BY r.registrationid
                ORDER BY ' . $orderField . ' ' . $orderDir . ', r.registrationid DESC
                LIMIT ' . $per_page . ' OFFSET ' . $offset;

        $rows = $this->db->query($sql, $binds)->result();

        return [
            'success' => true,
            'message' => 'Registration data retrieved successfully',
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

    public function data_list_people($page = 1, $per_page = 10, $search = '', $floor = '', $status = '', $sort_by = 'date', $sort_order = 'desc', $age_min = '', $age_max = '')
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;
        $search = trim((string) $search);

        $sortable = [
            'code'   => 'r.ref_code',
            'phone'  => 'r.phone',
            'floor'  => 'r.floor',
            'name'   => 'a.name',
            'age'    => 'a.age',
            'seat'   => 's.seat_number',
            'status' => 'a.status',
            'date'   => 'r.created_date',
        ];
        $orderField = $sortable[$sort_by] ?? 'r.created_date';
        $orderDir = strtolower((string) $sort_order) === 'asc' ? 'ASC' : 'DESC';

        $where = ['1 = 1'];
        $binds = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.phone LIKE ? OR r.ref_code LIKE ? OR a.name LIKE ?)';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }
        if ($floor !== '' && $floor !== null) {
            $where[] = 'r.floor = ?';
            $binds[] = (int) $floor;
        }
        if ($status !== '' && $status !== null) {
            $where[] = 'a.status = ?';
            $binds[] = (int) $status;
        }
        if ($age_min !== '' && $age_min !== null && is_numeric($age_min)) {
            $where[] = 'a.age >= ?';
            $binds[] = (int) $age_min;
        }
        if ($age_max !== '' && $age_max !== null && is_numeric($age_max)) {
            $where[] = 'a.age <= ?';
            $binds[] = (int) $age_max;
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $total = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM ' . $this->_attendee . ' a
             JOIN ' . $this->_table . ' r ON r.registrationid = a.registrationid' . $whereSql,
            $binds
        )->row()->total;

        $sql = 'SELECT a.attendeeid, a.name, a.age, a.status, a.is_primary,
                       r.registrationid, r.phone, r.floor, r.ref_code, r.created_date,
                       s.seat_number
                FROM ' . $this->_attendee . ' a
                JOIN ' . $this->_table . ' r ON r.registrationid = a.registrationid
                LEFT JOIN act_seating_seat s ON s.attendeeid = a.attendeeid'
            . $whereSql . '
                ORDER BY ' . $orderField . ' ' . $orderDir . ', r.registrationid DESC, a.is_primary DESC, a.attendeeid ASC
                LIMIT ' . $per_page . ' OFFSET ' . $offset;

        $rows = $this->db->query($sql, $binds)->result();

        /* Sisipkan kode sekunder seat (A1, B2, …) per floor */
        $maps = [];
        foreach ($rows as $row) {
            if ($row->seat_number === null || $row->seat_number === '') {
                $row->seat_sec = null;
                continue;
            }
            $fid = (int) $row->floor;
            if (!isset($maps[$fid])) {
                $maps[$fid] = $this->seat_sec_map($fid);
            }
            $row->seat_sec = $maps[$fid][(int) $row->seat_number] ?? null;
        }

        return [
            'success' => true,
            'message' => 'Attendee data retrieved successfully',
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

    /* Full people list (no pagination) for print/export. Same filters as data_list_people.
       Print selalu urut A-Z by nama (arg sort_by/sort_order diabaikan). */
    public function data_list_print_people($search = '', $floor = '', $status = '', $sort_by = 'date', $sort_order = 'desc')
    {
        $search = trim((string) $search);

        $where = ['1 = 1'];
        $binds = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.phone LIKE ? OR r.ref_code LIKE ? OR a.name LIKE ?)';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }
        if ($floor !== '' && $floor !== null) {
            $where[] = 'r.floor = ?';
            $binds[] = (int) $floor;
        }
        if ($status !== '' && $status !== null) {
            $where[] = 'a.status = ?';
            $binds[] = (int) $status;
        }

        $sql = 'SELECT a.attendeeid, a.name, a.age, a.status, a.is_primary,
                       r.registrationid, r.phone, r.floor, r.ref_code, r.created_date
                FROM ' . $this->_attendee . ' a
                JOIN ' . $this->_table . ' r ON r.registrationid = a.registrationid
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.name ASC, r.registrationid DESC, a.is_primary DESC, a.attendeeid ASC';

        $rows = $this->db->query($sql, $binds)->result();

        return [
            'success' => true,
            'message' => 'Attendee data retrieved successfully',
            'data' => $rows,
        ];
    }

    /* Full group list (no pagination) for print/export. Same filters as data_list.
       Tiap baris registration disertai daftar attendee (is_primary DESC, attendeeid ASC).
       Print selalu urut A-Z by nama parent/orang pertama (arg sort_by/sort_order diabaikan). */
    public function data_list_print_groups($search = '', $floor = '', $status = '', $sort_by = 'date', $sort_order = 'desc')
    {
        $search = trim((string) $search);

        $where = [];
        $binds = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.phone LIKE ? OR r.ref_code LIKE ? OR EXISTS (SELECT 1 FROM ' . $this->_attendee . ' ax WHERE ax.registrationid = r.registrationid AND ax.name LIKE ?))';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }
        if ($floor !== '' && $floor !== null) {
            $where[] = 'r.floor = ?';
            $binds[] = (int) $floor;
        }
        if ($status !== '' && $status !== null) {
            $where[] = 'r.status = ?';
            $binds[] = (int) $status;
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        /* Nama parent = attendee pertama (is_primary DESC, attendeeid ASC) */
        $sql = 'SELECT r.registrationid, r.phone, r.floor, r.status, r.ref_code, r.created_date,
                       COUNT(CASE WHEN a.status <> 2 THEN a.attendeeid END) AS attendee_count,
                       SUM(CASE WHEN a.status = 1 THEN 1 ELSE 0 END) AS confirmed_count
                FROM ' . $this->_table . ' r
                LEFT JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
                LEFT JOIN ' . $this->_attendee . ' pa ON pa.registrationid = r.registrationid
                    AND pa.attendeeid = (
                        SELECT a2.attendeeid FROM ' . $this->_attendee . ' a2
                        WHERE a2.registrationid = r.registrationid
                        ORDER BY a2.is_primary DESC, a2.attendeeid ASC
                        LIMIT 1
                    )'
            . $whereSql . '
                GROUP BY r.registrationid
                ORDER BY MIN(pa.name) ASC, r.registrationid DESC';

        $rows = $this->db->query($sql, $binds)->result();

        $byReg = [];
        foreach ($rows as $row) {
            $row->attendees = [];
            $byReg[$row->registrationid] = $row;
        }

        $ids = array_keys($byReg);
        if ($ids) {
            $atts = $this->db
                ->select('registrationid, name, age, attendeeid')
                ->where_in('registrationid', $ids)
                ->order_by('is_primary DESC, attendeeid ASC')
                ->get($this->_attendee)
                ->result();

            /* Seat per attendee */
            $seatMap = [];
            $seat_rows = $this->db->query(
                'SELECT attendeeid, seat_number FROM act_seating_seat
                 WHERE attendeeid IN (SELECT attendeeid FROM ' . $this->_attendee . ' WHERE registrationid IN (' . implode(',', array_map('intval', $ids)) . '))'
            )->result();
            foreach ($seat_rows as $sr) {
                $seatMap[(int) $sr->attendeeid] = $sr->seat_number;
            }

            foreach ($atts as $att) {
                if (isset($byReg[$att->registrationid])) {
                    $byReg[$att->registrationid]->attendees[] = (object) [
                        'name' => $att->name,
                        'age' => $att->age,
                        'seat_number' => isset($seatMap[(int) $att->attendeeid]) ? $seatMap[(int) $att->attendeeid] : null,
                    ];
                }
            }
        }

        return [
            'success' => true,
            'message' => 'Group data retrieved successfully',
            'data' => $rows,
        ];
    }

    /* Duplikat: 1 grup = 1 no HP yang punya >= 2 kode daftar berbeda
       (nama attendee digabung, supaya cukup 1x kirim WA per no HP).
       Dikelompokkan di PHP supaya bisa filter search di level grup
       dan paginasi per grup. */
    public function data_list_duplicates($page = 1, $per_page = 10, $search = '', $floor = '', $status = '', $sort_by = 'phone', $sort_order = 'asc')
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;
        $search = trim((string) $search);
        $hasStatus = $status !== '' && $status !== null;

        $where = ["r.phone <> ''"];
        $binds = [];

        if (!$hasStatus || (int) $status !== 2) {
            $where[] = 'a.status <> 2';
        }
        if ($hasStatus) {
            $where[] = 'r.status = ?';
            $binds[] = (int) $status;
        } else {
            $where[] = 'r.status <> 2';
        }
        if ($floor !== '' && $floor !== null) {
            $where[] = 'r.floor = ?';
            $binds[] = (int) $floor;
        }

        $rows = $this->db->query(
            'SELECT r.registrationid, r.phone, r.ref_code, r.floor, r.status, r.created_date, a.name
             FROM ' . $this->_table . ' r
             JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.created_date DESC, r.registrationid DESC',
            $binds
        )->result();

        $groups = [];
        foreach ($rows as $row) {
            $phone = trim((string) $row->phone);
            $norm = strtolower(trim(preg_replace('/\s+/', ' ', (string) $row->name)));
            if ($phone === '' || $norm === '') {
                continue;
            }

            if (!isset($groups[$phone])) {
                $groups[$phone] = [
                    'phone' => $phone,
                    'names' => [],
                    'latest' => $row->created_date,
                    'regs' => [],
                ];
            }
            if (!isset($groups[$phone]['names'][$norm])) {
                $groups[$phone]['names'][$norm] = trim(preg_replace('/\s+/', ' ', (string) $row->name));
            }

            $rid = (int) $row->registrationid;
            if (!isset($groups[$phone]['regs'][$rid])) {
                $groups[$phone]['regs'][$rid] = [
                    'registrationid' => $rid,
                    'ref_code' => $row->ref_code,
                    'floor' => (int) $row->floor,
                    'status' => (int) $row->status,
                    'created_date' => $row->created_date,
                ];
            }
        }

        $dupes = [];
        foreach ($groups as $g) {
            if (count($g['regs']) < 2) {
                continue;
            }

            $regs = array_values($g['regs']);
            $name = implode(', ', array_values($g['names']));

            if ($search !== '') {
                $hay = $g['phone'] . ' ' . $name . ' ' . implode(' ', array_column($regs, 'ref_code'));
                if (stripos($hay, $search) === false) {
                    continue;
                }
            }

            $dupes[] = [
                'phone' => $g['phone'],
                'name' => $name,
                'count' => count($regs),
                'latest' => $g['latest'],
                'regs' => $regs,
            ];
        }

        $sort_by = in_array($sort_by, ['total', 'phone'], true) ? $sort_by : 'total';
        $sort_order = $sort_order === 'asc' ? 'asc' : 'desc';

        usort($dupes, function ($a, $b) use ($sort_by, $sort_order) {
            $dir = $sort_order === 'asc' ? 1 : -1;
            if ($sort_by === 'phone') {
                $cmp = strcmp($a['phone'], $b['phone']) * $dir;
                if ($cmp !== 0) {
                    return $cmp;
                }
                $cmp = $b['count'] - $a['count'];
                if ($cmp !== 0) {
                    return $cmp;
                }
            } else {
                if ($a['count'] !== $b['count']) {
                    return ($a['count'] - $b['count']) * $dir;
                }
                $cmp = strcmp($a['phone'], $b['phone']);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }
            return strcmp($b['latest'], $a['latest']);
        });

        $total = count($dupes);
        $page_dupes = array_slice($dupes, $offset, $per_page);

        $rids = [];
        foreach ($page_dupes as $g) {
            foreach ($g['regs'] as $r) {
                $rids[(int) $r['registrationid']] = true;
            }
        }
        if ($rids) {
            $sql = 'SELECT registrationid, name FROM ' . $this->_attendee . '
                    WHERE registrationid IN (' . implode(',', array_keys($rids)) . ')';
            if (!$hasStatus || (int) $status !== 2) {
                $sql .= ' AND status <> 2';
            }
            $sql .= ' ORDER BY is_primary DESC, attendeeid ASC';

            $names = [];
            foreach ($this->db->query($sql)->result() as $a) {
                $names[(int) $a->registrationid][] = trim(preg_replace('/\s+/', ' ', (string) $a->name));
            }
            foreach ($page_dupes as &$g) {
                foreach ($g['regs'] as &$r) {
                    $r['attendees'] = isset($names[(int) $r['registrationid']]) ? $names[(int) $r['registrationid']] : [];
                }
                unset($r);
            }
            unset($g);
        }

        return [
            'success' => true,
            'message' => 'Duplicate registrations retrieved successfully',
            'data' => $page_dupes,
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

    public function data_detail($id)
    {
        $id = (int) $id;

        $row = $this->db->query(
            'SELECT r.registrationid, r.phone, r.floor, r.status, r.ref_code, r.ip_address, r.ua, r.created_date,
                    f.name AS floor_name, f.capacity
             FROM ' . $this->_table . ' r
             LEFT JOIN set_xmas_floor f ON f.floor = r.floor
             WHERE r.registrationid = ?',
            [$id]
        )->row();

        if (!$row) {
            return ['success' => false, 'message' => 'Registration not found'];
        }

        $row->attendees = $this->db->query(
            'SELECT a.attendeeid, a.name, a.age, a.is_primary, a.status, s.seat_number
             FROM ' . $this->_attendee . ' a
             LEFT JOIN act_seating_seat s ON s.attendeeid = a.attendeeid
             WHERE a.registrationid = ?
             ORDER BY a.is_primary DESC, a.attendeeid ASC',
            [$id]
        )->result();

        /* Kode sekunder seat per attendee (A1, B2, …) */
        $secMap = $this->seat_sec_map((int) $row->floor);
        foreach ($row->attendees as $att) {
            $att->seat_sec = ($att->seat_number !== null && $att->seat_number !== '')
                ? ($secMap[(int) $att->seat_number] ?? null)
                : null;
        }

        /* Sisa kuota lantai (dipakai UI Add Attendee) */
        $row->remaining = $this->floor_remaining((int) $row->floor);

        return ['success' => true, 'message' => 'OK', 'data' => $row];
    }

    /* Sisa kursi lantai = kapasitas − terdaftar (reg+attendee tak dibatalkan) − booking aktif.
       Rumus sama dengan form publik & data_stats. */
    private function floor_remaining($floor)
    {
        $floor = (int) $floor;
        $floor_row = $this->db->where('floor', $floor)->get('set_xmas_floor')->row();
        if (!$floor_row) {
            return 0;
        }

        $registered = (int) $this->db->query(
            'SELECT COUNT(a.attendeeid) AS people
             FROM ' . $this->_table . ' r
             JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
             WHERE r.floor = ? AND r.status <> 2 AND a.status <> 2',
            [$floor]
        )->row()->people;

        $booked = 0;
        if ($this->db->table_exists('act_xmas_booking')) {
            $this->load->model('Booking_Model');
            $bookedMap = $this->Booking_Model->booked_by_floor();
            $booked = isset($bookedMap[$floor]) ? (int) $bookedMap[$floor] : 0;
        }

        return max(0, (int) $floor_row->capacity - $registered - $booked);
    }

    /* Pindah floor registrasi (Group view). Kuota: attendee aktif target floor harus muat.
       Seat layout harus dilepas dulu (seat terikat floor). */
    public function data_change_floor($registrationid, $new_floor)
    {
        $registrationid = (int) $registrationid;
        $new_floor = (int) $new_floor;

        if (!$registrationid) {
            return ['success' => false, 'message' => 'Registration ID is required'];
        }
        if (!in_array($new_floor, [1, 2], true)) {
            return ['success' => false, 'message' => 'Invalid target floor'];
        }

        $reg = $this->db->get_where($this->_table, ['registrationid' => $registrationid])->row();
        if (!$reg) {
            return ['success' => false, 'message' => 'Registration not found'];
        }
        if ((int) $reg->floor === $new_floor) {
            return ['success' => false, 'message' => 'Registration is already on Floor ' . $new_floor];
        }

        $people = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM ' . $this->_attendee . ' WHERE registrationid = ? AND status <> 2',
            [$registrationid]
        )->row()->c;
        if ($people < 1) {
            return ['success' => false, 'message' => 'No active attendees to move'];
        }

        /* Seat fisik terikat floor — harus dilepas dulu di Seating Layout */
        $seated = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM act_seating_seat
             WHERE registrationid = ?
                OR attendeeid IN (SELECT attendeeid FROM ' . $this->_attendee . ' WHERE registrationid = ?)',
            [$registrationid, $registrationid]
        )->row()->c;
        if ($seated > 0) {
            return ['success' => false, 'message' => 'Release the ' . $seated . ' assigned seat(s) in Seating Layout before changing floor'];
        }

        $remaining = $this->floor_remaining($new_floor);
        if ($remaining < $people) {
            return [
                'success' => false,
                'message' => 'Floor ' . $new_floor . ' only has ' . $remaining . ' seat(s) remaining but this registration needs ' . $people . ' (attendee quota)'
            ];
        }

        $this->db->where('registrationid', $registrationid)->update($this->_table, ['floor' => $new_floor]);

        return [
            'success' => true,
            'message' => 'Registration moved to Floor ' . $new_floor . ' (' . $people . ' attendee(s))',
            'data' => ['floor' => $new_floor, 'people' => $people, 'remaining_after' => $remaining - $people],
        ];
    }

    public function data_add_attendee($registrationid, $name, $age)
    {
        $registrationid = (int) $registrationid;
        $name = trim((string) $name);
        $age = (int) $age;

        if (!$registrationid) {
            return ['success' => false, 'message' => 'Registration ID is required'];
        }
        if ($name === '') {
            return ['success' => false, 'message' => 'Name is required'];
        }
        if (mb_strlen($name) > 50) {
            return ['success' => false, 'message' => 'Name max 50 characters'];
        }
        if ($age < 0 || $age > 120) {
            return ['success' => false, 'message' => 'Age must be between 0 and 120'];
        }

        $reg = $this->db->where('registrationid', $registrationid)->get($this->_table)->row();
        if (!$reg) {
            return ['success' => false, 'message' => 'Registration not found'];
        }
        if ((int) $reg->status === 2) {
            return ['success' => false, 'message' => 'Cannot add attendees to a cancelled registration'];
        }

        /* Ketentuan seat: sisa kuota lantai harus masih ada */
        $remaining = $this->floor_remaining((int) $reg->floor);
        if ($remaining < 1) {
            return ['success' => false, 'message' => 'No seats remaining on Floor ' . (int) $reg->floor . ' — cannot add attendee'];
        }

        $attendee_count = $this->db->where('registrationid', $registrationid)->count_all_results($this->_attendee);

        $this->db->insert($this->_attendee, [
            'registrationid' => $registrationid,
            'name' => $name,
            'age' => $age,
            'status' => 0,
            'is_primary' => $attendee_count === 0 ? 1 : 0,
            'created_date' => date('Y-m-d H:i:s'),
        ]);

        if (!$this->db->affected_rows()) {
            return ['success' => false, 'message' => 'Failed to add attendee'];
        }

        return ['success' => true, 'message' => 'Attendee added'];
    }

    public function data_update_attendee($attendeeid, $name, $age)
    {
        $attendeeid = (int) $attendeeid;
        $name = trim((string) $name);
        $age = (int) $age;

        if (!$attendeeid) {
            return ['success' => false, 'message' => 'Attendee ID is required'];
        }
        if ($name === '') {
            return ['success' => false, 'message' => 'Name is required'];
        }
        if (mb_strlen($name) > 50) {
            return ['success' => false, 'message' => 'Name max 50 characters'];
        }
        if ($age < 0 || $age > 120) {
            return ['success' => false, 'message' => 'Age must be between 0 and 120'];
        }

        $exists = $this->db->where('attendeeid', $attendeeid)->count_all_results($this->_attendee);
        if (!$exists) {
            return ['success' => false, 'message' => 'Attendee not found'];
        }

        $this->db->where('attendeeid', $attendeeid);
        $this->db->update($this->_attendee, [
            'name' => $name,
            'age' => $age,
        ]);

        return ['success' => true, 'message' => 'Attendee updated'];
    }

    public function data_status($id, $status, $attendee_ids = [])
    {
        $id = (int) $id;
        $status = (int) $status;

        if (!$id) {
            return ['success' => false, 'message' => 'Registration ID is required'];
        }
        if (!in_array($status, [1, 2], true)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }

        $exists = $this->db->where('registrationid', $id)->count_all_results($this->_table);
        if (!$exists) {
            return ['success' => false, 'message' => 'Registration not found'];
        }

        $selected = [];
        foreach ((array) $attendee_ids as $aid) {
            $aid = (int) $aid;
            if ($aid > 0) {
                $selected[] = $aid;
            }
        }
        $selected = array_values(array_unique($selected));

        if (!$selected) {
            return ['success' => false, 'message' => 'Select at least one attendee.'];
        }

        // Pastikan attendee milik registrasi ini saja
        $valid = $this->db->where('registrationid', $id)
            ->where_in('attendeeid', $selected)
            ->count_all_results($this->_attendee);

        if ($valid !== count($selected)) {
            return ['success' => false, 'message' => 'Invalid attendee selection.'];
        }

        $this->db->trans_begin();

        if ($status === 1) {
            // Terpilih -> Confirmed; sisanya TIDAK diubah (tetap status sebelumnya / pending)
            $this->db->where('registrationid', $id)
                ->where_in('attendeeid', $selected)
                ->update($this->_attendee, ['status' => 1]);
            // Registrasi dianggap confirmed jika ada attendee confirmed
            $this->db->where('registrationid', $id)->update($this->_table, ['status' => 1]);
        } else {
            // Terpilih -> Cancelled, sisanya tidak diubah
            $this->db->where('registrationid', $id)
                ->where_in('attendeeid', $selected)
                ->update($this->_attendee, ['status' => 2]);

            // Auto-release kursi yang terlanjur di-assign untuk attendee batal
            $att_in = implode(',', array_fill(0, count($selected), '?'));
            $this->db->query(
                'UPDATE act_seating_seat
                 SET attendeeid = NULL, registrationid = NULL, assigned_by = NULL, assigned_date = NULL
                 WHERE attendeeid IN (' . $att_in . ')',
                $selected
            );

            /* Cancel SEBAGIAN tidak boleh membatalkan seluruh registrasi —
               jika r.status=2, SEMUA attendee gugur dari hitungan sisa kursi
               (1 cancel di grup 3 → sisa naik 3, bukan 1). Reg status = 2 hanya
               jika TIDAK ada lagi attendee aktif. */
            $active = (int) $this->db->query(
                'SELECT COUNT(*) AS c FROM ' . $this->_attendee .
                ' WHERE registrationid = ? AND status <> 2',
                [$id]
            )->row()->c;
            if ($active === 0) {
                $this->db->where('registrationid', $id)->update($this->_table, ['status' => 2]);
            }
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to update status. Please try again.'];
        }

        $this->db->trans_commit();

        $labels = [1 => 'confirmed', 2 => 'cancelled'];
        $count = count($selected);
        return ['success' => true, 'message' => $count . ' attendee(s) marked as ' . $labels[$status]];
    }

    public function data_delete($id)
    {
        $id = (int) $id;

        if (!$id) {
            return ['success' => false, 'message' => 'Registration ID is required'];
        }

        $exists = $this->db->where('registrationid', $id)->count_all_results($this->_table);
        if (!$exists) {
            return ['success' => false, 'message' => 'Registration not found'];
        }

        // Release kursi milik registrasi ini sebelum cascade hapus attendee
        $this->db->where('registrationid', $id);
        $this->db->update('act_seating_seat', [
            'attendeeid' => null,
            'registrationid' => null,
            'assigned_by' => null,
            'assigned_date' => null,
        ]);

        // attendee ikut terhapus via ON DELETE CASCADE
        $this->db->where('registrationid', $id);
        $this->db->delete($this->_table);

        return ['success' => true, 'message' => 'Registration deleted successfully'];
    }

    public function data_delete_attendee($id)
    {
        $id = (int) $id;

        if (!$id) {
            return ['success' => false, 'message' => 'Attendee ID is required'];
        }

        $exists = $this->db->where('attendeeid', $id)->count_all_results($this->_attendee);
        if (!$exists) {
            return ['success' => false, 'message' => 'Attendee not found'];
        }

        // Release kursi milik attendee ini (FK SET NULL juga menangani, tapi kolom registrationid dibersihkan eksplisit)
        $this->db->where('attendeeid', $id);
        $this->db->update('act_seating_seat', [
            'attendeeid' => null,
            'registrationid' => null,
            'assigned_by' => null,
            'assigned_date' => null,
        ]);

        $this->db->where('attendeeid', $id);
        $this->db->delete($this->_attendee);

        return ['success' => true, 'message' => 'Attendee deleted successfully'];
    }

    public function data_stats()
    {
        $floors = $this->db->order_by('floor', 'ASC')->get('set_xmas_floor')->result();

        $peopleByFloor = $this->db->query(
            'SELECT r.floor, COUNT(a.attendeeid) AS people,
                    SUM(CASE WHEN a.status = 1 THEN 1 ELSE 0 END) AS confirmed,
                    SUM(CASE WHEN a.status = 0 THEN 1 ELSE 0 END) AS pending
             FROM ' . $this->_table . ' r
             JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
             WHERE r.status <> 2 AND a.status <> 2
             GROUP BY r.floor'
        )->result();

        $map = [];
        foreach ($peopleByFloor as $p) {
            $map[(int) $p->floor] = [
                'people' => (int) $p->people,
                'confirmed' => (int) $p->confirmed,
                'pending' => (int) $p->pending,
            ];
        }

        /* Kursi yang ditahan booking aktif (act_xmas_booking, status = 0) */
        $this->load->model('Booking_Model');
        $bookedMap = $this->Booking_Model->booked_by_floor();

        $floor_stats = [];
        foreach ($floors as $f) {
            $mf = isset($map[(int) $f->floor]) ? $map[(int) $f->floor] : ['people' => 0, 'confirmed' => 0, 'pending' => 0];
            $registered = (int) $mf['people'];
            $booked = isset($bookedMap[(int) $f->floor]) ? $bookedMap[(int) $f->floor] : 0;
            $floor_stats[] = [
                'floor' => (int) $f->floor,
                'name' => $f->name,
                'capacity' => (int) $f->capacity,
                'registered' => $registered,
                'confirmed' => (int) $mf['confirmed'],
                'pending' => (int) $mf['pending'],
                'booked' => $booked,
                'remaining' => max(0, (int) $f->capacity - $registered - $booked)
            ];
        }

        $totals = $this->db->query(
            'SELECT COUNT(*) AS total_registration,
                    SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS total_pending,
                    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS total_confirmed,
                    SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) AS total_cancelled
             FROM ' . $this->_table
        )->row();

        $total_people = $this->db->query(
            'SELECT COUNT(*) AS total_people FROM ' . $this->_attendee
        )->row();

        return [
            'success' => true,
            'message' => 'OK',
            'data' => [
                'floors' => $floor_stats,
                'totals' => [
                    'registration' => (int) $totals->total_registration,
                    'pending' => (int) $totals->total_pending,
                    'confirmed' => (int) $totals->total_confirmed,
                    'cancelled' => (int) $totals->total_cancelled,
                    'people' => (int) $total_people->total_people
                ],
                'deadline' => $this->registration_deadline_status()
            ]
        ];
    }

    /* ── Batas waktu pendaftaran (set_pref) ── */
    const PREF_DL_ENABLED = 'registration_deadline_enabled';
    const PREF_DL_DATE = 'registration_deadline_date';
    const PREF_DL_TIME = 'registration_deadline_time';

    private function day_name_id($date)
    {
        $ts = strtotime($date);
        if ($ts === false) {
            return '';
        }
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        return $days[(int) date('w', $ts)];
    }

    public function registration_deadline_status()
    {
        $this->load->model('Setpref_Model');
        $enabled = $this->Setpref_Model->get_pref(self::PREF_DL_ENABLED) === '1';
        $date = (string) $this->Setpref_Model->get_pref(self::PREF_DL_DATE);
        $time = (string) $this->Setpref_Model->get_pref(self::PREF_DL_TIME);
        if ($time === '') {
            $time = '23:59';
        }

        $closed = false;
        $deadline_at = null;
        if ($enabled && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $deadline_at = $date . ' ' . $time . ':59';
            $closed = time() > strtotime($deadline_at);
        } else {
            $enabled = false;
        }

        return [
            'enabled' => $enabled,
            'date' => $enabled ? $date : '',
            'time' => $enabled ? $time : '',
            'day' => $enabled ? $this->day_name_id($date) : '',
            'deadline_at' => $deadline_at,
            'closed' => $closed,
            'label' => $enabled
                ? ($closed
                    ? 'Pendaftaran ditutup — batas ' . $this->day_name_id($date) . ', ' . date('d M Y H:i', strtotime($deadline_at))
                    : 'Batas pendaftaran: ' . $this->day_name_id($date) . ', ' . date('d M Y H:i', strtotime($deadline_at)))
                : ''
        ];
    }

    public function data_get_deadline()
    {
        $status = $this->registration_deadline_status();
        return ['success' => true, 'message' => 'OK', 'data' => $status];
    }

    public function data_save_deadline($enabled, $date, $time)
    {
        $this->load->model('Setpref_Model');

        $enabled = ($enabled === true || $enabled === 1 || $enabled === '1') ? '1' : '0';
        $date = trim((string) $date);
        $time = trim((string) $time);

        if ($enabled === '1') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return ['success' => false, 'message' => 'Tanggal batas tidak valid.'];
            }
            $ts = strtotime($date);
            if ($ts === false || date('Y-m-d', $ts) !== $date) {
                return ['success' => false, 'message' => 'Tanggal batas tidak valid.'];
            }
            if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
                return ['success' => false, 'message' => 'Jam batas tidak valid (format HH:MM).'];
            }
            list($hh, $mm) = explode(':', $time);
            if ((int) $hh > 23 || (int) $mm > 59) {
                return ['success' => false, 'message' => 'Jam batas tidak valid.'];
            }
        }

        $r1 = $this->Setpref_Model->set_pref(self::PREF_DL_ENABLED, $enabled, 'Registration Deadline Enabled');
        if (!$r1['success']) {
            return $r1;
        }
        $r2 = $this->Setpref_Model->set_pref(self::PREF_DL_DATE, $enabled === '1' ? $date : '', 'Registration Deadline Date');
        if (!$r2['success']) {
            return $r2;
        }
        $r3 = $this->Setpref_Model->set_pref(self::PREF_DL_TIME, $enabled === '1' ? $time : '', 'Registration Deadline Time');
        if (!$r3['success']) {
            return $r3;
        }

        $status = $this->registration_deadline_status();
        return [
            'success' => true,
            'message' => $enabled === '1'
                ? ('Batas pendaftaran disimpan: ' . $status['label'])
                : 'Batas waktu pendaftaran dinonaktifkan.',
            'data' => $status
        ];
    }

    public function data_update_capacity($cap1, $cap2)
    {
        $caps = [1 => $cap1, 2 => $cap2];

        foreach ($caps as $floor => $cap) {
            if ($cap === null || $cap === '' || !ctype_digit((string) $cap)) {
                return ['success' => false, 'message' => 'Quota must be a number.'];
            }
            if ((int) $cap > 10000) {
                return ['success' => false, 'message' => 'Quota maximum is 10000 per floor.'];
            }
        }

        // Jemaat terdaftar (bukan cancelled, per jemaat maupun registrasi) per lantai
        $peopleByFloor = $this->db->query(
            'SELECT r.floor, COUNT(a.attendeeid) AS people
             FROM ' . $this->_table . ' r
             JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
             WHERE r.status <> 2 AND a.status <> 2
             GROUP BY r.floor'
        )->result();

        $map = [];
        foreach ($peopleByFloor as $p) {
            $map[(int) $p->floor] = (int) $p->people;
        }

        // Kursi yang ditahan booking aktif per lantai
        $this->load->model('Booking_Model');
        $bookedMap = $this->Booking_Model->booked_by_floor();

        foreach ($caps as $floor => $cap) {
            $exists = $this->db->where('floor', $floor)->count_all_results('set_xmas_floor');
            if (!$exists) {
                return ['success' => false, 'message' => 'Floor ' . $floor . ' not found.'];
            }

            $registered = isset($map[$floor]) ? $map[$floor] : 0;
            $booked = isset($bookedMap[$floor]) ? $bookedMap[$floor] : 0;
            if ((int) $cap < ($registered + $booked)) {
                return [
                    'success' => false,
                    'message' => 'Floor ' . $floor . ' quota (' . (int) $cap . ') cannot be less than registered attendees + booked seats (' . $registered . ' + ' . $booked . ').'
                ];
            }
        }

        $this->db->trans_begin();
        foreach ($caps as $floor => $cap) {
            $this->db->set('capacity', (int) $cap)->where('floor', $floor)->update('set_xmas_floor');
        }

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Failed to update quota. Please try again.'];
        }

        $this->db->trans_commit();

        return [
            'success' => true,
            'message' => 'Floor quota updated: Floor 1 = ' . (int) $cap1 . ', Floor 2 = ' . (int) $cap2
        ];
    }

    /* Merge beberapa registrasi sumber ke 1 registrasi target.
       Attendee (termasuk status & kursi) pindah ke target; registrasi sumber dihapus.
       Wajib 1 lantai agar kursi (floor_id) tetap valid. */
    public function data_merge($target_id, $source_ids)
    {
        $target_id = (int) $target_id;
        if (!$target_id) {
            return ['success' => false, 'message' => 'Target registration is required'];
        }

        $sources = [];
        foreach ((array) $source_ids as $sid) {
            $sid = (int) $sid;
            if ($sid > 0 && $sid !== $target_id) {
                $sources[] = $sid;
            }
        }
        $sources = array_values(array_unique($sources));

        if (!$sources) {
            return ['success' => false, 'message' => 'Select at least 2 registrations to merge (1 target + 1+ sources).'];
        }

        $all_ids = array_merge([$target_id], $sources);
        $in = implode(',', array_fill(0, count($all_ids), '?'));
        $regs = $this->db->query(
            'SELECT registrationid, floor, ref_code, status FROM ' . $this->_table .
            ' WHERE registrationid IN (' . $in . ')',
            $all_ids
        )->result();

        if (count($regs) !== count($all_ids)) {
            return ['success' => false, 'message' => 'One or more registrations not found.'];
        }

        $by_id = [];
        $floor = null;
        foreach ($regs as $r) {
            $by_id[(int) $r->registrationid] = $r;
            if ($floor === null) {
                $floor = (int) $r->floor;
            } elseif ((int) $r->floor !== $floor) {
                return ['success' => false, 'message' => 'Merge only works for registrations on the same floor.'];
            }
        }

        $target = $by_id[$target_id];
        $target_code = $target->ref_code ?: ('#' . $target_id);

        // Primary lama target dipertahankan; jika tidak ada, pakai attendee pertama hasil merge
        $keep_primary = $this->db->query(
            'SELECT attendeeid FROM ' . $this->_attendee . '
             WHERE registrationid = ? AND is_primary = 1
             ORDER BY attendeeid ASC LIMIT 1',
            [$target_id]
        )->row();
        $keep_primary_id = $keep_primary ? (int) $keep_primary->attendeeid : 0;

        $this->db->trans_begin();

        // Pindahkan attendee ke target (kursi ikut via registrationid pada act_seating_seat)
        $src_in = implode(',', array_fill(0, count($sources), '?'));
        $this->db->query(
            'UPDATE ' . $this->_attendee . ' SET registrationid = ? WHERE registrationid IN (' . $src_in . ')',
            array_merge([$target_id], $sources)
        );

        // Sinkronkan registrationid pada kursi yang sudah terisi attendee
        $this->db->query(
            'UPDATE act_seating_seat SET registrationid = ?
             WHERE registrationid IN (' . $src_in . ') AND attendeeid IS NOT NULL',
            array_merge([$target_id], $sources)
        );

        // Hanya 1 is_primary per registrasi
        $this->db->where('registrationid', $target_id)
            ->where('is_primary', 1)
            ->update($this->_attendee, ['is_primary' => 0]);

        if ($keep_primary_id) {
            $this->db->where('attendeeid', $keep_primary_id)
                ->update($this->_attendee, ['is_primary' => 1]);
        } else {
            $first = $this->db->query(
                'SELECT attendeeid FROM ' . $this->_attendee . '
                 WHERE registrationid = ? ORDER BY attendeeid ASC LIMIT 1',
                [$target_id]
            )->row();
            if ($first) {
                $this->db->where('attendeeid', (int) $first->attendeeid)
                    ->update($this->_attendee, ['is_primary' => 1]);
            }
        }

        // Registrasi sumber sudah kosong dari attendee — hapus
        $this->db->where_in('registrationid', $sources)->delete($this->_table);

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Merge failed. Please try again.'];
        }

        $this->db->trans_commit();

        $moved = (int) $this->db->query(
            'SELECT COUNT(*) AS c FROM ' . $this->_attendee . ' WHERE registrationid = ?',
            [$target_id]
        )->row()->c;

        return [
            'success' => true,
            'message' => 'Merged ' . count($sources) . ' registration(s) into ' . $target_code .
                ' (' . $moved . ' attendee(s) total).'
        ];
    }
}
