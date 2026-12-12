<!DOCTYPE html>
<html lang="en">

<head>
    <?php $this->load->view('partial/activities/head.php') ?>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">
        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">
            <div class="row mb-2">
                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
                    <div class="d-flex align-items-center flex-wrap">
                        <div class="dropdown mr-2 mb-1" id="printFloorToggle" title="Print per floor">
                            <button type="button" class="btn btn-sm btn-danger dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-print"></i> Print
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" data-floor="1">Floor 1</a>
                                <a class="dropdown-item" href="#" data-floor="2">Floor 2</a>
                                <a class="dropdown-item" href="#" data-floor="">All Floors</a>
                            </div>
                        </div>
                        <div class="mb-1">
                            <button type="button" class="btn btn-sm btn-success" id="btnExport">
                                <i class="fas fa-file-export"></i> Export
                            </button>
                        </div>
                    </div>
                    <div class="mb-1">
                        <span class="text-muted font-italic">Booking &amp; Invitation — hold seat quota per floor; actual seats are assigned later in Seating Layout</span>
                        <button type="button" class="btn btn-sm btn-secondary ml-2" id="btnAdd">
                            <i class="fas fa-plus"></i> New
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="row" id="statsRow">
                <div class="col-12 col-md-4 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Floor 1 — Remaining Quota</span>
                            <span class="info-box-number" id="statFloor1">-</span>
                            <span class="info-box-description" id="subFloor1"></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Floor 2 — Remaining Quota</span>
                            <span class="info-box-number" id="statFloor2">-</span>
                            <span class="info-box-description" id="subFloor2"></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-warning"><i class="fas fa-bookmark"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Booked (Active)</span>
                            <span class="info-box-number" id="statBooked">-</span>
                            <span class="info-box-description">seats held across all floors</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bulk status -->
            <div class="card card-outline card-secondary mb-2 d-none" id="bulkBar">
                <div class="card-body py-2 px-2 d-flex align-items-center flex-wrap">
                    <span class="badge badge-info mr-2" id="bulkCount">0 selected</span>
                    <button type="button" class="btn btn-sm btn-success mr-1" id="btnBulkActive">
                        <i class="fas fa-check-circle"></i> Set Active
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary mr-1" id="btnBulkCancel">
                        <i class="fas fa-ban"></i> Set Cancelled
                    </button>
                    <button type="button" class="btn btn-sm btn-info mr-1" id="btnBulkWa">
                        <i class="fab fa-whatsapp"></i> Copy to WA
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnBulkClear">
                        <i class="fas fa-times"></i> Clear
                    </button>
                    <small class="text-muted d-block w-100 mt-1">Cancelled bookings release their seats in Seating Layout; reactivating checks remaining floor quota.</small>
                </div>
            </div>

            <div class="card card-outline card-secondary mb-0">
                <div class="card-body py-2 px-2 border-bottom">
                    <div class="row">
                        <div class="col-6 col-md-4 mb-1">
                            <label class="mb-0">Search</label>
                            <input type="text" class="form-control form-control-sm" id="search"
                                placeholder="name / phone / notes..." autocomplete="off">
                        </div>
                        <div class="col-6 col-md-2 mb-1">
                            <label class="mb-0">Floor</label>
                            <select class="form-control form-control-sm" id="filterFloor">
                                <option value="">All</option>
                                <option value="1">Floor 1</option>
                                <option value="2">Floor 2</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-1">
                            <label class="mb-0">Status</label>
                            <select class="form-control form-control-sm" id="filterStatus">
                                <option value="0" selected>Active</option>
                                <option value="1">Cancelled</option>
                                <option value="">All</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-1">
                            <label class="mb-0">Tag</label>
                            <select class="form-control form-control-sm" id="filterTag">
                                <option value="">All Tags</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-1">
                            <label class="mb-0">Show</label>
                            <select class="form-control form-control-sm" id="perPage">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50" selected>50</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="mb-0">&nbsp;</label>
                            <div class="d-flex justify-content-end">
                                <button type="button" class="btn px-3 mr-1 btn-sm btn-secondary" id="btnReset">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                                <button type="button" class="btn px-3 btn-sm btn-primary" id="btnApply">
                                    <i class="fas fa-check"></i> Apply
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr id="tableHead"></tr>
                        </thead>
                        <tbody id="tableBodyBooking">
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer px-2 py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="dataTables_info font-italic" id="tableInfo">No data</div>
                        </div>
                        <div class="col-md-6">
                            <nav>
                                <ul class="pagination pagination-sm justify-content-end mb-0" id="pagination"></ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">New Booking &amp; Invitation</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formBooking">
                            <input type="hidden" name="booking_id" id="bookingid" value="">

                            <div class="row">
                                <div class="col-7">
                                    <div class="form-group">
                                        <label>Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="name" class="form-control" autocomplete="off"
                                            maxlength="100" placeholder="e.g. Vocalia Committee / John Doe">
                                    </div>
                                </div>
                                <div class="col-5">
                                    <div class="form-group">
                                        <label>Phone <span class="text-muted font-italic">(optional)</span></label>
                                        <input type="text" name="phone" id="phone" class="form-control" autocomplete="off"
                                            maxlength="20" placeholder="08xxxxxxxxxx">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label>Floor <span class="text-danger">*</span></label>
                                        <select name="floor" id="floor" class="form-control">
                                            <option value="">-- Select --</option>
                                            <option value="1">Floor 1</option>
                                            <option value="2">Floor 2</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label>Seats / Form <span class="text-danger">*</span></label>
                                        <input type="number" name="seats" id="seats" class="form-control" min="1" step="1" value="1">
                                        <small class="text-muted font-italic">Seats held per invitation form response</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label>Type <span class="text-danger">*</span></label>
                                        <select name="type" id="type" class="form-control">
                                            <option value="private">Private — single response</option>
                                            <option value="public">Public — multiple responses</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6 d-none" id="maxRespWrap">
                                    <div class="form-group">
                                        <label>Max Responses <span class="text-danger">*</span></label>
                                        <input type="number" name="max_responses" id="max_responses" class="form-control" min="1" step="1" value="1">
                                        <small class="text-muted font-italic">Maximum number of form responses</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Notes <span class="text-danger">*</span></label>
                                <textarea name="keterangan" id="keterangan" class="form-control" autocomplete="off"
                                    placeholder="e.g. Reserved for Vocalia committee (6 people)" rows="3"></textarea>
                                <small class="text-muted font-italic">Reason for holding the quota — these seats will be used when the invitees arrive.</small>
                            </div>

                            <div class="form-group">
                                <label>Tag <span class="text-muted font-italic">(optional)</span></label>
                                <input type="text" name="tag" id="tag" class="form-control" autocomplete="off"
                                    maxlength="50" list="tagList" placeholder="e.g. Panitia, Narasumber, VIP">
                                <datalist id="tagList"></datalist>
                                <small class="text-muted font-italic">Kategori booking — muncul di filter Tag.</small>
                            </div>

                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="0">Active — holds quota</option>
                                    <option value="1">Cancelled — does not hold quota</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="btnSave">
                            <i class="fas fa-save"></i> Save
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance / confirmation list -->
        <div class="modal fade" id="modalResponses" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="respModalTitle">Attendance List</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 px-2 py-1 bg-light" id="respMeta" style="border:0;">
                            <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #dee2e6;">
                                <span class="text-muted small font-weight-semibold">Type</span>
                                <span id="respType"></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #dee2e6;">
                                <span class="text-muted small font-weight-semibold">Floor</span>
                                <span id="respFloor"></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #dee2e6;">
                                <span class="text-muted small font-weight-semibold">Responses</span>
                                <span class="font-weight-bold" id="respFilled">0 / 0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #dee2e6;">
                                <span class="text-muted small font-weight-semibold">Seats / Form</span>
                                <span id="respSeats">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1" id="respHeldRow">
                                <span class="text-muted small font-weight-semibold">Total Held</span>
                                <span id="respHeld">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-start py-1" id="respSeatsListRow">
                                <span class="text-muted small font-weight-semibold text-nowrap mr-2">Seats</span>
                                <span id="respSeatList" class="text-right" style="word-break:break-all;">-</span>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0" style="border-top:0;border-bottom:0;">
                                <thead>
                                    <tr style="border-top:0;">
                                        <th style="width: 40px;border-top:0;">No.</th>
                                        <th style="border-top:0;">Name</th>
                                        <th style="width: 130px;border-top:0;">Phone</th>
                                        <th style="width: 90px;border-top:0;" class="text-right">Attendees</th>
                                        <th style="width: 130px;border-top:0;">Confirmed At</th>
                                        <th style="width: 50px;border-top:0;" class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="respTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Loading...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted font-italic small mt-2 mb-0" id="respEmptyNote"></p>
                    </div>
                    <div class="modal-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnClearResp" disabled>
                            <i class="fas fa-trash-alt"></i> Clear All
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->load->view('partial/activities/footer.php') ?>
    </div>

    <?php $this->load->view('partial/activities/foot.php') ?>

    <script>
        $(function() {
            const endpoints = {
                list: '<?= site_url("activities/booking/data_list") ?>',
                stats: '<?= site_url("activities/booking/data_stats") ?>',
                create: '<?= site_url("activities/booking/data_new") ?>',
                invitation: '<?= site_url("invitation/") ?>',
                edit: '<?= site_url("activities/booking/data_edit") ?>',
                update: '<?= site_url("activities/booking/data_update") ?>',
                delete: '<?= site_url("activities/booking/data_delete") ?>',
                bulkStatus: '<?= site_url("activities/booking/data_bulk_status") ?>',
                responses: '<?= site_url("activities/booking/data_responses") ?>',
                deleteResponse: '<?= site_url("activities/booking/data_delete_response") ?>',
                clearResponses: '<?= site_url("activities/booking/data_clear_responses") ?>',
                tags: '<?= site_url("activities/booking/data_tags") ?>'
            }

            const state = {
                page: 1,
                perPage: 50,
                search: '',
                floor: '',
                status: '0',
                tag: '',
                sortBy: 'tag',
                sortOrder: 'asc'
            }

            let selectedIds = new Map() /* id -> { name, url } */

            const modal = $('#modalForm')
            const form = $('#formBooking')
            const tableBody = $('#tableBodyBooking')
            const pagination = $('#pagination')
            const tableInfo = $('#tableInfo')

            const fields = {
                id: $('#bookingid'),
                name: $('#name'),
                phone: $('#phone'),
                floor: $('#floor'),
                seats: $('#seats'),
                type: $('#type'),
                max_responses: $('#max_responses'),
                keterangan: $('#keterangan'),
                tag: $('#tag'),
                status: $('#status')
            }

            const escapeHtml = (value) => $('<div>').text(value == null ? '' : String(value)).html()

            const thSort = (key, label, width) => {
                const active = state.sortBy === key
                const icon = active ? (state.sortOrder === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort'
                const iconCls = active ? 'text-secondary' : 'text-muted'
                return `<th class="th-sort text-nowrap" data-sort="${key}"
                    style="cursor:pointer;user-select:none;${width ? 'width:' + width + ';' : ''}"
                    title="Sort by ${label}">${label} <i class="fas ${icon} ml-1 ${iconCls}"></i></th>`
            }

            const renderHead = () => {
                $('#tableHead').html(`
                    <th class="text-nowrap" style="width:30px;">
                        <input type="checkbox" id="checkAll" title="Select all on page">
                    </th>
                    <th class="d-none">ID</th>
                    ${thSort('type', 'Type', '70px')}
                    ${thSort('floor', 'Floor', '90px')}
                    ${thSort('tag', 'Tag', '90px')}
                    ${thSort('name', 'Name')}
                    ${thSort('phone', 'Phone', '120px')}
                    ${thSort('seats', 'Seats', '80px')}
                    ${thSort('status', 'Status', '80px')}
                    ${thSort('modified', 'Modified')}
                    <th class="text-right text-nowrap">Action</th>`)
            }

            $(document).on('click', '.th-sort', function() {
                const key = String($(this).data('sort') || '')
                if (!key) return
                if (state.sortBy === key) {
                    state.sortOrder = state.sortOrder === 'asc' ? 'desc' : 'asc'
                } else {
                    state.sortBy = key
                    state.sortOrder = 'asc'
                }
                state.page = 1
                renderHead()
                loadData()
            })

            const toggleMaxResp = () => {
                const isPublic = fields.type.val() === 'public'
                $('#maxRespWrap').toggleClass('d-none', !isPublic)
                if (isPublic && (!fields.max_responses.val() || parseInt(fields.max_responses.val(), 10) < 1)) {
                    fields.max_responses.val('1')
                }
            }

            /* Slug undangan — HARUS sama dengan Landing::_invitation_slug (lowercase, non-alnum → '-') */
            const slugify = (value) => String(value == null ? '' : value)
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '')

            const formatDate = (value) => {
                if (!value) return '-'
                const d = new Date(value)
                if (isNaN(d)) return value
                const pad = (n) => String(n).padStart(2, '0')
                return `${pad(d.getDate())} ${d.toLocaleString('en-US', { month: 'short' })} ${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`
            }

            const floorName = (floor) => Number(floor) === 2 ? 'Floor 2' : 'Floor 1'

            const statusBadge = (s) => Number(s) === 1
                ? '<span class="badge badge-secondary">Cancelled</span>'
                : '<span class="badge badge-success">Active</span>'

            const resetForm = () => {
                form[0].reset()
                fields.id.val('')
                fields.name.val('')
                fields.phone.val('')
                fields.seats.val('1')
                fields.type.val('private')
                fields.max_responses.val('1')
                fields.tag.val('')
                fields.status.val('0')
                toggleMaxResp()
                $('#modalTitle').text('New Booking & Invitation')
            }

            /* Muat daftar tag → filter dropdown + datalist modal */
            const loadTags = (selected) => {
                $.getJSON(endpoints.tags, {}, function (res) {
                    if (!res.success) return
                    const tags = res.data || []
                    const $filter = $('#filterTag').empty().append('<option value="">All</option>')
                    const $list = $('#tagList').empty()
                    tags.forEach(function (t) {
                        $filter.append(`<option value="${escapeHtml(t)}"${t === selected ? ' selected' : ''}>${escapeHtml(t)}</option>`)
                        $list.append(`<option value="${escapeHtml(t)}">`)
                    })
                    if (selected) $filter.val(selected)
                })
            }

            fields.type.on('change', toggleMaxResp)

            const loadStats = () => {
                $.ajax({
                    url: endpoints.stats,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (!res.success || !res.data) return
                        const floors = res.data.floors || []
                        let totalBooked = 0

                        floors.forEach((f) => {
                            const el = f.floor === 1 ? $('#statFloor1') : $('#statFloor2')
                            const sub = f.floor === 1 ? $('#subFloor1') : $('#subFloor2')
                            el.html(`${f.remaining} <span class="text-muted font-weight-normal">/ ${f.capacity} Seats</span>`)
                            sub.text(`${f.registered} registered · ${f.booked || 0} booked`)
                            totalBooked += Number(f.booked || 0)
                        })

                        $('#statBooked').text(totalBooked)
                    }
                })
            }

            const renderRows = (rows) => {
                if (!rows || !rows.length) {
                    tableBody.html('<tr><td colspan="11" class="text-center text-muted py-4">No data found</td></tr>')
                    $('#checkAll').prop('checked', false)
                    updateBulkBar()
                    return
                }

                const html = rows.map((row) => {
                    const id = String(row.bookingid)
                    const invUrl = endpoints.invitation + encodeURIComponent(row.bookingid) + (slugify(row.name) ? '/' + encodeURIComponent(slugify(row.name)) : '')
                    const checked = selectedIds.has(id) ? 'checked' : ''
                    const type = row.type === 'public' ? 'public' : 'private'
                    const typeBadge = type === 'public'
                        ? '<span class="badge badge-info">Public</span>'
                        : '<span class="badge badge-secondary">Private</span>'
                    const respCount = Number(row.response_count || 0)
                    const maxR = row.max_responses != null && row.max_responses !== '' ? Number(row.max_responses) : null
                    const filledBadge = type === 'public' && maxR
                        ? ` <span class="badge badge-light border" title="Responses filled">${respCount}/${maxR}</span>`
                        : (type === 'private' && respCount > 0
                            ? ' <span class="badge badge-success" title="Confirmed">&#10003;</span>'
                            : '')
                    const heldTotal = type === 'public' && maxR ? row.seats * maxR : null
                    const totalNeeded = heldTotal !== null ? heldTotal : Number(row.seats)
                    const assignedSeats = Number(row.assigned_seats || 0)
                    /* Sudah ada kursi fisik: tampilkan x/y (x = ter-assign, y = total dibutuhkan) */
                    const seatsLabel = assignedSeats > 0
                        ? `<span class="text-nowrap" title="${assignedSeats} assigned / ${totalNeeded} seats">${assignedSeats}/${totalNeeded}</span>`
                        : (heldTotal !== null
                            ? `<span class="text-nowrap" title="${escapeHtml(row.seats)} seats × ${maxR} responses">${heldTotal}</span>`
                            : escapeHtml(row.seats))
                    return `
                    <tr>
                        <td><input type="checkbox" class="row-check" data-id="${escapeHtml(id)}" data-name="${escapeHtml(row.name)}" data-url="${escapeHtml(invUrl)}" ${checked}></td>
                        <td class="d-none">${escapeHtml(row.bookingid)}</td>
                        <td class="text-nowrap">${typeBadge}</td>
                        <td class="text-nowrap">${escapeHtml(floorName(row.floor))}</td>
                        <td class="text-nowrap">${escapeHtml(row.tag || '')}</td>
                        <td class="text-nowrap">${escapeHtml(row.name)}${filledBadge}${(row.confirmed_count !== null && row.confirmed_count !== undefined && row.confirmed_count !== '' && type === 'private') ? ` <span class="badge badge-success" title="Confirmed attendance">&#10003; ${escapeHtml(row.confirmed_count)}</span>` : ''}</td>
                        <td class="text-nowrap">${row.phone ? escapeHtml(row.phone) : '<span class="text-muted">&mdash;</span>'}</td>
                        <td class="text-nowrap">${seatsLabel}</td>
                        <td class="text-nowrap">${statusBadge(row.status)}</td>
                        <td class="text-nowrap">${escapeHtml(formatDate(row.modified_date || row.created_date))}</td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-info btn-responses" data-id="${escapeHtml(id)}" data-name="${escapeHtml(row.name)}" title="Attendance / confirmations">
                                <i class="fas fa-clipboard-list"></i>
                            </button>
                            <a href="${endpoints.invitation}${escapeHtml(row.bookingid)}${slugify(row.name) ? '/' + slugify(row.name) : ''}" target="_blank" rel="noopener noreferrer"
                               class="btn btn-xs btn-outline-secondary" title="View invitation page">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-edit" data-id="${escapeHtml(row.bookingid)}" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger btn-delete" data-id="${escapeHtml(row.bookingid)}" data-name="${escapeHtml(row.name)}" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `
                }).join('')

                tableBody.html(html)
                syncCheckAll()
                updateBulkBar()
            }

            const updateBulkBar = () => {
                const n = selectedIds.size
                $('#bulkCount').text(n + ' selected')
                $('#bulkBar').toggleClass('d-none', n === 0)
                $('#btnBulkActive, #btnBulkCancel').prop('disabled', n === 0)
            }

            const syncCheckAll = () => {
                const boxes = tableBody.find('.row-check')
                const checked = boxes.filter(':checked').length
                $('#checkAll').prop('checked', boxes.length > 0 && checked === boxes.length)
                $('#checkAll').prop('indeterminate', checked > 0 && checked < boxes.length)
            }

            const clearBulk = () => {
                selectedIds.clear()
                tableBody.find('.row-check').prop('checked', false)
                $('#checkAll').prop('checked', false).prop('indeterminate', false)
                updateBulkBar()
            }

            const bulkStatus = (status) => {
                const ids = Array.from(selectedIds.keys())
                if (!ids.length) return

                const label = status === 1 ? 'cancel' : 'activate'
                Swal.fire({
                    title: (status === 1 ? 'Cancel ' : 'Activate ') + ids.length + ' booking(s)?',
                    text: status === 1
                        ? 'Cancelled bookings release their reserved seats.'
                        : 'Reactivating checks remaining floor quota.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: status === 1 ? '#6c757d' : '#28a745',
                    confirmButtonText: status === 1 ? 'Set Cancelled' : 'Set Active'
                }).then((r) => {
                    if (!r.isConfirmed) return

                    $.ajax({
                        url: endpoints.bulkStatus,
                        type: 'POST',
                        dataType: 'json',
                        data: { ids: JSON.stringify(ids), status: status },
                        beforeSend: function() {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' })
                        },
                        success: function(res) {
                            if (!res.success) {
                                Swal.fire('Error', res.message || ('Failed to ' + label + ' bookings'), 'error')
                                return
                            }
                            Swal.fire('Success', res.message || 'Updated', 'success')
                            clearBulk()
                            loadData()
                            loadStats()
                        },
                        complete: function() {
                            $.LoadingOverlay('hide')
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText)
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            }

            const renderPagination = (paginationData) => {
                const totalPages = Number(paginationData.total_pages || 0)
                const currentPage = Number(paginationData.page || 1)
                const hasPrev = !!paginationData.has_prev
                const hasNext = !!paginationData.has_next

                if (totalPages <= 1) {
                    pagination.html('')
                    return
                }

                const items = []

                items.push(`
                    <li class="page-item ${hasPrev ? '' : 'disabled'}">
                        <a class="page-link" href="#" data-page="1">First</a>
                    </li>
                `)
                items.push(`
                    <li class="page-item ${hasPrev ? '' : 'disabled'}">
                        <a class="page-link" href="#" data-page="${Math.max(1, currentPage - 1)}">Prev</a>
                    </li>
                `)

                for (let i = 1; i <= totalPages; i++) {
                    if (i > 3 && i < totalPages - 1 && Math.abs(i - currentPage) > 1) {
                        if (items[items.length - 1] !== '<li class="page-item disabled"><span class="page-link">...</span></li>') {
                            items.push('<li class="page-item disabled"><span class="page-link">...</span></li>')
                        }
                        continue
                    }

                    items.push(`
                        <li class="page-item ${i === currentPage ? 'active' : ''}">
                            <a class="page-link" href="#" data-page="${i}">${i}</a>
                        </li>
                    `)
                }

                items.push(`
                    <li class="page-item ${hasNext ? '' : 'disabled'}">
                        <a class="page-link" href="#" data-page="${Math.min(totalPages, currentPage + 1)}">Next</a>
                    </li>
                `)
                items.push(`
                    <li class="page-item ${hasNext ? '' : 'disabled'}">
                        <a class="page-link" href="#" data-page="${totalPages}">Last</a>
                    </li>
                `)

                pagination.html(items.join(''))
            }

            const loadData = () => {
                $.ajax({
                    url: endpoints.list,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        page: state.page,
                        per_page: state.perPage,
                        search: state.search,
                        floor: state.floor,
                        status: state.status,
                        tag: state.tag,
                        sort_by: state.sortBy,
                        sort_order: state.sortOrder
                    },
                    beforeSend: function() {
                        $('input, select, textarea, button').prop('disabled', true);
                        $.LoadingOverlay('show', {
                            background: 'rgba(0, 0, 0, 0.25)'
                        });
                    },
                    success: function(res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to load booking data', 'error')
                            return
                        }

                        renderRows(res.data || [])
                        renderPagination(res.pagination || {})

                        const total = Number((res.pagination && res.pagination.total) || 0)
                        const page = Number((res.pagination && res.pagination.page) || 1)
                        const perPage = Number((res.pagination && res.pagination.per_page) || state.perPage)
                        const start = total === 0 ? 0 : ((page - 1) * perPage) + 1
                        const end = Math.min(total, page * perPage)

                        tableInfo.text(total === 0 ?
                            'Showing 0 to 0 of 0 entries' :
                            `Showing ${start} to ${end} of ${total} entries`)
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    },
                    complete: function() {
                        $('input, select, textarea, button').prop('disabled', false);
                        $.LoadingOverlay('hide');
                    }
                })
            }

            const openCreateModal = () => {
                resetForm()
                modal.modal('show')
            }

            const openEditModal = (id) => {
                $.ajax({
                    url: endpoints.edit,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        id: id
                    },
                    beforeSend: function() {
                        $('input, select, textarea, button').prop('disabled', true);
                        $.LoadingOverlay('show', {
                            background: 'rgba(0, 0, 0, 0.25)'
                        });
                    },
                    success: function(res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to load booking', 'error')
                            return
                        }

                        const item = res.data || {}
                        fields.id.val(item.bookingid || '')
                        fields.name.val(item.name || '')
                        fields.phone.val(item.phone || '')
                        fields.floor.val(String(item.floor || ''))
                        fields.seats.val(item.seats || 1)
                        fields.type.val(item.type === 'public' ? 'public' : 'private')
                        fields.max_responses.val(item.max_responses != null && item.max_responses !== '' ? item.max_responses : '1')
                        fields.keterangan.val(item.keterangan || '')
                        fields.tag.val(item.tag || '')
                        fields.status.val(String(item.status || 0))
                        toggleMaxResp()
                        $('#modalTitle').text('Edit Booking & Invitation')
                        modal.modal('show')
                    },
                    complete: function() {
                        $('input, select, textarea, button').prop('disabled', false);
                        $.LoadingOverlay('hide');
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    }
                })
            }

            /* Copy undangan terpilih ke clipboard — format WhatsApp: *Nama* + link */
            const copyWaSelected = () => {
                const items = Array.from(selectedIds.values())
                if (!items.length) return

                const text = items.map((it) => '*' + it.name + '*\n' + it.url).join('\n\n')

                const done = () => {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: items.length + ' invitation link(s) copied',
                        text: 'Paste (Ctrl+V) into WhatsApp chat.',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    })
                }

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done))
                } else {
                    fallbackCopy(text, done)
                }
            }

            const fallbackCopy = (text, done) => {
                const ta = document.createElement('textarea')
                ta.value = text
                ta.style.position = 'fixed'
                ta.style.opacity = '0'
                document.body.appendChild(ta)
                ta.select()
                try { document.execCommand('copy'); done() } catch (e) { Swal.fire('Error', 'Failed to copy', 'error') }
                document.body.removeChild(ta)
            }

            $('#btnAdd').on('click', openCreateModal)

            /* ===== Print / Export (pola sama dengan Registration) ===== */
            let printFloor = ''

            const openReportUrl = (url) => {
                window.open(url, '_blank', 'noopener,noreferrer')
            }

            const getTimestamp = () => {
                const d = new Date()
                const pad = (n) => String(n).padStart(2, '0')
                return `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()}_${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
            }

            const printQueryString = () => {
                const params = []
                if (state.search !== '') params.push(`search=${encodeURIComponent(state.search)}`)
                if (printFloor !== '') params.push(`floor=${encodeURIComponent(printFloor)}`)
                if (state.status !== '') params.push(`status=${encodeURIComponent(state.status)}`)
                if (state.tag !== '') params.push(`tag=${encodeURIComponent(state.tag)}`)
                params.push(`sort_by=${encodeURIComponent(state.sortBy)}`)
                params.push(`sort_order=${encodeURIComponent(state.sortOrder)}`)
                return params.join('&')
            }

            $('#printFloorToggle .dropdown-item').on('click', function (e) {
                e.preventDefault()
                printFloor = String($(this).data('floor') || '')
                $('#printFloorToggle .dropdown-item').removeClass('active')
                $(this).addClass('active')
                const query = printQueryString()
                openReportUrl('<?= site_url("activities/booking/data_print") ?>' + (query ? `?${query}` : ''))
            })

            $('#btnExport').on('click', function () {
                const query = printQueryString()
                const filename = `booking_${getTimestamp()}`
                const url = '<?= site_url("activities/booking/data_printhtml") ?>/' + filename + '/1' + (query ? `?${query}` : '')
                openReportUrl(url)
            })

            /* Multi-select status — delegated (checkAll dirender ulang oleh renderHead) */
            $(document).on('change', '#checkAll', function() {
                const on = $(this).prop('checked')
                tableBody.find('.row-check').each(function() {
                    const id = String($(this).data('id'))
                    $(this).prop('checked', on)
                    if (on) {
                        selectedIds.set(id, { name: String($(this).data('name') || ''), url: String($(this).data('url') || '') })
                    } else {
                        selectedIds.delete(id)
                    }
                })
                $(this).prop('indeterminate', false)
                updateBulkBar()
            })

            tableBody.on('change', '.row-check', function() {
                const id = String($(this).data('id'))
                if ($(this).prop('checked')) {
                    selectedIds.set(id, { name: String($(this).data('name') || ''), url: String($(this).data('url') || '') })
                } else {
                    selectedIds.delete(id)
                }
                syncCheckAll()
                updateBulkBar()
            })

            $('#btnBulkClear').on('click', clearBulk)
            $('#btnBulkActive').on('click', function() { bulkStatus(0) })
            $('#btnBulkCancel').on('click', function() { bulkStatus(1) })
            $('#btnBulkWa').on('click', copyWaSelected)

            $('#btnApply').on('click', function() {
                state.page = 1
                state.search = $('#search').val().trim()
                state.floor = $('#filterFloor').val()
                state.status = $('#filterStatus').val()
                state.tag = $('#filterTag').val()
                state.perPage = parseInt($('#perPage').val(), 10) || 10
                loadData()
            })

            $('#btnReset').on('click', function() {
                $('#search').val('')
                $('#filterFloor').val('')
                $('#filterStatus').val('0')
                $('#filterTag').val('')
                $('#perPage').val('50')
                state.page = 1
                state.perPage = 50
                state.search = ''
                state.floor = ''
                state.status = '0'
                state.tag = ''
                loadData()
            })

            $('#pagination').on('click', '.page-link', function(e) {
                e.preventDefault()
                const page = parseInt($(this).data('page'), 10)
                if (!page || $(this).closest('.page-item').hasClass('disabled') || $(this).closest('.page-item').hasClass('active')) {
                    return
                }
                state.page = page
                loadData()
            })

            $(document).on('click', '.btn-edit', function() {
                openEditModal($(this).data('id'))
            })

            /* Attendance / confirmation list modal */
            let respBookingId = null

            $(document).on('click', '.btn-responses', function() {
                const id = $(this).data('id')
                const name = String($(this).data('name') || '')
                respBookingId = id
                $('#respModalTitle').text('Attendance List — ' + name)
                $('#respType').html('')
                $('#respFloor').html('')
                $('#respFilled').text('0 / 0')
                $('#respSeats').text('-')
                $('#respHeld').text('-')
                $('#respHeldRow').removeClass('d-none')
                $('#btnClearResp').prop('disabled', true)
                $('#respEmptyNote').text('')
                $('#respTableBody').html('<tr><td colspan="6" class="text-center text-muted py-3">Loading...</td></tr>')
                $('#modalResponses').modal('show')
                loadResponses(id, name)
            })

            const loadResponses = (id, name) => {
                $.ajax({
                    url: endpoints.responses,
                    type: 'POST',
                    dataType: 'json',
                    data: { id: id },
                    success: function(res) {
                        if (!res.success) {
                            $('#respTableBody').html('<tr><td colspan="6" class="text-center text-danger py-3">' + escapeHtml(res.message || 'Failed to load responses') + '</td></tr>')
                            return
                        }
                        const b = res.data || {}
                        const type = b.type === 'public' ? 'public' : 'private'
                        const maxR = type === 'public' ? Math.max(1, Number(b.max_responses || 1)) : 1
                        const rows = b.responses || []
                        const filled = rows.length
                        const bName = String(b.name || name || '')
                        const seats = Number(b.seats || 0)

                $('#respType').html(type === 'public'
                    ? '<span class="badge badge-info">Public</span>'
                    : '<span class="badge badge-secondary">Private</span>')
                $('#respFloor').text(floorName(b.floor))
                $('#respFilled').text(filled + ' / ' + maxR)
                $('#respSeats').text(seats + ' seat(s)')
                const seatsList = b.seats_list || []
                $('#respSeatList').html(seatsList.length
                    ? seatsList.map(sn => `<span class="badge badge-light border mr-1">${escapeHtml(sn)}</span>`).join('')
                    : '<span class="text-muted">No seats assigned yet</span>')
                        if (type === 'public') {
                            $('#respHeldRow').removeClass('d-none')
                            $('#respHeld').text((seats * maxR) + ' seat(s)')
                        } else {
                            $('#respHeldRow').addClass('d-none')
                        }
                        $('#btnClearResp').prop('disabled', filled === 0)

                        if (!filled) {
                            $('#respTableBody').html('<tr><td colspan="6" class="text-center text-muted py-3">No confirmations yet</td></tr>')
                            $('#respEmptyNote').text('Responses from the invitation page will appear here.')
                            return
                        }

                        $('#respTableBody').html(rows.map((r, i) => {
                            const label = r.name
                                ? escapeHtml(String(r.name).toUpperCase())
                                : (type === 'private' && bName ? escapeHtml(bName) : '<span class="text-muted">&mdash;</span>')
                            const rid = Number(r.responseid || 0)
                            const canDel = rid > 0
                            return `
                            <tr>
                                <td>${i + 1}</td>
                                <td>${label}</td>
                                <td class="text-nowrap">${r.phone ? escapeHtml(r.phone) : '<span class="text-muted">&mdash;</span>'}</td>
                                <td class="text-right text-nowrap"><span class="badge badge-light border">${Number(r.seats || 0)} attendee(s)</span></td>
                                <td class="text-nowrap">${escapeHtml(formatDate(r.created_date))}</td>
                                <td class="text-right">
                                    ${canDel ? `<button type="button" class="btn btn-xs btn-outline-danger btn-del-resp" data-rid="${rid}" data-bid="${escapeHtml(String(b.bookingid || respBookingId))}" title="Remove entry"><i class="fas fa-trash"></i></button>` : ''}
                                </td>
                            </tr>
                        `
                        }).join(''))
                        $('#respEmptyNote').text('')
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText)
                        $('#respTableBody').html('<tr><td colspan="6" class="text-center text-danger py-3">Server error (' + xhr.status + ')</td></tr>')
                    }
                })
            }

            $(document).on('click', '.btn-del-resp', function() {
                const rid = $(this).data('rid')
                const bid = $(this).data('bid')
                Swal.fire({
                    title: 'Remove this attendance entry?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Remove'
                }).then((r) => {
                    if (!r.isConfirmed) return
                    $.ajax({
                        url: endpoints.deleteResponse,
                        type: 'POST',
                        dataType: 'json',
                        data: { responseid: rid, bookingid: bid },
                        success: function(res) {
                            if (!res.success) {
                                Swal.fire('Error', res.message || 'Failed to remove entry', 'error')
                                return
                            }
                            loadResponses(respBookingId, $('#respModalTitle').text().replace('Attendance List — ', ''))
                            loadData()
                            loadStats()
                        },
                        error: function(xhr) {
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            $('#btnClearResp').on('click', function() {
                if (!respBookingId) return
                Swal.fire({
                    title: 'Clear all attendance entries?',
                    text: 'This empties the attendance list for this booking.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Clear All'
                }).then((r) => {
                    if (!r.isConfirmed) return
                    $.ajax({
                        url: endpoints.clearResponses,
                        type: 'POST',
                        dataType: 'json',
                        data: { bookingid: respBookingId },
                        success: function(res) {
                            if (!res.success) {
                                Swal.fire('Error', res.message || 'Failed to clear', 'error')
                                return
                            }
                            loadResponses(respBookingId, $('#respModalTitle').text().replace('Attendance List — ', ''))
                            loadData()
                            loadStats()
                        },
                        error: function(xhr) {
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            $(document).on('click', '.btn-delete', function() {
                const id = $(this).data('id')
                const name = $(this).data('name')

                Swal.fire({
                    title: 'Delete this booking?',
                    text: name,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then(function(res) {
                    if (!res.isConfirmed) {
                        return
                    }

                    $.ajax({
                        url: endpoints.delete,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            id: id
                        },
                        beforeSend: function() {
                            $('input, select, textarea, button').prop('disabled', true);
                            $.LoadingOverlay('show', {
                                background: 'rgba(0, 0, 0, 0.25)'
                            });
                        },
                        success: function(response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to delete booking', 'error')
                                return
                            }

                            Swal.fire('Success', response.message || 'Booking deleted successfully', 'success')
                            loadData()
                            loadStats()
                        },
                        complete: function() {
                            $('input, select, textarea, button').prop('disabled', false);
                            $.LoadingOverlay('hide');
                        },
                        error: function(xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            $('#btnSave').on('click', function() {
                const payload = {
                    id: fields.id.val(),
                    name: fields.name.val(),
                    phone: fields.phone.val(),
                    floor: fields.floor.val(),
                    seats: fields.seats.val(),
                    type: fields.type.val(),
                    max_responses: fields.type.val() === 'public' ? fields.max_responses.val() : '',
                    keterangan: fields.keterangan.val(),
                    tag: fields.tag.val(),
                    status: fields.status.val()
                }

                if (!payload.name.trim()) {
                    Swal.fire('Validation', 'Name is required', 'warning')
                    return
                }
                if (!payload.floor) {
                    Swal.fire('Validation', 'Please select a floor', 'warning')
                    return
                }
                if (!payload.seats || parseInt(payload.seats, 10) < 1) {
                    Swal.fire('Validation', 'Seats per form must be at least 1', 'warning')
                    return
                }
                if (payload.type === 'public' && (!payload.max_responses || parseInt(payload.max_responses, 10) < 1)) {
                    Swal.fire('Validation', 'Max Responses must be at least 1 for Public booking', 'warning')
                    return
                }
                if (!payload.keterangan.trim()) {
                    Swal.fire('Validation', 'Notes are required', 'warning')
                    return
                }

                const isEdit = payload.id !== ''
                const url = isEdit ? endpoints.update : endpoints.create

                $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    data: payload,
                    beforeSend: function() {
                        $('input, select, textarea, button').prop('disabled', true);
                        $.LoadingOverlay('show', {
                            background: 'rgba(0, 0, 0, 0.25)'
                        });
                    },
                    success: function(res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to save booking', 'error')
                            return
                        }

                        Swal.fire('Success', res.message || 'Saved successfully', 'success')
                        modal.modal('hide')
                        loadData()
                        loadStats()
                        loadTags(state.tag)
                    },
                    complete: function() {
                        $('input, select, textarea, button').prop('disabled', false);
                        $.LoadingOverlay('hide');
                    },
                    error: function(xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    }
                })
            })

            modal.on('hidden.bs.modal', function() {
                resetForm()
            })

            loadStats()
            loadData()
            loadTags()
            renderHead()
        })
    </script>
</body>

</html>
