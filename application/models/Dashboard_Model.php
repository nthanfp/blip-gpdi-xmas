<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard_Model extends CI_Model
{
    private $_registration = 'act_xmas_registration';
    private $_attendee = 'act_xmas_attendee';
    private $_booking = 'act_xmas_booking';
    private $_seat = 'act_seating_seat';

    public function data_summary()
    {
        $this->load->model('Registration_Model');
        $stats = $this->Registration_Model->data_stats();
        $floors = $stats['data']['floors'];
        $totals = $stats['data']['totals'];

        $people_active = 0;
        foreach ($floors as $f) {
            $people_active += (int) $f['registered'];
        }

        /* Booking & Invitation (status aktif saja) */
        $booking = null;
        $booking_list = [];
        if ($this->db->table_exists($this->_booking)) {
            $has_confirmed = $this->db->field_exists('confirmed_count', $this->_booking);
            $has_type = $this->db->field_exists('type', $this->_booking)
                && $this->db->field_exists('max_responses', $this->_booking);
            $seats_expr = $has_type
                ? "COALESCE(SUM(CASE WHEN type = 'public' AND max_responses > 0 THEN seats * max_responses ELSE seats END), 0)"
                : 'COALESCE(SUM(seats), 0)';
            $row = $this->db->query(
                'SELECT COUNT(*) AS bookings,
                        ' . $seats_expr . ' AS seats,
                        ' . ($has_confirmed ? 'COALESCE(SUM(confirmed_count), 0)' : '0') . ' AS confirmed
                 FROM ' . $this->_booking . '
                 WHERE status = 0'
            )->row();
            $booking = [
                'bookings' => (int) $row->bookings,
                'seats' => (int) $row->seats,
                'confirmed' => (int) $row->confirmed,
            ];

            $rows = $this->db->query(
                'SELECT floor, COALESCE(NULLIF(tag, \'\'), name) AS label, ' . $seats_expr . ' AS seats
                 FROM ' . $this->_booking . '
                 WHERE status = 0
                 GROUP BY floor, label
                 ORDER BY floor ASC, label ASC'
            )->result();
            foreach ($rows as $r) {
                $booking_list[] = [
                    'floor' => (int) $r->floor,
                    'name' => $r->label !== null ? trim(preg_replace('/\s+/', ' ', $r->label)) : '',
                    'seats' => (int) $r->seats,
                ];
            }
        }

        /* Occupancy per lantai dari peta kursi fisik */
        $seating = [];
        if ($this->db->table_exists($this->_seat)) {
            $has_booking_col = $this->db->field_exists('bookingid', $this->_seat);
            $rows = $this->db->query(
                'SELECT floor_id, COUNT(*) AS seats,
                        COALESCE(SUM(attendeeid IS NOT NULL), 0) AS assigned,
                        ' . ($has_booking_col ? 'COALESCE(SUM(bookingid IS NOT NULL), 0)' : '0') . ' AS reserved
                 FROM ' . $this->_seat . '
                 GROUP BY floor_id'
            )->result();
            foreach ($rows as $r) {
                $seating[(int) $r->floor_id] = [
                    'floor_id' => (int) $r->floor_id,
                    'seats' => (int) $r->seats,
                    'assigned' => (int) $r->assigned,
                    'reserved' => (int) $r->reserved,
                ];
            }
        }

        /* Pendaftaran harian 30 hari terakhir (dibulatkan ke hari oleh PHP) */
        $daily = [];
        $rows = $this->db->query(
            'SELECT DATE(created_date) AS d, COUNT(*) AS c
             FROM ' . $this->_registration . '
             WHERE status <> 2
               AND created_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
             GROUP BY d
             ORDER BY d'
        )->result();
        foreach ($rows as $r) {
            $daily[$r->d] = (int) $r->c;
        }

        /* Pendaftar per rentang umur (attendee status<>2) */
        $age_ranges = [];
        $age_labels = ['0–5', '6–12', '13–17', '18–25', '26–35', '36–50', '51–65', '66+'];
        if ($this->db->field_exists('age', $this->_attendee)) {
            $rows = $this->db->query(
                'SELECT CASE
                    WHEN a.age IS NULL OR a.age = 0 THEN 0
                    WHEN a.age <= 5 THEN 1
                    WHEN a.age <= 12 THEN 2
                    WHEN a.age <= 17 THEN 3
                    WHEN a.age <= 25 THEN 4
                    WHEN a.age <= 35 THEN 5
                    WHEN a.age <= 50 THEN 6
                    WHEN a.age <= 65 THEN 7
                    ELSE 8
                 END AS bucket, COUNT(*) AS c
                 FROM ' . $this->_attendee . ' a
                 JOIN ' . $this->_registration . ' r ON r.registrationid = a.registrationid
                 WHERE a.status <> 2 AND r.status <> 2
                 GROUP BY bucket
                 ORDER BY bucket'
            )->result();
            $byBucket = [];
            foreach ($rows as $r) {
                $byBucket[(int) $r->bucket] = (int) $r->c;
            }
            /* bucket 0 = unknown/0 → label khusus */
            foreach ($age_labels as $i => $lab) {
                $age_ranges[] = ['label' => $lab, 'count' => $byBucket[$i + 1] ?? 0];
            }
            array_unshift($age_ranges, ['label' => 'N/A', 'count' => $byBucket[0] ?? 0]);
        }

        /*10 pendaftar terbaru */
        $latest = $this->db->query(
            'SELECT r.registrationid, r.ref_code, r.floor, r.status, r.created_date,
                    (SELECT a.name FROM ' . $this->_attendee . ' a
                      WHERE a.registrationid = r.registrationid AND a.status <> 2
                      ORDER BY a.is_primary DESC, a.attendeeid ASC
                      LIMIT 1) AS name,
                    (SELECT COUNT(*) FROM ' . $this->_attendee . ' a
                      WHERE a.registrationid = r.registrationid AND a.status <> 2) AS people
             FROM ' . $this->_registration . ' r
             WHERE r.status <> 2
             ORDER BY r.created_date DESC, r.registrationid DESC
             LIMIT 10'
        )->result();

        $latest_out = [];
        foreach ($latest as $r) {
            $latest_out[] = [
                'ref_code' => $r->ref_code,
                'name' => $r->name !== null ? trim(preg_replace('/\s+/', ' ', $r->name)) : null,
                'people' => (int) $r->people,
                'floor' => (int) $r->floor,
                'status' => (int) $r->status,
                'created_date' => $r->created_date,
            ];
        }

        /* Jumlah grup duplikat (1 no HP dengan >= 2 kode daftar) */
        $dupes = 0;
        $rows = $this->db->query(
            'SELECT r.registrationid, r.phone
             FROM ' . $this->_registration . ' r
             JOIN ' . $this->_attendee . ' a ON a.registrationid = r.registrationid
             WHERE r.phone <> \'\' AND r.status <> 2 AND a.status <> 2'
        )->result();
        $groups = [];
        foreach ($rows as $r) {
            $key = $r->phone;
            $groups[$key][(int) $r->registrationid] = true;
        }
        foreach ($groups as $rids) {
            if (count($rids) >= 2) {
                $dupes++;
            }
        }

        return [
            'success' => true,
            'message' => 'OK',
            'data' => [
                'floors' => $floors,
                'totals' => [
                    'people' => $people_active,
                    'registration' => (int) $totals['registration'],
                    'pending' => (int) $totals['pending'],
                    'confirmed' => (int) $totals['confirmed'],
                ],
                'booking' => $booking,
                'booking_list' => $booking_list,
                'seating' => array_values($seating),
                'daily' => $daily,
                'age_ranges' => $age_ranges,
                'latest' => $latest_out,
                'dupes' => $dupes,
            ],
        ];
    }
}
