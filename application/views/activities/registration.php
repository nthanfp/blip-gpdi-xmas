<!DOCTYPE html>
<html lang="en">

<head>
    <?php $this->load->view('partial/activities/head.php') ?>
</head>

<body class="<?php $this->load->view('partial/activities/body-class'); ?>">
    <div class="wrapper">
        <?php $this->load->view('partial/activities/sidebar.php') ?>

        <div class="content-wrapper py-4 px-4 text-sm">

            <!-- Print (dropdown: pilih lantai) / Export + Set Quota -->
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                <div class="d-flex align-items-center flex-wrap">
                    <div class="dropdown mr-2 mb-1" id="printFloorToggle" title="Print per floor">
                        <button type="button" class="btn btn-sm btn-danger dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="#" data-floor="1">Floor 1 (Individual)</a>
                            <a class="dropdown-item" href="#" data-floor="2">Floor 2 (Individual)</a>
                            <a class="dropdown-item d-none" data-all="1" href="#" data-floor="">Print All Floors (Group)</a>
                        </div>
                    </div>
                    <div class="mb-1">
                        <button type="button" class="btn btn-sm btn-success" id="btnExport">
                            <i class="fas fa-file-export"></i> Export
                        </button>
                    </div>
                </div>
                <div class="mb-1 d-flex flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2 mb-1" data-toggle="modal" data-target="#modalDeadline" id="btnOpenDeadline">
                        <i class="fas fa-clock mr-1"></i> Set Deadline
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary mb-1" data-toggle="modal" data-target="#modalKuota">
                        <i class="fas fa-sliders-h mr-1"></i> Set Quota
                    </button>
                </div>
            </div>

            <!-- Stats -->
            <div class="row" id="statsRow">
                <div class="col-12 col-md-3 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Floor 1</span>
                            <span class="info-box-number" id="statFloor1">-</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <div class="col-12 col-md-3 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Floor 2</span>
                            <span class="info-box-number" id="statFloor2">-</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <div class="col-12 col-md-3 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Registrations</span>
                            <span class="info-box-number" id="statTotal">-</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
                <div class="col-12 col-md-3 mb-2">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-hourglass-half"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Pending Confirmation</span>
                            <span class="info-box-number" id="statPending">-</span>
                        </div>
                        <!-- /.info-box-content -->
                    </div>
                    <!-- /.info-box -->
                </div>
            </div>

            <!-- Merge selected registrations (Group view) -->
            <div class="card card-outline card-secondary mb-2 d-none" id="mergeBar">
                <div class="card-body py-2 px-2 d-flex align-items-center flex-wrap">
                    <span class="badge badge-info mr-2" id="mergeCount">0 selected</span>
                    <button type="button" class="btn btn-sm btn-primary mr-1" id="btnMerge" disabled>
                        <i class="fas fa-object-group"></i> Merge
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnMergeClear">
                        <i class="fas fa-times"></i> Clear
                    </button>
                    <small class="text-muted d-block w-100 mt-1">Pick 2+ registrations, then Merge into one. Same floor only; attendees &amp; seats move to the target, source rows are deleted.</small>
                </div>
            </div>

            <div class="card card-outline card-secondary mb-0">
                <div class="card-header py-1 px-2 view-header">
                    <h3 class="card-title text-sm py-1 mb-0"><i class="fas fa-list mr-1"></i> <span id="viewTitle">Registration List</span></h3>
                    <div class="view-toggle" role="group" aria-label="View switcher">
                        <button type="button" class="view-btn" id="btnViewGroup" title="Group view">
                            <i class="fas fa-layer-group"></i><span class="d-none d-md-inline">Group</span>
                        </button>
                        <button type="button" class="view-btn active" id="btnViewPeople" title="Individual view">
                            <i class="fas fa-user"></i><span class="d-none d-md-inline">Individual</span>
                        </button>
                        <button type="button" class="view-btn" id="btnViewDupes" title="Duplicate registrations (same phone in 2+ codes)">
                            <i class="fas fa-clone"></i><span class="d-none d-md-inline">Dupes</span>
                        </button>
                    </div>
                </div>
                <div class="card-body py-2 px-2 border-bottom">
                    <!-- Filter 1 row utama; age bisa turun baris, tombol selalu paling kanan (ml-auto) -->
                    <div class="row">
                        <div class="col-12 col-md-4 mb-2">
                            <label class="mb-0">Search</label>
                            <input type="text" class="form-control form-control-sm" id="search"
                                placeholder="Phone / code / attendee name..." autocomplete="off">
                        </div>
                        <div class="col-6 col-md-2 mb-2">
                            <label class="mb-0">Floor</label>
                            <select class="form-control form-control-sm" id="filterFloor">
                                <option value="">All</option>
                                <option value="1">Floor 1</option>
                                <option value="2">Floor 2</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-2">
                            <label class="mb-0">Status</label>
                            <select class="form-control form-control-sm" id="filterStatus">
                                <option value="">All</option>
                                <option value="0">Pending</option>
                                <option value="1">Confirmed</option>
                                <option value="2">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-2" id="ageMinWrap">
                            <label class="mb-0">Age min</label>
                            <input type="number" class="form-control form-control-sm" id="ageMin" min="0" max="120" placeholder="0" autocomplete="off">
                        </div>
                        <div class="col-6 col-md-2 mb-2" id="ageMaxWrap">
                            <label class="mb-0">Age max</label>
                            <input type="number" class="form-control form-control-sm" id="ageMax" min="0" max="120" placeholder="120" autocomplete="off">
                        </div>
                        <div class="col-6 col-md-2 mb-2">
                            <label class="mb-0">Show</label>
                            <select class="form-control form-control-sm" id="perPage">
                                <option value="10">10</option>
                                <option value="25" selected>25</option>
                                <option value="50">50</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2 mb-2 ml-md-auto">
                            <label class="mb-0 d-none d-md-block">&nbsp;</label>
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
                    <table class="table table-sm table-striped mb-0 text-nowrap">
                        <thead>
                            <tr id="tableHead">
                                <th class="d-none">ID</th>
                                <th>Code</th>
                                <th>Phone</th>
                                <th>Floor</th>
                                <th>Attendees</th>
                                <th class="text-center">Status</th>
                                <th>Date</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Loading...</td>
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

        <!-- Quota Modal -->
        <div class="modal fade" id="modalKuota" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-sliders-h mr-1"></i> Floor Quota Settings</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mb-2">
                            <label>Floor 1 Capacity</label>
                            <input type="number" class="form-control form-control-sm" id="capFloor1"
                                min="0" max="10000" placeholder="e.g. 120" autocomplete="off">
                        </div>
                        <div class="form-group mb-0">
                            <label>Floor 2 Capacity</label>
                            <input type="number" class="form-control form-control-sm" id="capFloor2"
                                min="0" max="10000" placeholder="e.g. 85" autocomplete="off">
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary btn-sm" id="btnSaveCap">
                            <i class="fas fa-save mr-1"></i> Save Quota
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Set Deadline pendaftaran -->
        <div class="modal fade" id="modalDeadline" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-clock mr-1"></i> Registration Deadline</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="dlEnabled">
                            <label class="custom-control-label font-weight-bold" for="dlEnabled">Enable deadline</label>
                        </div>
                        <div id="dlFields">
                            <div class="form-group mb-2">
                                <label>Date</label>
                                <input type="date" class="form-control form-control-sm" id="dlDate" autocomplete="off">
                                <small class="text-muted" id="dlDayName">Day name will appear here</small>
                            </div>
                            <div class="form-group mb-0">
                                <label>Time <span class="text-muted">(24h)</span></label>
                                <input type="time" class="form-control form-control-sm" id="dlTime" value="23:59" autocomplete="off">
                            </div>
                        </div>
                        <div class="alert alert-info py-2 px-3 mb-0 mt-3 d-none" id="dlStatusInfo"></div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary btn-sm" id="btnSaveDeadline">
                            <i class="fas fa-save mr-1"></i> Save Deadline
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Confirm/Cancel (pick attendees) -->
        <div class="modal fade" id="modalStatus" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalStatusTitle"></h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="custom-control custom-checkbox mb-2 pb-2 border-bottom">
                            <input type="checkbox" class="custom-control-input" id="statusCheckAll" checked>
                            <label class="custom-control-label font-weight-bold" for="statusCheckAll">Select all attendees</label>
                        </div>
                        <div id="statusAttendeeList"></div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary btn-sm" id="btnStatusSubmit"></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Confirm to WhatsApp (dupes) -->
        <div class="modal fade" id="modalDupeWa" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fab fa-whatsapp mr-1 text-success"></i> Confirm to WhatsApp</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row text-sm mb-2 pb-2 border-bottom">
                            <div class="col-6"><span class="text-muted">Phone:</span> <span id="dupeWaPhone" class="text-dark">-</span></div>
                            <div class="col-6"><span class="text-muted">Name:</span> <span id="dupeWaName" class="text-dark">-</span></div>
                        </div>
                        <label class="mb-1">Message <span class="text-muted">(editable)</span></label>
                        <textarea class="form-control form-control-sm" id="dupeWaMessage" rows="12"></textarea>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success btn-sm" id="btnDupeWaSend">
                            <i class="fab fa-whatsapp mr-1"></i> Confirm to WhatsApp
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Merge: pilih registrasi target -->
        <div class="modal fade" id="modalMerge" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-object-group mr-1"></i> Merge Registrations</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="text-sm mb-2">All attendees (and their seats) move into the <strong>target</strong> registration. Source registrations are deleted. Target keeps its phone, code, floor &amp; status.</p>
                        <div id="mergeTargetList"></div>
                        <div class="alert alert-warning py-2 px-2 mb-0 text-sm d-none" id="mergeFloorWarn">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Selected registrations span different floors — merge only works within one floor.
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary btn-sm" id="btnMergeSubmit" disabled>
                            <i class="fas fa-object-group mr-1"></i> Merge into target
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Change Floor (Group) -->
        <div class="modal fade" id="modalChangeFloor" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-layer-group mr-1"></i> Change Floor</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <span class="text-muted">Registration:</span>
                            <code id="cfCode" class="text-dark"></code>
                            &mdash; currently <b id="cfCurrentFloor"></b>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted">Attendees:</span> <b id="cfPeople"></b>
                            <small class="text-muted">(counts toward target floor quota)</small>
                        </div>
                        <div class="form-group mb-2">
                            <label class="mb-0">Move to</label>
                            <select class="form-control form-control-sm" id="cfTargetFloor">
                                <option value="1">Floor 1</option>
                                <option value="2">Floor 2</option>
                            </select>
                        </div>
                        <div class="alert alert-info py-2 px-3 mb-0 text-sm" id="cfQuotaInfo">
                            Loading quota...
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle mr-1"></i> If any attendee already has a seat in Seating Layout, release it first — seats are bound to a floor.
                        </small>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary btn-sm" id="btnChangeFloorSubmit" disabled>
                            <i class="fas fa-exchange-alt mr-1"></i> Change Floor
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Detail -->
        <div class="modal fade" id="modalDetail" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-clipboard-list mr-1"></i> Registration Detail</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="detailBody">
                        <div class="text-center text-muted py-3">Loading...</div>
                    </div>
                    <div class="modal-footer">
                        <a href="#" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm d-none" id="btnViewRegistration">
                            <i class="fas fa-external-link-alt mr-1"></i> View Registration
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <?php $this->load->view('partial/activities/footer.php') ?>
    </div>

    <?php $this->load->view('partial/activities/foot.php') ?>

    <style>
        .card-header.view-header {
            display: flex;
            align-items: center;
            min-height: 34px;
        }

        .card-header.view-header .card-title {
            flex: 1 1 0;
            margin-bottom: 0;
            line-height: 1.2;
        }

        .view-toggle {
            flex: 0 0 auto;
            display: inline-flex;
            gap: 4px;
            align-items: center;
        }

        .view-toggle .view-btn {
            width: auto;
            min-width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background: #fff;
            color: #6c757d;
            padding: 0 8px;
            margin: 0;
            line-height: 1;
            font-size: 12px;
        }

        .view-toggle .view-btn:hover {
            border-color: #6c757d;
            color: #6c757d;
        }

        .view-toggle .view-btn.active {
            background: #6c757d;
            border-color: #6c757d;
            color: #fff;
        }

        #ageMinWrap, #ageMaxWrap {
            display: none;
        }
    </style>

    <script>
        $(function () {
            const endpoints = {
                list: '<?= site_url("activities/registration/data_list") ?>',
                people: '<?= site_url("activities/registration/data_list_people") ?>',
                dupes: '<?= site_url("activities/registration/data_list_duplicates") ?>',
                stats: '<?= site_url("activities/registration/data_stats") ?>',
                detail: '<?= site_url("activities/registration/data_detail") ?>',
                status: '<?= site_url("activities/registration/data_status") ?>',
                delete: '<?= site_url("activities/registration/data_delete") ?>',
                deleteAttendee: '<?= site_url("activities/registration/data_delete_attendee") ?>',
                addAttendee: '<?= site_url("activities/registration/data_add_attendee") ?>',
                updateAttendee: '<?= site_url("activities/registration/data_update_attendee") ?>',
                updatePhone: '<?= site_url("activities/registration/data_update_phone") ?>',
                merge: '<?= site_url("activities/registration/data_merge") ?>',
                changeFloor: '<?= site_url("activities/registration/data_change_floor") ?>',
                capacity: '<?= site_url("activities/registration/data_capacity") ?>',
                deadline: '<?= site_url("activities/registration/data_deadline") ?>'
            }

            const state = {
                page: 1,
                perPage: 25,
                search: '',
                floor: '',
                status: '',
                ageMin: '',
                ageMax: '',
                view: 'people',
                sortBy: 'date',
                sortOrder: 'desc'
            }

            const tableBody = $('#tableBody')
            const pagination = $('#pagination')
            const tableInfo = $('#tableInfo')

            const escapeHtml = (value) => $('<div>').text(value == null ? '' : String(value)).html()
            const upperName = (value) => String(value == null ? '' : value).toUpperCase()

            /* Print = dropdown: pilih Floor 1 / Floor 2 lalu langsung print.
               Aktif di tab Individual (data_print) dan Group (data_print_group).
               Filter lain (search/status/sort) mengikuti form filter yang sudah di-Apply. */
            let printFloor = '1'

            const openPrintUrl = () => {
                if (state.view !== 'people' && state.view !== 'group') return
                const params = []
                if (state.search !== '') params.push(`search=${encodeURIComponent(state.search)}`)
                /* floor kosong = All Floors (hanya group) */
                if (printFloor !== '') params.push(`floor=${encodeURIComponent(printFloor)}`)
                if (state.status !== '') params.push(`status=${encodeURIComponent(state.status)}`)
                if (state.sortBy !== '') params.push(`sort_by=${encodeURIComponent(state.sortBy)}`)
                if (state.sortOrder !== '') params.push(`sort_order=${encodeURIComponent(state.sortOrder)}`)
                const query = params.join('&')
                const endpoint = state.view === 'group' ? 'data_print_group' : 'data_print'
                openReportUrl('<?= site_url("activities/registration") ?>/' + endpoint + (query ? `?${query}` : ''))
            }

            $('#printFloorToggle .dropdown-item').on('click', function (e) {
                e.preventDefault()
                /* data-floor="" (All Floors) → printFloor '' ; selain itu default '1' */
                printFloor = $(this).is('[data-all]') ? '' : String($(this).data('floor') || '1')
                $('#printFloorToggle .dropdown-item').removeClass('active')
                $(this).addClass('active')
                openPrintUrl()
            })

            const openReportUrl = (url) => {
                window.open(url, '_blank', 'noopener,noreferrer')
            }

            const getTimestamp = () => {
                const d = new Date()
                const pad = (n) => String(n).padStart(2, '0')
                return `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()}_${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
            }

            /* Print aktif di tab Individual & Group; Export hanya di Individual.
               Label dropdown menyesuaikan tab aktif: "Floor 1 (Individual)" / "Floor 1 (Group)". */
            const updatePrintExport = () => {
                const canPrint = state.view === 'people' || state.view === 'group'
                $('#printFloorToggle .dropdown-toggle').prop('disabled', !canPrint)
                $('#btnExport').prop('disabled', state.view !== 'people')

                const suffix = state.view === 'group' ? '(Group)' : '(Individual)'
                $('#printFloorToggle .dropdown-item').each(function () {
                    if ($(this).data('all')) return /* item All Floors: label tetap */
                    $(this).text(`Floor ${$(this).data('floor')} ${suffix}`)
                })
                /* Print All Floors: hanya di tab Group */
                $('#printFloorToggle .dropdown-item[data-all]').toggleClass('d-none', state.view !== 'group')
            }

            $('#btnExport').on('click', function () {
                if (state.view !== 'people') return
                const params = []
                if (state.search !== '') params.push(`search=${encodeURIComponent(state.search)}`)
                const floor = state.floor || printFloor
                params.push(`floor=${encodeURIComponent(floor)}`)
                if (state.status !== '') params.push(`status=${encodeURIComponent(state.status)}`)
                if (state.sortBy !== '') params.push(`sort_by=${encodeURIComponent(state.sortBy)}`)
                if (state.sortOrder !== '') params.push(`sort_order=${encodeURIComponent(state.sortOrder)}`)
                const query = params.join('&')
                const timestamp = getTimestamp()
                const filename = `registration_people_${timestamp}`
                const url = '<?= site_url("activities/registration/data_printhtml") ?>/' + filename + '/1' + (query ? `?${query}` : '')
                openReportUrl(url)
            })

            const waLink = (phone) => {
                let n = String(phone == null ? '' : phone).replace(/\D/g, '')
                if (!n) return ''
                if (n.charAt(0) === '0') n = '62' + n.substring(1)
                else if (n.charAt(0) === '8') n = '62' + n
                return 'https://wa.me/' + n
            }

            const formatDate = (value) => {
                if (!value) return '-'
                const d = new Date(value)
                if (isNaN(d)) return value
                const pad = (n) => String(n).padStart(2, '0')
                return `${pad(d.getDate())} ${d.toLocaleString('en-US', { month: 'short' })} ${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`
            }

            const statusBadge = (s) => {
                s = Number(s)
                if (s === 1) return '<span class="badge badge-success">CONFIRMED</span>'
                if (s === 2) return '<span class="badge badge-danger">CANCELLED</span>'
                return '<span class="badge badge-warning">PENDING</span>'
            }

            const confirmedCount = (confirmed, total) => {
                const x = Number(confirmed || 0)
                const y = Number(total || 0)
                return `${x}/${y}`
            }

            const truncateNames = (names) => {
                if (!names) return '-'
                const u = String(names).toUpperCase()
                return u.length > 60 ? u.substring(0, 60) + '...' : u
            }

            const loadStats = () => {
                $.ajax({
                    url: endpoints.stats,
                    type: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        if (!res.success || !res.data) return
                        const floors = res.data.floors || []
                        const t = res.data.totals || {}

                        floors.forEach((f) => {
                            const el = f.floor === 1 ? $('#statFloor1') : $('#statFloor2')
                            const bookedInfo = Number(f.booked || 0) > 0
                                ? ` <span class="text-warning font-weight-normal">(booked ${f.booked})</span>`
                                : ''
                            el.html(`${f.remaining} <span class="text-muted font-weight-normal">/ ${f.capacity} Seats</span>${bookedInfo}`)

                            const capInput = f.floor === 1 ? $('#capFloor1') : $('#capFloor2')
                            capInput.val(f.capacity)
                        })

                        $('#statTotal').html(`${Number(t.people || 0)}  <span class="text-muted font-weight-normal"> People</span>`)
                        $('#statPending').text(Number(t.pending || 0))
                    }
                })
            }

            const thSort = (key, label, align, style) => {
                const active = state.sortBy === key
                const icon = active ? (state.sortOrder === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort'
                const iconCls = active ? 'text-secondary' : 'text-muted'
                return `<th class="th-sort${align ? ' ' + align : ''}" data-sort="${key}" style="cursor:pointer; user-select:none;${style ? ';' + style : ''}" title="Sort by ${label}">
                    ${label} <i class="fas ${icon} ml-1 ${iconCls}"></i>
                </th>`
            }

            const renderHead = () => {
                if (state.view === 'dupes') {
                    $('#tableHead').html(`
                        ${thSort('phone', 'Phone')}
                        <th>Name</th>
                        <th>Registrations</th>
                        ${thSort('total', 'Total', 'text-center', 'width:70px')}
                        <th class="text-right">Action</th>`)
                    return
                }

                const people = state.view === 'people'
                const group = state.view === 'group'
                $('#tableHead').html(`
                    ${group ? '<th style="width:28px"><input type="checkbox" id="checkAllMerge" title="Select all on page"></th>' : '<th class="d-none">ID</th>'}
                    ${thSort('code', 'Code')}
                    ${thSort('phone', 'Phone')}
                    ${thSort('floor', 'Floor')}
                    ${thSort(people ? 'name' : 'attendees', people ? 'Name' : 'Attendees')}
                    ${people ? thSort('age', 'Age', 'text-center', 'width:60px') : ''}
                    ${people ? thSort('seat', 'Seat', 'text-right', 'width:70px') : ''}
                    ${thSort('status', 'Status', 'text-center')}
                    ${thSort('date', 'Date')}
                    <th class="text-right">Action</th>`)
            }

            const setView = (view) => {
                if (state.view === view) return
                state.view = view
                state.page = 1
                state.sortBy = view === 'dupes' ? 'phone' : 'date'
                state.sortOrder = view === 'dupes' ? 'asc' : 'desc'
                $('#btnViewGroup').toggleClass('active', view === 'group')
                $('#btnViewPeople').toggleClass('active', view === 'people')
                $('#btnViewDupes').toggleClass('active', view === 'dupes')
                $('#viewTitle').text(view === 'dupes' ? 'Duplicate Registrations' : 'Registration List')
                $('#ageMinWrap, #ageMaxWrap').toggle(view === 'people')
                /* All Floors hanya valid di tab Group; pindah tab → reset ke Floor 1 */
                if (view !== 'group' && printFloor === '') {
                    printFloor = '1'
                    $('#printFloorToggle .dropdown-item').removeClass('active')
                    $('#printFloorToggle .dropdown-item[data-floor="1"]').addClass('active')
                }
                clearMergeSelection()
                updatePrintExport()
                renderHead()
                loadData()
            }

            $('#btnViewGroup').on('click', function () {
                setView('group')
            })

            $('#btnViewPeople').on('click', function () {
                setView('people')
            })

            $('#btnViewDupes').on('click', function () {
                setView('dupes')
            })

            $(document).on('click', '.th-sort', function () {
                const key = String($(this).data('sort') || '')
                if (!key) return
                if (state.sortBy === key) {
                    state.sortOrder = state.sortOrder === 'asc' ? 'desc' : 'asc'
                } else {
                    state.sortBy = key
                    state.sortOrder = (key === 'date' || key === 'total') ? 'desc' : 'asc'
                }
                state.page = 1
                renderHead()
                loadData()
            })

            const renderActions = (id) => `
                <button type="button" class="btn btn-xs btn-outline-info btn-detail" data-id="${escapeHtml(id)}" title="Detail">
                    <i class="fas fa-eye"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-success btn-confirm" data-id="${escapeHtml(id)}" title="Confirm">
                    <i class="fas fa-check"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-warning btn-cancel" data-id="${escapeHtml(id)}" title="Cancel">
                    <i class="fas fa-ban"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-danger btn-delete" data-id="${escapeHtml(id)}" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>`

            const renderPersonActions = (row) => `
                <button type="button" class="btn btn-xs btn-outline-info btn-detail" data-id="${escapeHtml(row.registrationid)}" title="Detail">
                    <i class="fas fa-eye"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-success btn-person-confirm" data-reg="${escapeHtml(row.registrationid)}" data-att="${escapeHtml(row.attendeeid)}" data-status="${escapeHtml(row.status)}" title="Confirm">
                    <i class="fas fa-check"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-warning btn-person-cancel" data-reg="${escapeHtml(row.registrationid)}" data-att="${escapeHtml(row.attendeeid)}" data-status="${escapeHtml(row.status)}" title="Cancel">
                    <i class="fas fa-ban"></i>
                </button>
                <button type="button" class="btn btn-xs btn-outline-danger btn-person-delete" data-reg="${escapeHtml(row.registrationid)}" data-att="${escapeHtml(row.attendeeid)}" data-name="${escapeHtml(row.name)}" title="Delete">
                    <i class="fas fa-trash"></i>
                </button>`

            const dupeGroups = {}
            const selectedRegs = new Map() /* registrationid -> { code, floor, status, people, names } */

            const isGroupView = () => state.view === 'group'

            const updateMergeBar = () => {
                const n = selectedRegs.size
                $('#mergeCount').text(n + ' selected')
                $('#mergeBar').toggleClass('d-none', !isGroupView() || n === 0)
                $('#btnMerge').prop('disabled', n < 2)
            }

            const clearMergeSelection = () => {
                selectedRegs.clear()
                $('#tableBody').find('.row-check').prop('checked', false)
                $('#checkAllMerge').prop('checked', false).prop('indeterminate', false)
                updateMergeBar()
            }

            const syncMergeCheckAll = () => {
                if (!isGroupView()) return
                const boxes = $('#tableBody').find('.row-check')
                const checked = boxes.filter(':checked').length
                $('#checkAllMerge').prop('checked', boxes.length > 0 && checked === boxes.length)
                $('#checkAllMerge').prop('indeterminate', checked > 0 && checked < boxes.length)
            }

            const renderDupesRows = (groups) => {
                Object.keys(dupeGroups).forEach((k) => delete dupeGroups[k])
                return groups.map((g) => {
                    const regs = g.regs || []
                    const count = Number(g.count || regs.length)
                    const countBadge = count >= 3
                        ? `<span class="badge badge-danger">${count}x</span>`
                        : `<span class="badge badge-warning">${count}x</span>`
                    const lines = regs.map((r) => `
                        <div class="mb-1">
                            <button type="button" class="btn btn-xs btn-outline-info btn-detail mr-1 px-1" data-id="${escapeHtml(r.registrationid)}" title="View registration detail"><code class="mb-0">${escapeHtml(r.ref_code)}</code></button>
                            <span class="text-muted">Floor ${escapeHtml(r.floor)}</span>
                            ${statusBadge(r.status)}
                            <span class="text-muted ml-1">${escapeHtml(formatDate(r.created_date))}</span>
                        </div>`).join('')

                    const key = String(g.phone || '')
                    dupeGroups[key] = g

                    return `
                    <tr>
                        <td class="text-nowrap">${escapeHtml(g.phone)}</td>
                        <td class="text-nowrap"><strong>${escapeHtml(upperName(g.name))}</strong></td>
                        <td>${lines}</td>
                        <td class="text-center">${countBadge}</td>
                        <td class="text-right text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-success btn-dupe-wa" data-key="${escapeHtml(key)}" title="Confirm to WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </button>
                        </td>
                    </tr>`
                }).join('')
            }

            const loadData = () => {
                $.ajax({
                    url: state.view === 'dupes' ? endpoints.dupes : (state.view === 'people' ? endpoints.people : endpoints.list),
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        page: state.page,
                        per_page: state.perPage,
                        search: state.search,
                        floor: state.floor,
                        status: state.status,
                        age_min: state.ageMin,
                        age_max: state.ageMax,
                        sort_by: state.sortBy,
                        sort_order: state.sortOrder
                    },
                    beforeSend: function () {
                        $.LoadingOverlay('show', {
                            background: 'rgba(0, 0, 0, 0.25)'
                        });
                    },
                    success: function (res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to load data', 'error')
                            return
                        }

                        const rows = res.data || []
                        const pag = res.pagination || {}

                        if (!rows.length) {
                            const emptyMsg = state.view === 'dupes'
                                ? 'No duplicate registrations found (same phone in 2+ codes)'
                                : 'No data found'
                            const cols = state.view === 'dupes' ? 5 : (state.view === 'group' ? 9 : 10)
                            tableBody.html(`<tr><td colspan="${cols}" class="text-center text-muted py-4">${emptyMsg}</td></tr>`)
                        } else if (state.view === 'dupes') {
                            tableBody.html(renderDupesRows(rows))
                        } else {
                            const html = rows.map((row) => {
                                if (state.view === 'people') {
                                    const actions = renderPersonActions(row)
                                    const seatHtml = (row.seat_number != null && row.seat_number !== '')
                                        ? escapeHtml(row.seat_sec || row.seat_number)
                                        : '<span class="text-muted">&mdash;</span>'
                                    return `
                                <tr>
                                    <td class="d-none">${escapeHtml(row.attendeeid)}</td>
                                    <td><code>${escapeHtml(row.ref_code || '-')}</code></td>
                                    <td>${escapeHtml(row.phone || '-')}</td>
                                    <td>${escapeHtml('Floor ' + row.floor)}</td>
                                    <td>${escapeHtml(upperName(row.name))}</td>
                                    <td class="text-center">${row.age != null && row.age !== '' ? escapeHtml(row.age) : '-'}</td>
                                    <td class="text-right text-nowrap">${seatHtml}</td>
                                    <td class="text-center">${statusBadge(row.status)}</td>
                                    <td class="text-nowrap">${escapeHtml(formatDate(row.created_date))}</td>
                                    <td class="text-right text-nowrap">${actions}</td>
                                </tr>`
                                }

                                const actions = renderActions(row.registrationid)
                                const rid = String(row.registrationid)
                                const checked = selectedRegs.has(rid) ? 'checked' : ''
                                const floorBtn = `
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-change-floor" title="Change floor"
                                        data-id="${escapeHtml(rid)}" data-floor="${escapeHtml(row.floor)}"
                                        data-people="${escapeHtml(row.attendee_count)}" data-code="${escapeHtml(row.ref_code || '')}">
                                        <i class="fas fa-layer-group"></i>
                                    </button>`
                                return `
                                <tr>
                                    <td><input type="checkbox" class="row-check" data-id="${escapeHtml(rid)}"
                                        data-code="${escapeHtml(row.ref_code || '')}"
                                        data-floor="${escapeHtml(row.floor)}"
                                        data-status="${escapeHtml(row.status)}"
                                        data-people="${escapeHtml(row.attendee_count)}"
                                        data-names="${escapeHtml(row.attendee_names || '')}" ${checked}></td>
                                    <td class="d-none">${escapeHtml(row.registrationid)}</td>
                                    <td><code>${escapeHtml(row.ref_code || '-')}</code></td>
                                    <td>${escapeHtml(row.phone || '-')}</td>
                                    <td>${escapeHtml('Floor ' + row.floor)}</td>
                                    <td style="max-width: 240px; font-size: 11px;">
                                        <strong>${escapeHtml(row.attendee_count)} people</strong><br>
                                        <span class="text-muted">${escapeHtml(truncateNames(row.attendee_names))}</span>
                                    </td>
                                    <td class="text-center">${confirmedCount(row.confirmed_count, row.attendee_count)}</td>
                                    <td class="text-nowrap">${escapeHtml(formatDate(row.created_date))}</td>
                                    <td class="text-right text-nowrap">${floorBtn}${actions}</td>
                                </tr>`
                            }).join('')
                            tableBody.html(html)
                            if (isGroupView()) {
                                syncMergeCheckAll()
                                updateMergeBar()
                            }
                        }

                        const total = Number(pag.total || 0)
                        const page = Number(pag.page || 1)
                        const perPage = Number(pag.per_page || state.perPage)
                        const start = total === 0 ? 0 : ((page - 1) * perPage) + 1
                        const end = Math.min(total, page * perPage)

                        tableInfo.text(total === 0 ?
                            'Showing 0 to 0 of 0 entries' :
                            `Showing ${start} to ${end} of ${total} entries`)

                        const totalPages = Number(pag.total_pages || 0)
                        const currentPage = Number(pag.page || 1)
                        const hasPrev = !!pag.has_prev
                        const hasNext = !!pag.has_next

                        if (totalPages <= 1) {
                            pagination.html('')
                            return
                        }

                        const items = []
                        items.push(`<li class="page-item ${hasPrev ? '' : 'disabled'}"><a class="page-link" href="#" data-page="1">First</a></li>`)
                        items.push(`<li class="page-item ${hasPrev ? '' : 'disabled'}"><a class="page-link" href="#" data-page="${Math.max(1, currentPage - 1)}">Prev</a></li>`)

                        for (let i = 1; i <= totalPages; i++) {
                            if (i > 3 && i < totalPages - 1 && Math.abs(i - currentPage) > 1) {
                                if (items[items.length - 1] !== '<li class="page-item disabled"><span class="page-link">...</span></li>') {
                                    items.push('<li class="page-item disabled"><span class="page-link">...</span></li>')
                                }
                                continue
                            }
                            items.push(`<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`)
                        }

                        items.push(`<li class="page-item ${hasNext ? '' : 'disabled'}"><a class="page-link" href="#" data-page="${Math.min(totalPages, currentPage + 1)}">Next</a></li>`)
                        items.push(`<li class="page-item ${hasNext ? '' : 'disabled'}"><a class="page-link" href="#" data-page="${totalPages}">Last</a></li>`)

                        pagination.html(items.join(''))
                    },
                    error: function (xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    },
                    complete: function () {
                        $.LoadingOverlay('hide');
                    }
                })
            }

            const refresh = () => {
                loadData()
                loadStats()
            }

            $('#btnApply').on('click', function () {
                state.page = 1
                state.search = $('#search').val().trim()
                state.floor = $('#filterFloor').val()
                state.status = $('#filterStatus').val()
                state.ageMin = $('#ageMin').val()
                state.ageMax = $('#ageMax').val()
                state.perPage = parseInt($('#perPage').val(), 10) || 10
                refresh()
            })

            $('#btnReset').on('click', function () {
                $('#search').val('')
                $('#filterFloor').val('')
                $('#filterStatus').val('')
                $('#ageMin').val('')
                $('#ageMax').val('')
                $('#perPage').val('25')
                state.page = 1
                state.perPage = 25
                state.search = ''
                state.floor = ''
                state.status = ''
                state.ageMin = ''
                state.ageMax = ''
                refresh()
            })

            $('#pagination').on('click', '.page-link', function (e) {
                e.preventDefault()
                const page = parseInt($(this).data('page'), 10)
                if (!page || $(this).closest('.page-item').hasClass('disabled') || $(this).closest('.page-item').hasClass('active')) {
                    return
                }
                state.page = page
                loadData()
            })

            /* Detail */
            let detailRegId = null

            const openDetail = (id) => {
                detailRegId = id
                $('#detailBody').html('<div class="text-center text-muted py-3">Loading...</div>')
                $('#btnViewRegistration').addClass('d-none').attr('href', '#')
                $('#modalDetail').modal('show')

                $.ajax({
                    url: endpoints.detail,
                    type: 'GET',
                    dataType: 'json',
                    data: { id: id },
                    success: function (res) {
                        if (!res.success) {
                            $('#detailBody').html('<div class="alert alert-warning mb-0 py-2 text-sm"><i class="fas fa-exclamation-triangle mr-1"></i> Data not found.</div>')
                            return
                        }
                        renderDetail(res.data)
                    }
                })
            }

            const renderDetail = (d) => {
                const attendees = d.attendees || []
                const wa = waLink(d.phone)
                detailRegId = d.registrationid

                if (d.ref_code) {
                    $('#btnViewRegistration')
                        .attr('href', '<?= site_url('p/') ?>' + encodeURIComponent(d.ref_code))
                        .removeClass('d-none')
                }
                const seatCell = (a) => {
                    if (a.seat_number) return escapeHtml(a.seat_sec || a.seat_number)
                    if (a.status == 1) return '<span class="text-muted">No seat</span>'
                    return '<span class="text-muted">&mdash;</span>'
                }
                const rows = attendees.map((a, i) => `
                    <tr>
                        <td class="text-center text-muted" style="width:36px">${i + 1}</td>
                        <td>${escapeHtml(upperName(a.name))}</td>
                        <td class="text-right text-nowrap" style="width:70px">${escapeHtml(a.age)} yrs</td>
                        <td class="text-right text-nowrap" style="width:70px">${seatCell(a)}</td>
                        <td class="text-center text-nowrap" style="width:90px">${statusBadge(a.status)}</td>
                        <td class="text-center text-nowrap" style="width:70px">
                            <button type="button" class="btn btn-xs btn-outline-secondary btn-att-edit" title="Edit"
                                data-att="${escapeHtml(a.attendeeid)}" data-name="${escapeHtml(a.name)}" data-age="${escapeHtml(a.age)}">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-danger btn-att-delete" title="Delete"
                                data-att="${escapeHtml(a.attendeeid)}" data-name="${escapeHtml(a.name)}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>`).join('')

                const remaining = Number(d.remaining || 0)
                const remainingBadge = remaining > 0
                    ? `<span class="badge badge-success">${remaining} seat(s) left</span>`
                    : `<span class="badge badge-danger">No seats left</span>`

                $('#detailBody').html(`
                    <div class="row text-sm mb-2">
                        <div class="col-6 mb-1"><span class="text-muted">Code:</span> <code class="text-dark">${escapeHtml(d.ref_code || '-')}</code></div>
                        <div class="col-6 mb-1"><span class="text-muted">Phone:</span>
                            <span id="phoneView">
                            ${d.phone ? `
                                <span class="text-dark">${escapeHtml(d.phone)}</span>
                                <button type="button" class="btn btn-xs btn-outline-secondary ml-1 p-0 px-1" id="btnCopyPhone" data-phone="${escapeHtml(d.phone)}" title="Copy number"><i class="far fa-copy"></i></button>
                                ${wa ? `<a href="${wa}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-success ml-1 p-0 px-1" title="Open WhatsApp"><i class="fab fa-whatsapp text-success"></i></a>` : ''}
                            ` : '<span class="text-muted">-</span>'}
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-secondary ml-1 p-0 px-1" id="btnEditPhone" title="Ubah nomor"><i class="fas fa-pen"></i></button>
                            <span id="phoneEditWrap" class="d-none">
                                <span class="input-group input-group-sm mt-1" style="max-width:260px">
                                    <input type="text" class="form-control" id="phoneInput" value="${escapeHtml(d.phone || '')}"
                                        placeholder="08xx / 628xx" maxlength="16" autocomplete="off">
                                    <span class="input-group-append">
                                        <button type="button" class="btn btn-primary" id="btnPhoneSave" title="Simpan"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-secondary" id="btnPhoneCancel" title="Batal"><i class="fas fa-times"></i></button>
                                    </span>
                                </span>
                            </span>
                        </div>
                        <div class="col-6 mb-1"><span class="text-muted">Floor:</span> ${escapeHtml('Floor ' + d.floor)}</div>
                        <div class="col-6 mb-1"><span class="text-muted">Registered:</span> ${escapeHtml(formatDate(d.created_date))}</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                        <h6 class="mb-0 text-sm"><i class="fas fa-users mr-1 text-muted"></i> Attendee List
                            <span class="badge badge-secondary ml-1">${attendees.length} PEOPLE</span>
                            ${remainingBadge}
                        </h6>
                        <button type="button" class="btn btn-xs btn-primary mt-1 mt-md-0" id="btnAttAdd"
                            ${Number(d.status) === 2 || remaining < 1 ? 'disabled' : ''}>
                            <i class="fas fa-plus mr-1"></i> Add Attendee
                        </button>
                    </div>

                    <div class="card card-outline card-secondary mb-2 d-none" id="attFormCard">
                        <div class="card-header py-1 px-2">
                            <h6 class="card-title mb-0 text-sm" id="attFormTitle">Add Attendee</h6>
                        </div>
                        <div class="card-body py-2 px-2">
                            <input type="hidden" id="attFormId" value="">
                            <div class="form-row">
                                <div class="form-group col-12 col-sm-7 mb-2">
                                    <label class="mb-0">Name</label>
                                    <input type="text" class="form-control form-control-sm" id="attFormName"
                                        maxlength="50" placeholder="Full name" autocomplete="off">
                                </div>
                                <div class="form-group col-6 col-sm-3 mb-2">
                                    <label class="mb-0">Age</label>
                                    <input type="number" class="form-control form-control-sm" id="attFormAge"
                                        min="0" max="120" value="0" autocomplete="off">
                                </div>
                                <div class="form-group col-6 col-sm-2 mb-2 d-flex align-items-end">
                                    <div class="d-flex w-100">
                                        <button type="button" class="btn btn-sm btn-primary mr-1 flex-grow-1" id="btnAttSave">
                                            <i class="fas fa-save"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-secondary" id="btnAttCancel" title="Cancel">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted d-block" id="attFormHint"></small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered mb-0 text-sm">
                            <thead><tr><th class="text-center" style="width:36px">#</th><th>Name</th><th class="text-right" style="width:70px">Age</th><th class="text-right" style="width:70px">Seat</th><th class="text-center" style="width:90px">Status</th><th class="text-center" style="width:70px">Action</th></tr></thead>
                            <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted py-3">No attendees yet</td></tr>'}</tbody>
                        </table>
                    </div>`)
            }

            $(document).on('click', '.btn-detail', function () {
                openDetail($(this).data('id'))
            })

            const hideAttForm = () => {
                $('#attFormCard').addClass('d-none')
                $('#attFormId').val('')
                $('#attFormName').val('')
                $('#attFormAge').val('0')
            }

            $(document).on('click', '#btnAttAdd', function () {
                $('#attFormTitle').html('<i class="fas fa-user-plus mr-1"></i> Add Attendee')
                $('#attFormId').val('')
                $('#attFormName').val('')
                $('#attFormAge').val('0')
                $('#attFormHint').text('New attendee starts as Pending. Seat quota for this floor is checked on save.')
                $('#attFormCard').removeClass('d-none')
                $('#attFormName').trigger('focus')
            })

            $(document).on('click', '.btn-att-edit', function () {
                $('#attFormTitle').html('<i class="fas fa-user-edit mr-1"></i> Edit Attendee')
                $('#attFormId').val(String($(this).data('att')))
                $('#attFormName').val(String($(this).data('name') || ''))
                $('#attFormAge').val(String($(this).data('age') || '0'))
                $('#attFormHint').text('Editing name/age does not change seat usage.')
                $('#attFormCard').removeClass('d-none')
                $('#attFormName').trigger('focus')
            })

            $(document).on('click', '#btnAttCancel', function () {
                hideAttForm()
            })

            $(document).on('click', '#btnAttSave', function () {
                const id = String($('#attFormId').val() || '')
                const name = String($('#attFormName').val() || '').trim()
                const age = $('#attFormAge').val()

                if (!name) {
                    Swal.fire('Warning', 'Name is required.', 'warning')
                    return
                }
                if (age === '' || Number(age) < 0 || Number(age) > 120) {
                    Swal.fire('Warning', 'Age must be between 0 and 120.', 'warning')
                    return
                }

                const isEdit = !!id
                const url = isEdit ? endpoints.updateAttendee : endpoints.addAttendee
                const data = isEdit
                    ? { attendeeid: id, name: name, age: age }
                    : { registrationid: detailRegId, name: name, age: age }

                $.ajax({
                    url: url,
                    type: 'POST',
                    dataType: 'json',
                    data: data,
                    beforeSend: function () {
                        $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                    },
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire('Error', response.message || 'Failed to save attendee', 'error')
                            return
                        }
                        hideAttForm()
                        Swal.fire('Success', response.message || 'Saved', 'success')
                        openDetail(detailRegId)
                        refresh()
                    },
                    complete: function () {
                        $.LoadingOverlay('hide');
                    },
                    error: function (xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    }
                })
            })

            $(document).on('click', '.btn-att-delete', function () {
                const attendeeid = $(this).data('att')
                const name = $(this).data('name')

                Swal.fire({
                    title: 'Delete this attendee?',
                    text: (name ? upperName(name) + ' will be removed from the registration.' : 'This person will be removed.'),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.deleteAttendee,
                        type: 'POST',
                        dataType: 'json',
                        data: { id: attendeeid },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to delete', 'error')
                                return
                            }
                            hideAttForm()
                            Swal.fire('Success', response.message || 'Deleted', 'success')
                            openDetail(detailRegId)
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* Ubah nomor HP (modal Detail) */
            $(document).on('click', '#btnEditPhone', function () {
                $('#phoneView').addClass('d-none')
                $('#phoneEditWrap').removeClass('d-none')
                $('#phoneInput').trigger('focus').select()
            })

            $(document).on('click', '#btnPhoneCancel', function () {
                $('#phoneEditWrap').addClass('d-none')
                $('#phoneView').removeClass('d-none')
            })

            $(document).on('click', '#btnPhoneSave', function () {
                const phone = String($('#phoneInput').val() || '').replace(/\D/g, '')
                if (phone.length < 8 || phone.length > 16) {
                    Swal.fire('Validasi', 'Nomor tidak valid (8-16 digit)', 'warning')
                    return
                }
                $.ajax({
                    url: endpoints.updatePhone,
                    type: 'POST',
                    dataType: 'json',
                    data: { registrationid: detailRegId, phone: phone },
                    beforeSend: function () {
                        $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' })
                    },
                    success: function (res) {
                        if (!res.success) {
                            Swal.fire('Error', res.message || 'Failed to update', 'error')
                            return
                        }
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message || 'Nomor diubah', showConfirmButton: false, timer: 1500 })
                        openDetail(detailRegId)
                        refresh()
                    },
                    complete: function () {
                        $.LoadingOverlay('hide')
                    },
                    error: function (xhr) {
                        console.error(xhr.responseText)
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    }
                })
            })

            /* Copy phone (delegated — detail body re-rendered per open) */
            const fallbackCopy = (text, done) => {
                const $t = $('<textarea>').val(text).css({ position: 'fixed', top: 0, opacity: 0 }).appendTo('body')
                $t[0].select()
                try { document.execCommand('copy') } catch (e) { /* noop */ }
                $t.remove()
                done()
            }

            $(document).on('click', '#btnCopyPhone', function () {
                const num = String($(this).data('phone') || '').trim()
                if (!num) return
                const done = () => {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Number copied', showConfirmButton: false, timer: 1200 })
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(num).then(done).catch(() => fallbackCopy(num, done))
                } else {
                    fallbackCopy(num, done)
                }
            })

            /* Dupes: confirm to WhatsApp — preview modal with editable message */
            let dupeWaKey = ''

            const buildDupeMessage = (g) => {
                const regs = g.regs || []
                const lines = regs.map((r, i) => {
                    const att = (r.attendees || []).map(upperName)
                    const who = att.length ? att.join(', ') : upperName(g.name)
                    return `${i + 1}. ${r.ref_code} (Lantai ${r.floor}) — ${who}`
                }).join('\n')
                return `Halo Bpk/Ibu,\n\n` +
                    `Kami dari Humas Panitia Natal GPdI Kopo Permai. Mohon maaf menghubungi Bpk/Ibu, ` +
                    `kami menemukan beberapa data pendaftaran dengan nomor Bpk/Ibu:\n` +
                    `${lines}\n\n` +
                    `Sehubungan dengan hal tersebut, mohon kiranya Bpk/Ibu berkenan mengonfirmasi ` +
                    `pendaftaran mana yang benar. (Konfirmasi ini hanya menyangkut data pendaftaran, ` +
                    `bukan konfirmasi kehadiran.)\n\n` +
                    `Terima kasih atas perhatian dan kerjasama Bpk/Ibu. 🙏`
            }

            $(document).on('click', '.btn-dupe-wa', function () {
                dupeWaKey = String($(this).data('key') || '')
                const g = dupeGroups[dupeWaKey]
                if (!g) return

                $('#dupeWaPhone').text(g.phone || '-')
                $('#dupeWaName').text(upperName(g.name))
                $('#dupeWaMessage').val(buildDupeMessage(g))
                $('#modalDupeWa').modal('show')
            })

            $('#btnDupeWaSend').on('click', function () {
                const g = dupeGroups[dupeWaKey]
                const url = g ? waLink(g.phone) : ''
                const text = String($('#dupeWaMessage').val() || '').trim()

                if (!url) {
                    Swal.fire('Warning', 'Invalid phone number.', 'warning')
                    return
                }
                if (!text) {
                    Swal.fire('Warning', 'Message cannot be empty.', 'warning')
                    return
                }

                window.open(url + '?text=' + encodeURIComponent(text), '_blank', 'noopener')
                $('#modalDupeWa').modal('hide')
            })

            /* Confirm/Cancel via modal: default hanya centang yang sudah berstatus sama */
            const statusAction = { id: null, status: null }

            const renderStatusAttendees = (attendees, status) => {
                const target = Number(status)

                if (!attendees.length) {
                    $('#statusAttendeeList').html('<div class="text-center text-muted py-3">No attendees yet</div>')
                    $('#statusCheckAll').prop('checked', false).prop('disabled', true)
                    return
                }

                let allChecked = true
                const html = attendees.map((a) => {
                    const same = Number(a.status) === target
                    if (!same) allChecked = false
                    const doneLabel = target === 1 ? 'already confirmed' : 'already cancelled'
                    return `
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input status-att" id="stat-att-${escapeHtml(a.attendeeid)}" value="${escapeHtml(a.attendeeid)}"${same ? ' checked disabled' : ''}>
                        <label class="custom-control-label${same ? ' text-muted' : ''}" for="stat-att-${escapeHtml(a.attendeeid)}">
                            ${escapeHtml(upperName(a.name))} <span class="text-muted">(${escapeHtml(a.age)} yrs)</span>${same ? ` <span class="text-xs">(${doneLabel})</span>` : ''}
                        </label>
                    </div>`
                }).join('')
                $('#statusAttendeeList').html(html)
                $('#statusCheckAll').prop('disabled', false).prop('checked', allChecked)
            }

            const openStatusModal = (id, status) => {
                statusAction.id = id
                statusAction.status = Number(status)
                const isConfirm = statusAction.status === 1

                $('#modalStatusTitle').html(isConfirm
                    ? '<i class="fas fa-check-circle mr-1"></i> Confirm Registration'
                    : '<i class="fas fa-ban mr-1"></i> Cancel Registration')
                $('#btnStatusSubmit')
                    .removeClass('btn-success btn-danger')
                    .addClass(isConfirm ? 'btn-success' : 'btn-danger')
                    .html(isConfirm
                        ? '<i class="fas fa-check mr-1"></i> Confirm'
                        : '<i class="fas fa-ban mr-1"></i> Cancel')
                $('#statusAttendeeList').html('<div class="text-center text-muted py-3">Loading...</div>')
                $('#statusCheckAll').prop('checked', false).prop('disabled', true)
                $('#modalStatus').modal('show')

                $.ajax({
                    url: endpoints.detail,
                    type: 'GET',
                    dataType: 'json',
                    data: { id: id },
                    success: function (res) {
                        if (!res.success) {
                            $('#statusAttendeeList').html('<div class="alert alert-warning mb-0 py-2 text-sm"><i class="fas fa-exclamation-triangle mr-1"></i> Data not found.</div>')
                            return
                        }
                        renderStatusAttendees(res.data.attendees || [], statusAction.status)
                    },
                    error: function () {
                        $('#statusAttendeeList').html('<div class="alert alert-danger mb-0 py-2 text-sm">Failed to load attendees.</div>')
                    }
                })
            }

            $('#statusCheckAll').on('change', function () {
                const checked = $(this).is(':checked')
                $('.status-att:not(:disabled)').prop('checked', checked)
            })

            $('#btnStatusSubmit').on('click', function () {
                const selected = $('.status-att:checked').map(function () { return $(this).val() }).get()

                if (!selected.length) {
                    Swal.fire('Warning', 'Select at least one attendee.', 'warning')
                    return
                }

                $.ajax({
                    url: endpoints.status,
                    type: 'POST',
                    dataType: 'json',
                    data: { id: statusAction.id, status: statusAction.status, attendees: selected },
                    beforeSend: function () {
                        $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                    },
                    success: function (response) {
                        if (!response.success) {
                            Swal.fire('Error', response.message || 'Failed to update status', 'error')
                            return
                        }
                        $('#modalStatus').modal('hide')
                        Swal.fire('Success', response.message || 'Status updated', 'success')
                        refresh()
                    },
                    complete: function () {
                        $.LoadingOverlay('hide');
                    },
                    error: function (xhr) {
                        console.error(xhr.responseText);
                        Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                    }
                })
            })

            $(document).on('click', '.btn-confirm', function () {
                openStatusModal($(this).data('id'), 1)
            })

            $(document).on('click', '.btn-cancel', function () {
                openStatusModal($(this).data('id'), 2)
            })

            /* Individual: confirm/cancel/delete hanya untuk 1 orang */
            const personStatus = (attendeeid, registrationid, status) => {
                const isConfirm = Number(status) === 1
                Swal.fire({
                    title: isConfirm ? 'Confirm this attendee?' : 'Cancel this attendee?',
                    text: isConfirm
                        ? 'Only this person will be marked as confirmed.'
                        : 'Only this person will be marked as cancelled.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.status,
                        type: 'POST',
                        dataType: 'json',
                        data: { id: registrationid, status: status, attendees: [attendeeid] },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to update status', 'error')
                                return
                            }
                            Swal.fire('Success', response.message || 'Status updated', 'success')
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            }

            $(document).on('click', '.btn-person-confirm', function () {
                if (Number($(this).data('status')) === 1) {
                    Swal.fire('Already confirmed', 'This attendee is already confirmed.', 'info')
                    return
                }
                personStatus($(this).data('att'), $(this).data('reg'), 1)
            })

            $(document).on('click', '.btn-person-cancel', function () {
                if (Number($(this).data('status')) === 2) {
                    Swal.fire('Already cancelled', 'This attendee is already cancelled.', 'info')
                    return
                }
                personStatus($(this).data('att'), $(this).data('reg'), 2)
            })

            $(document).on('click', '.btn-person-delete', function () {
                const attendeeid = $(this).data('att')
                const name = $(this).data('name')

                Swal.fire({
                    title: 'Delete this attendee?',
                    text: (name ? upperName(name) + ' will be removed from the registration.' : 'Only this person will be removed from the registration.'),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.deleteAttendee,
                        type: 'POST',
                        dataType: 'json',
                        data: { id: attendeeid },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to delete', 'error')
                                return
                            }
                            Swal.fire('Success', response.message || 'Deleted', 'success')
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* Delete */
            $(document).on('click', '.btn-delete', function () {
                const id = $(this).data('id')

                Swal.fire({
                    title: 'Delete this registration?',
                    text: 'All attendees in this registration will also be deleted.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.delete,
                        type: 'POST',
                        dataType: 'json',
                        data: { id: id },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to delete', 'error')
                                return
                            }
                            Swal.fire('Success', response.message || 'Deleted', 'success')
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* Save quota */
            $('#btnSaveCap').on('click', function () {
                const cap1 = $('#capFloor1').val()
                const cap2 = $('#capFloor2').val()

                if (cap1 === '' || cap2 === '' || Number(cap1) < 0 || Number(cap2) < 0) {
                    Swal.fire('Warning', 'Fill both floor quotas with a number >= 0.', 'warning')
                    return
                }

                Swal.fire({
                    title: 'Save floor quota?',
                    text: `Floor 1 = ${Number(cap1)}, Floor 2 = ${Number(cap2)}`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.capacity,
                        type: 'POST',
                        dataType: 'json',
                        data: { capacity1: cap1, capacity2: cap2 },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to save quota', 'error')
                                loadStats()
                                return
                            }
                            Swal.fire('Success', response.message || 'Quota saved', 'success')
                            $('#modalKuota').modal('hide')
                            loadStats()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* ── Registration Deadline (tanggal + jam + hari) ── */
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
            const updateDlDayName = () => {
                const v = $('#dlDate').val()
                if (!v) {
                    $('#dlDayName').text('Day name will appear here')
                    return
                }
                const d = new Date(v + 'T00:00:00')
                if (isNaN(d)) {
                    $('#dlDayName').text('Invalid date')
                    return
                }
                $('#dlDayName').text('Day: ' + dayNames[d.getDay()])
            }
            const toggleDlFields = () => {
                $('#dlFields').toggleClass('d-none', !$('#dlEnabled').is(':checked'))
            }
            const fillDeadlineForm = (data) => {
                data = data || {}
                $('#dlEnabled').prop('checked', !!data.enabled)
                $('#dlDate').val(data.date || '')
                $('#dlTime').val(data.time || '23:59')
                updateDlDayName()
                toggleDlFields()
                if (data.enabled && data.label) {
                    $('#dlStatusInfo').removeClass('d-none').text(data.label + (data.closed ? ' — CLOSED' : ''))
                } else {
                    $('#dlStatusInfo').addClass('d-none').text('')
                }
            }
            const loadDeadline = () => {
                $.ajax({
                    url: endpoints.deadline,
                    type: 'GET',
                    dataType: 'json',
                    success: function (res) {
                        if (res && res.success) fillDeadlineForm(res.data)
                    }
                })
            }
            $('#btnOpenDeadline').on('click', loadDeadline)
            $('#dlEnabled').on('change', toggleDlFields)
            $('#dlDate').on('change', updateDlDayName)
            $('#btnSaveDeadline').on('click', function () {
                const enabled = $('#dlEnabled').is(':checked') ? '1' : '0'
                const date = $('#dlDate').val()
                const time = $('#dlTime').val()
                if (enabled === '1') {
                    if (!date) {
                        Swal.fire('Warning', 'Select the registration deadline date.', 'warning')
                        return
                    }
                    if (!time) {
                        Swal.fire('Warning', 'Select the registration deadline time.', 'warning')
                        return
                    }
                }
                const day = date ? dayNames[new Date(date + 'T00:00:00').getDay()] : ''
                Swal.fire({
                    title: 'Save registration deadline?',
                    text: enabled === '1'
                        ? `${day}, ${date} ${time}`
                        : 'Deadline will be disabled (no time limit).',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, save'
                }).then(function (res) {
                    if (!res.isConfirmed) return
                    $.ajax({
                        url: endpoints.deadline,
                        type: 'POST',
                        dataType: 'json',
                        data: { enabled: enabled, date: date, time: time },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Failed to save deadline', 'error')
                                return
                            }
                            Swal.fire('Success', response.message || 'Deadline saved', 'success')
                            $('#modalDeadline').modal('hide')
                            fillDeadlineForm(response.data)
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* Merge (Group view): multi-select → pilih target → pindahkan attendee */
            $(document).on('change', '#checkAllMerge', function () {
                const checked = $(this).is(':checked')
                $('#tableBody').find('.row-check').each(function () {
                    $(this).prop('checked', checked)
                    const id = String($(this).data('id'))
                    if (checked) {
                        selectedRegs.set(id, {
                            code: String($(this).data('code') || ''),
                            floor: String($(this).data('floor') || ''),
                            status: String($(this).data('status') || ''),
                            people: String($(this).data('people') || '0'),
                            names: String($(this).data('names') || '')
                        })
                    } else {
                        selectedRegs.delete(id)
                    }
                })
                updateMergeBar()
            })

            $(document).on('change', '.row-check', function () {
                const id = String($(this).data('id'))
                if ($(this).is(':checked')) {
                    selectedRegs.set(id, {
                        code: String($(this).data('code') || ''),
                        floor: String($(this).data('floor') || ''),
                        status: String($(this).data('status') || ''),
                        people: String($(this).data('people') || '0'),
                        names: String($(this).data('names') || '')
                    })
                } else {
                    selectedRegs.delete(id)
                }
                syncMergeCheckAll()
                updateMergeBar()
            })

            $('#btnMergeClear').on('click', clearMergeSelection)

            $('#btnMerge').on('click', function () {
                if (selectedRegs.size < 2) {
                    Swal.fire('Warning', 'Select at least 2 registrations to merge.', 'warning')
                    return
                }

                const floors = new Set(Array.from(selectedRegs.values()).map((r) => r.floor))
                $('#mergeFloorWarn').toggleClass('d-none', floors.size === 1)

                /* Default target: registrasi dengan jumlah orang terbanyak, fallback pertama */
                let bestId = ''
                let bestPeople = -1
                selectedRegs.forEach((meta, id) => {
                    const p = parseInt(meta.people, 10) || 0
                    if (p > bestPeople) {
                        bestPeople = p
                        bestId = id
                    }
                })

                const items = Array.from(selectedRegs.entries()).map(([id, m]) => `
                    <div class="custom-control custom-radio mb-2 pb-2 border-bottom">
                        <input type="radio" class="custom-control-input merge-target" name="mergeTarget"
                            id="mt-${escapeHtml(id)}" value="${escapeHtml(id)}"${id === bestId ? ' checked' : ''}>
                        <label class="custom-control-label w-100" for="mt-${escapeHtml(id)}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <code>${escapeHtml(m.code || '#' + id)}</code>
                                <span>
                                    ${statusBadge(m.status)}
                                    <span class="badge badge-secondary">Floor ${escapeHtml(m.floor)}</span>
                                    <span class="badge badge-info">${escapeHtml(m.people)} people</span>
                                </span>
                            </div>
                            <div class="text-muted text-sm" style="word-break:break-word">${escapeHtml(truncateNames(m.names))}</div>
                        </label>
                    </div>`).join('')

                $('#mergeTargetList').html(items)
                $('#btnMergeSubmit').prop('disabled', floors.size !== 1)
                $('#modalMerge').modal('show')
            })

            $(document).on('change', '.merge-target', function () {
                $('#btnMergeSubmit').prop('disabled', false)
            })

            $('#btnMergeSubmit').on('click', function () {
                const target = String($('input[name="mergeTarget"]:checked').val() || '')
                if (!target) {
                    Swal.fire('Warning', 'Pick the target registration.', 'warning')
                    return
                }

                const sources = Array.from(selectedRegs.keys()).filter((id) => id !== target)
                if (!sources.length) {
                    Swal.fire('Warning', 'Need at least 1 source besides the target.', 'warning')
                    return
                }

                const targetMeta = selectedRegs.get(target)
                const totalPeople = Array.from(selectedRegs.values()).reduce((sum, m) => sum + (parseInt(m.people, 10) || 0), 0)

                Swal.fire({
                    title: 'Merge ' + sources.length + ' registration(s) into ' + (targetMeta.code || '#' + target) + '?',
                    html: 'Attendees &amp; seats move to the target. Source rows (codes: ' +
                        sources.map((id) => escapeHtml(selectedRegs.get(id).code || id)).join(', ') +
                        ') will be <strong>deleted</strong>.<br>Target ends with ~' + totalPeople + ' people.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, merge'
                }).then(function (res) {
                    if (!res.isConfirmed) return

                    $.ajax({
                        url: endpoints.merge,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            target_id: target,
                            source_ids: sources
                        },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Merge failed', 'error')
                                return
                            }
                            $('#modalMerge').modal('hide')
                            clearMergeSelection()
                            Swal.fire('Success', response.message || 'Merged', 'success')
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            /* ===== Change Floor (Group view) ===== */
            let cfRegId = null
            let cfCurrentFloor = null
            let cfPeople = 0

            const refreshCfQuota = () => {
                const target = parseInt($('#cfTargetFloor').val(), 10)
                const $btn = $('#btnChangeFloorSubmit')
                $btn.prop('disabled', true)
                if (target === cfCurrentFloor) {
                    $('#cfQuotaInfo').html('<i class="fas fa-info-circle mr-1"></i> Target is the same as current floor.')
                    return
                }
                $.getJSON(endpoints.stats, {}, function (res) {
                    if (!res.success || !res.data) return
                    const f = (res.data.floors || []).find((x) => Number(x.floor) === target)
                    if (!f) return
                    const rem = Number(f.remaining || 0)
                    const ok = rem >= cfPeople
                    $('#cfQuotaInfo').html(
                        '<b>Floor ' + target + ':</b> ' + rem + ' seat(s) remaining &mdash; need ' + cfPeople +
                        (ok ? ' <span class="text-success font-weight-bold">(OK)</span>'
                            : ' <span class="text-danger font-weight-bold">(not enough)</span>')
                    )
                    $btn.prop('disabled', !ok)
                })
            }

            $(document).on('click', '.btn-change-floor', function () {
                cfRegId = String($(this).data('id'))
                cfCurrentFloor = parseInt($(this).data('floor'), 10)
                cfPeople = parseInt($(this).data('people'), 10) || 0
                $('#cfCode').text($(this).data('code') || ('#' + cfRegId))
                $('#cfCurrentFloor').text('Floor ' + cfCurrentFloor)
                $('#cfPeople').text(cfPeople)
                $('#cfTargetFloor').val(cfCurrentFloor === 1 ? '2' : '1')
                refreshCfQuota()
                $('#modalChangeFloor').modal('show')
            })

            $('#cfTargetFloor').on('change', refreshCfQuota)

            $('#btnChangeFloorSubmit').on('click', function () {
                const target = parseInt($('#cfTargetFloor').val(), 10)
                if (!cfRegId || !target || target === cfCurrentFloor) return

                Swal.fire({
                    title: 'Move ' + ($('#cfCode').text() || '') + ' to Floor ' + target + '?',
                    html: cfPeople + ' attendee(s) will count toward Floor ' + target + ' quota.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, change floor'
                }).then(function (res) {
                    if (!res.isConfirmed) return
                    $.ajax({
                        url: endpoints.changeFloor,
                        type: 'POST',
                        dataType: 'json',
                        data: { registrationid: cfRegId, floor: target },
                        beforeSend: function () {
                            $.LoadingOverlay('show', { background: 'rgba(0, 0, 0, 0.25)' });
                        },
                        success: function (response) {
                            if (!response.success) {
                                Swal.fire('Error', response.message || 'Change floor failed', 'error')
                                return
                            }
                            $('#modalChangeFloor').modal('hide')
                            Swal.fire('Success', response.message || 'Floor changed', 'success')
                            refresh()
                        },
                        complete: function () {
                            $.LoadingOverlay('hide');
                        },
                        error: function (xhr) {
                            console.error(xhr.responseText);
                            Swal.fire('Error', 'Server error (' + xhr.status + ')', 'error')
                        }
                    })
                })
            })

            $('#ageMinWrap, #ageMaxWrap').toggle(state.view === 'people')
            renderHead()
            refresh()
        })
    </script>
</body>

</html>