@extends('admin.layouts.main')
@section('title', 'Member Settings')
@section('content')
    @push('head')
        <link rel="stylesheet" href="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.css') }}">
        <style>
            .ib-status-btn {
                min-width: 100px;
                height: 32px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                font-weight: 600;
                border-radius: 6px;
                padding: 5px 13px;
                font-size: 12px;
                letter-spacing: 0.25px;
                border: 1px solid transparent;
                color: #ffffff !important;
                cursor: pointer;
                transition: all 0.18s ease;
            }

            .ib-status-btn::before {
                content: '';
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #ffffff;
                opacity: 0.92;
                box-shadow: 0 0 6px rgba(255, 255, 255, 0.55);
                flex-shrink: 0;
            }

            .ib-status-btn.btn-ib-active {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                border-color: #047857;
                box-shadow: 0 2px 6px rgba(16, 185, 129, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
            }

            .ib-status-btn.btn-ib-active:hover:not(:disabled) {
                background: linear-gradient(135deg, #059669 0%, #047857 100%);
                box-shadow: 0 4px 12px rgba(16, 185, 129, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.22);
                transform: translateY(-1px);
            }

            .ib-status-btn.btn-ib-deactive {
                background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
                border-color: #b91c1c;
                box-shadow: 0 2px 6px rgba(239, 68, 68, 0.26), inset 0 1px 0 rgba(255, 255, 255, 0.2);
            }

            .ib-status-btn.btn-ib-deactive:hover:not(:disabled) {
                background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
                box-shadow: 0 4px 12px rgba(239, 68, 68, 0.36), inset 0 1px 0 rgba(255, 255, 255, 0.2);
                transform: translateY(-1px);
            }

            .ib-status-btn:focus {
                outline: none;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
            }

            .ib-status-btn:disabled,
            .ib-bulk-btn:disabled {
                opacity: 0.65;
                cursor: wait;
                transform: none;
            }

            .ib-settings-table thead th {
                vertical-align: top !important;
                padding: 13px 10px !important;
                background: #f8fafc;
                border-bottom: 2px solid #e2e8f0 !important;
            }

            .ib-settings-table tbody td {
                vertical-align: middle !important;
            }

            .ib-col-nowrap {
                white-space: nowrap;
            }

            .ib-th-wrap {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 7px;
            }

            .ib-th-title {
                font-size: 12.5px;
                font-weight: 700;
                color: #334155;
                white-space: nowrap;
                line-height: 1.3;
            }

            .ib-th-tag {
                display: inline-flex;
                align-items: center;
                height: 28px;
                padding: 0 11px;
                font-size: 11px;
                font-weight: 600;
                color: #64748b;
                background: #f1f5f9;
                border: 1px solid #e2e8f0;
                border-radius: 7px;
                white-space: nowrap;
            }

            .ib-bulk-actions {
                display: inline-flex;
                align-items: center;
                gap: 3px;
                background: #f1f5f9;
                border: 1px solid #cbd5e1;
                border-radius: 7px;
                padding: 2px;
                flex-wrap: nowrap;
            }

            .ib-bulk-btn {
                height: 23px;
                padding: 0 9px;
                font-size: 11px;
                font-weight: 600;
                line-height: 1;
                border-radius: 5px;
                border: 1px solid transparent;
                background: transparent;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                white-space: nowrap;
                cursor: pointer;
                transition: all 0.16s ease;
            }

            .ib-bulk-btn.ib-bulk-active {
                color: #047857;
            }

            .ib-bulk-btn.ib-bulk-active:hover:not(:disabled) {
                background: #d1fae5;
                color: #065f46;
            }

            .ib-bulk-btn.ib-bulk-active.is-current {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                border-color: #047857;
                color: #ffffff;
                box-shadow: 0 1px 4px rgba(16, 185, 129, 0.28);
            }

            .ib-bulk-btn.ib-bulk-deactive {
                color: #b91c1c;
            }

            .ib-bulk-btn.ib-bulk-deactive:hover:not(:disabled) {
                background: #fee2e2;
                color: #991b1b;
            }

            .ib-bulk-btn.ib-bulk-deactive.is-current {
                background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
                border-color: #b91c1c;
                color: #ffffff;
                box-shadow: 0 1px 4px rgba(239, 68, 68, 0.26);
            }

            .ib-bulk-btn:focus {
                outline: none;
                box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
            }
        </style>
    @endpush

    <div class="container-fluid">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-user-check bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('Member Settings') }}</h5>
                            <span>{{ __('Manage IB, Deposit, Withdrawal and Package status for active members') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <nav class="breadcrumb-container" aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ url('hdgteyusjasget/dashboard') }}"><i class="ik ik-home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="#">{{ __('Plan & Income Configuration') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Member Settings') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @include('admin.partials.history-date-filter', ['showMemberIdFilter' => true])

                <div id="ibStatusFeedback" class="alert d-none" role="alert"></div>

                @if (session()->has('statusDeact'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('statusDeact') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if (session()->has('statusAct'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('statusAct') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header">
                        <h3>{{ __('Member Settings') }}</h3>
                    </div>
                    <div class="card-body px-5" style="overflow: auto">
                        <table id="data_table" class="table ib-settings-table" data-order='[[0, "asc"]]'>
                            @php
                                $bulkColumns = [
                                    'deposit_status' => __('Deposit Status'),
                                    'withdrawal_status' => __('Withdrawal Status'),
                                    'package_status' => __('Package Status'),
                                ];
                                $bulkSummary = [];
                                foreach (array_keys($bulkColumns) as $colKey) {
                                    $hasRows = $data->isNotEmpty();
                                    $allActive =
                                        $hasRows &&
                                        $data->every(fn($row) => ($row->{$colKey} ?? 'Active') !== 'Deactive');
                                    $allDeactive =
                                        $hasRows &&
                                        $data->every(fn($row) => ($row->{$colKey} ?? 'Active') === 'Deactive');
                                    $bulkSummary[$colKey] = [
                                        'all_active' => $allActive,
                                        'all_deactive' => $allDeactive,
                                    ];
                                }
                            @endphp
                            <thead>
                                <tr>
                                    <th class="ib-col-nowrap">{{ __('ID') }}</th>
                                    <th class="ib-col-nowrap">{{ __('Member ID') }}</th>
                                    <th>{{ __('Name') }}</th>
                                    <th class="ib-col-nowrap text-center">{{ __('IB Rate') }}</th>
                                    <th class="nosort text-center">
                                        <div class="ib-th-wrap">
                                            <span class="ib-th-title">{{ __('IB Status') }}</span>
                                            <span class="ib-th-tag">{{ __('Individual') }}</span>
                                        </div>
                                    </th>
                                    @foreach ($bulkColumns as $bulkField => $bulkLabel)
                                        <th class="ib-bulk-th nosort text-center">
                                            <div class="ib-th-wrap">
                                                <span class="ib-th-title">{{ $bulkLabel }}</span>
                                                <div class="ib-bulk-actions" onclick="event.stopPropagation();">
                                                    <form method="POST" action="{{ route('admin.ib.bulkMemberStatus') }}"
                                                        class="d-inline ib-bulk-status-form">
                                                        @csrf
                                                        <input type="hidden" name="field" value="{{ $bulkField }}">
                                                        <input type="hidden" name="status" value="Active">
                                                        <button type="submit"
                                                            class="ib-bulk-btn ib-bulk-active {{ $bulkSummary[$bulkField]['all_active'] ? 'is-current' : '' }}"
                                                            data-field="{{ $bulkField }}" data-target-status="Active"
                                                            title="{{ __('Set :col Active for all members', ['col' => $bulkLabel]) }}">
                                                            {{ __('All Active') }}
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.ib.bulkMemberStatus') }}"
                                                        class="d-inline ib-bulk-status-form">
                                                        @csrf
                                                        <input type="hidden" name="field" value="{{ $bulkField }}">
                                                        <input type="hidden" name="status" value="Deactive">
                                                        <button type="submit"
                                                            class="ib-bulk-btn ib-bulk-deactive {{ $bulkSummary[$bulkField]['all_deactive'] ? 'is-current' : '' }}"
                                                            data-field="{{ $bulkField }}" data-target-status="Deactive"
                                                            title="{{ __('Set :col Deactive for all members', ['col' => $bulkLabel]) }}">
                                                            {{ __('All Deactive') }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $statusFields = [
                                        'ib_status',
                                        'deposit_status',
                                        'withdrawal_status',
                                        'package_status',
                                    ];
                                @endphp
                                @php $i = 1; @endphp
                                @foreach ($data as $list)
                                    <tr>
                                        <td class="ib-col-nowrap">{{ $i }}</td>
                                        <td class="ib-col-nowrap"><strong>{{ $list->memberid }}</strong></td>
                                        <td>{{ $list->name ?: '-' }}</td>
                                        <td class="ib-col-nowrap text-center">
                                            <span class="badge badge-light border ib-rate-cell"
                                                data-member-id="{{ $list->id }}">{{ number_format((float) ($list->ib_rate ?? 0), 2) }}%</span>
                                        </td>
                                        @foreach ($statusFields as $field)
                                            @php
                                                $currentStatus =
                                                    ($list->{$field} ?? 'Active') === 'Deactive'
                                                        ? 'Deactive'
                                                        : 'Active';
                                            @endphp
                                            <td class="text-center">
                                                <form method="POST" action="{{ route('admin.ib.toggleMemberStatus') }}"
                                                    class="d-inline ib-status-toggle-form">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $list->id }}">
                                                    <input type="hidden" name="field" value="{{ $field }}">
                                                    <button type="submit"
                                                        class="btn btn-sm ib-status-btn {{ $currentStatus === 'Active' ? 'btn-ib-active' : 'btn-ib-deactive' }}"
                                                        data-member-id="{{ $list->id }}"
                                                        data-member-code="{{ $list->memberid }}"
                                                        data-member-name="{{ $list->name ?: '-' }}"
                                                        data-ib-rate="{{ number_format((float) ($list->ib_rate ?? 0), 4, '.', '') }}"
                                                        data-field="{{ $field }}"
                                                        data-status="{{ $currentStatus }}">
                                                        {{ $currentStatus }}
                                                    </button>
                                                </form>
                                            </td>
                                        @endforeach
                                    </tr>
                                    @php $i++; @endphp
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- IB Rate & Status Modal -->
    <style>
        #ibRateStatusModal .modal-dialog {
            max-width: 420px;
            width: calc(100% - 24px);
            margin: 1rem auto;
        }

        #ibRateStatusModal .modal-content {
            border-radius: 12px;
            overflow: hidden;
        }

        .ib-modal-status-group {
            display: flex;
            gap: 10px;
        }

        .ib-modal-status-choice {
            flex: 1 1 0;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }

        .ib-modal-status-choice.is-active-selected {
            background: #10b981;
            border-color: #059669;
            color: #ffffff;
        }

        .ib-modal-status-choice.is-deactive-selected {
            background: #ef4444;
            border-color: #dc2626;
            color: #ffffff;
        }
    </style>
    <div class="modal fade" id="ibRateStatusModal" tabindex="-1" role="dialog"
        aria-labelledby="ibRateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="ibRateStatusForm" method="POST" action="{{ route('admin.ib.toggleMemberStatus') }}">
                    @csrf
                    <input type="hidden" name="id" id="ibModalMemberRowId" value="">
                    <input type="hidden" name="field" value="ib_status">
                    <div class="modal-header">
                        <h5 class="modal-title" id="ibRateStatusModalLabel">{{ __('Update IB Status & Rate') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 p-2 rounded bg-light border">
                            <div class="small text-muted">{{ __('Member') }}</div>
                            <strong id="ibModalMemberLabel" class="d-block text-break">-</strong>
                        </div>
                        <div class="form-group">
                            <label for="ibModalRateInput">{{ __('IB Rate (%)') }}</label>
                            <input type="number" step="any" min="0" max="100" class="form-control"
                                id="ibModalRateInput" name="ib_rate" required>
                            <small
                                class="form-text text-muted">{{ __('Default value loaded from member_details.ib_rate') }}</small>
                        </div>
                        <div class="form-group mb-0">
                            <label class="d-block">{{ __('IB Status') }}</label>
                            <input type="hidden" id="ibModalStatusSelect" name="status" value="Deactive">
                            <div class="ib-modal-status-group" role="group" aria-label="{{ __('IB Status') }}">
                                <button type="button" class="ib-modal-status-choice"
                                    data-choice-status="Active">{{ __('Active') }}</button>
                                <button type="button" class="ib-modal-status-choice"
                                    data-choice-status="Deactive">{{ __('Deactive') }}</button>
                            </div>
                        </div>
                        <div id="ibModalError" class="alert alert-danger mt-3 mb-0 d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary"
                            id="ibModalSaveBtn">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('script')
        <script src="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.js') }}"></script>
        <script src="{{ asset('adm_assets/assets/js/datatables.js') }}"></script>
        <script>
            (function() {
                const feedbackEl = document.getElementById('ibStatusFeedback');

                function showFeedback(message, isSuccess) {
                    if (!feedbackEl) return;
                    feedbackEl.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-danger');
                    feedbackEl.textContent = message;
                    feedbackEl.classList.remove('d-none');
                }

                function updateButtonState(button, nextStatus) {
                    button.dataset.status = nextStatus;
                    button.textContent = nextStatus;
                    button.classList.remove('btn-ib-active', 'btn-ib-deactive');
                    button.classList.add(nextStatus === 'Active' ? 'btn-ib-active' : 'btn-ib-deactive');
                }

                function getColumnButtons(field) {
                    const selector = '.ib-status-btn[data-field="' + field + '"]';
                    if (window.jQuery && $.fn.DataTable && $.fn.DataTable.isDataTable('#data_table')) {
                        return $('#data_table').DataTable().rows().nodes().to$().find(selector).get();
                    }
                    return Array.from(document.querySelectorAll(selector));
                }

                function syncHeaderSwitchState(field) {
                    const headerBtns = document.querySelectorAll('.ib-bulk-btn[data-field="' + field + '"]');
                    if (!headerBtns.length) return;

                    const rowBtns = getColumnButtons(field);
                    const allActive = rowBtns.length > 0 && rowBtns.every(function(btn) {
                        return btn.dataset.status === 'Active';
                    });
                    const allDeactive = rowBtns.length > 0 && rowBtns.every(function(btn) {
                        return btn.dataset.status === 'Deactive';
                    });

                    headerBtns.forEach(function(btn) {
                        const target = btn.dataset.targetStatus;
                        btn.classList.toggle('is-current', (target === 'Active' && allActive) || (target ===
                            'Deactive' && allDeactive));
                    });
                }

                function updateAllColumnButtons(field, nextStatus) {
                    getColumnButtons(field).forEach(function(btn) {
                        updateButtonState(btn, nextStatus);
                    });
                    syncHeaderSwitchState(field);
                }

                let activeIbButton = null;
                const ibModalEl = document.getElementById('ibRateStatusModal');
                const ibModalForm = document.getElementById('ibRateStatusForm');
                const ibModalRowId = document.getElementById('ibModalMemberRowId');
                const ibModalMemberLabel = document.getElementById('ibModalMemberLabel');
                const ibModalRateInput = document.getElementById('ibModalRateInput');
                const ibModalStatusSelect = document.getElementById('ibModalStatusSelect');
                const ibModalError = document.getElementById('ibModalError');
                const ibModalSaveBtn = document.getElementById('ibModalSaveBtn');

                function setModalStatusChoice(statusVal) {
                    const normalized = statusVal === 'Active' ? 'Active' : 'Deactive';
                    if (ibModalStatusSelect) {
                        ibModalStatusSelect.value = normalized;
                    }
                    document.querySelectorAll('.ib-modal-status-choice').forEach(function(choiceBtn) {
                        const isActiveChoice = choiceBtn.dataset.choiceStatus === 'Active';
                        choiceBtn.classList.toggle('is-active-selected', normalized === 'Active' && isActiveChoice);
                        choiceBtn.classList.toggle('is-deactive-selected', normalized === 'Deactive' && !
                            isActiveChoice);
                    });
                }

                document.querySelectorAll('.ib-modal-status-choice').forEach(function(choiceBtn) {
                    choiceBtn.addEventListener('click', function() {
                        setModalStatusChoice(choiceBtn.dataset.choiceStatus);
                    });
                });

                function openIbModalForButton(button) {
                    activeIbButton = button;
                    if (ibModalRowId) ibModalRowId.value = button.dataset.memberId || '';
                    if (ibModalMemberLabel) {
                        ibModalMemberLabel.textContent = (button.dataset.memberCode || '') + ' — ' + (button.dataset
                            .memberName || '-');
                    }
                    if (ibModalRateInput) ibModalRateInput.value = button.dataset.ibRate ?? '0.0000';
                    setModalStatusChoice(button.dataset.status === 'Active' ? 'Active' : 'Deactive');
                    if (ibModalError) {
                        ibModalError.classList.add('d-none');
                        ibModalError.textContent = '';
                    }
                    if (window.jQuery && $.fn.modal && ibModalEl) {
                        $(ibModalEl).modal('show');
                    }
                }

                if (ibModalForm) {
                    ibModalForm.addEventListener('submit', function(event) {
                        event.preventDefault();
                        if (!ibModalSaveBtn || ibModalSaveBtn.disabled) return;

                        const enteredRate = parseFloat(ibModalRateInput ? ibModalRateInput.value : '0');
                        const selectedStatus = ibModalStatusSelect ? ibModalStatusSelect.value : 'Deactive';
                        if (selectedStatus === 'Active' && (isNaN(enteredRate) || enteredRate <= 0)) {
                            if (ibModalError) {
                                ibModalError.textContent =
                                'IB Rate must be greater than 0 to set IB Status Active.';
                                ibModalError.classList.remove('d-none');
                            }
                            return;
                        }

                        const formData = new FormData(ibModalForm);
                        ibModalSaveBtn.disabled = true;
                        if (ibModalError) ibModalError.classList.add('d-none');

                        fetch(ibModalForm.getAttribute('action'), {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                },
                                body: formData,
                            })
                            .then(function(response) {
                                return response.json().then(function(payload) {
                                    if (!response.ok || !payload.status) {
                                        throw new Error(payload.message ||
                                            'Unable to update IB settings.');
                                    }
                                    return payload;
                                });
                            })
                            .then(function(payload) {
                                if (activeIbButton) {
                                    updateButtonState(activeIbButton, payload.new_status);
                                    if (payload.ib_rate !== undefined) {
                                        activeIbButton.dataset.ibRate = payload.ib_rate;
                                        const rateCellSelector = '.ib-rate-cell[data-member-id="' +
                                            activeIbButton.dataset.memberId + '"]';
                                        const rateCell = (window.jQuery && $.fn.DataTable && $.fn.DataTable
                                                .isDataTable('#data_table')) ?
                                            $('#data_table').DataTable().rows().nodes().to$().find(
                                                rateCellSelector).get(0) :
                                            document.querySelector(rateCellSelector);
                                        if (rateCell) {
                                            rateCell.textContent = parseFloat(payload.ib_rate).toFixed(2) + '%';
                                        }
                                    }
                                }
                                if (window.jQuery && $.fn.modal && ibModalEl) {
                                    $(ibModalEl).modal('hide');
                                }
                                showFeedback(payload.message, payload.new_status === 'Active');
                            })
                            .catch(function(error) {
                                if (ibModalError) {
                                    ibModalError.textContent = error.message || 'Error updating IB settings.';
                                    ibModalError.classList.remove('d-none');
                                }
                            })
                            .finally(function() {
                                ibModalSaveBtn.disabled = false;
                            });
                    });
                }

                document.addEventListener('submit', function(event) {
                    const singleForm = event.target.closest('.ib-status-toggle-form');
                    if (singleForm) {
                        event.preventDefault();

                        const button = singleForm.querySelector('.ib-status-btn');
                        if (!button || button.disabled) return;

                        if (button.dataset.field === 'ib_status') {
                            openIbModalForButton(button);
                            return;
                        }

                        const formData = new FormData(singleForm);
                        button.disabled = true;

                        fetch(singleForm.getAttribute('action'), {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                },
                                body: formData,
                            })
                            .then(function(response) {
                                return response.json().then(function(payload) {
                                    if (!response.ok || !payload.status) {
                                        throw new Error(payload.message ||
                                            'Unable to update member status.');
                                    }
                                    return payload;
                                });
                            })
                            .then(function(payload) {
                                updateButtonState(button, payload.new_status);
                                syncHeaderSwitchState(payload.field);
                                showFeedback(payload.message, payload.new_status === 'Active');
                            })
                            .catch(function(error) {
                                showFeedback(error.message || 'Error updating status.', false);
                            })
                            .finally(function() {
                                button.disabled = false;
                            });

                        return;
                    }

                    const bulkForm = event.target.closest('.ib-bulk-status-form');
                    if (!bulkForm) return;

                    event.preventDefault();

                    const bulkWrapper = bulkForm.closest('.ib-bulk-actions');
                    const bulkButtons = bulkWrapper ? bulkWrapper.querySelectorAll('.ib-bulk-btn') : bulkForm
                        .querySelectorAll('.ib-bulk-btn');
                    const clickedButton = bulkForm.querySelector('.ib-bulk-btn');
                    if (!clickedButton || clickedButton.disabled) return;

                    const formData = new FormData(bulkForm);
                    bulkButtons.forEach(function(btn) {
                        btn.disabled = true;
                    });

                    fetch(bulkForm.getAttribute('action'), {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        })
                        .then(function(response) {
                            return response.json().then(function(payload) {
                                if (!response.ok || !payload.status) {
                                    throw new Error(payload.message ||
                                        'Unable to update all member statuses.');
                                }
                                return payload;
                            });
                        })
                        .then(function(payload) {
                            updateAllColumnButtons(payload.field, payload.new_status);
                            showFeedback(payload.message, payload.new_status === 'Active');
                        })
                        .catch(function(error) {
                            showFeedback(error.message || 'Error updating all statuses.', false);
                        })
                        .finally(function() {
                            bulkButtons.forEach(function(btn) {
                                btn.disabled = false;
                            });
                        });
                });
            })();
        </script>
    @endpush
@endsection
