@extends('admin.layouts.main')
@section('title', 'Monthly Trading Profit Income')
@section('content')
    @push('head')
        <link rel="stylesheet" href="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.css') }}">
        <style>
            .roi-action-btn {
                min-width: 108px;
                height: 31px;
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
            .roi-action-btn::before {
                content: '';
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #ffffff;
                opacity: 0.92;
                box-shadow: 0 0 6px rgba(255, 255, 255, 0.55);
                flex-shrink: 0;
            }
            .roi-action-btn.btn-roi-submitted {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                border-color: #047857;
                box-shadow: 0 2px 6px rgba(16, 185, 129, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
            }
            .roi-action-btn.btn-roi-submitted:hover:not(:disabled) {
                background: linear-gradient(135deg, #059669 0%, #047857 100%);
                box-shadow: 0 4px 12px rgba(16, 185, 129, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.22);
                transform: translateY(-1px);
            }
            .roi-action-btn.btn-roi-pending {
                background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                border-color: #b45309;
                box-shadow: 0 2px 6px rgba(245, 158, 11, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
            }
            .roi-action-btn.btn-roi-pending:hover:not(:disabled) {
                background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
                box-shadow: 0 4px 12px rgba(245, 158, 11, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.22);
                transform: translateY(-1px);
            }
            .roi-action-btn:disabled {
                opacity: 0.65;
                cursor: wait;
                transform: none;
            }
        </style>
    @endpush
    <div class="container-fluid">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-trending-up bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('Monthly Trading Profit') }}</h5>
                            <span>{{ __('Monthly Trading Profit records and daily ROI installments') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <nav class="breadcrumb-container" aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="#"><i class="ik ik-home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="#">{{ __('Admin') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Monthly Trading Profit') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>


        <div class="row">
            <div class="col-md-12">
                @include('admin.partials.history-date-filter', ['showMemberIdFilter' => true])

                <div id="roiActionFeedback" class="alert d-none" role="alert"></div>

                @if (session()->has('wMessage'))
                    <div class="alert alert-primary">{{ session('wMessage') }}</div>
                @endif
                <div class="card">
                    <div class="card-header">
                        <h3>{{ __('Monthly Trading Profit') }}</h3>
                    </div>
                    <div class="card-body px-5 " style="overflow: auto">
                        <div class="responsive">
                            <table id="data_table" class="table">
                                <thead>
                                    <tr>
                                        <th>{{ __('S.No') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Member ID') }}</th>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Total Investment') }}</th>
                                        <th>{{ __('Rate') }}</th>
                                        <th>{{ __('Installment') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Broker Investment Status') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $i = 1;  @endphp
                                    @foreach ($data as $list)
                                        @php
                                            $currentAction = ($list['action_status'] ?? 'Pending') === 'Submitted' ? 'Submitted' : 'Pending';
                                        @endphp
                                        <tr>
                                            <td>{{ $i }}</td>
                                            <td>{{ date('d-m-Y', strtotime($list['date'] ?? $list['created_at'])) }}</td>
                                            <td>{{ $list['memberid'] }}</td>
                                            <td>{{ getName($list['memberid']) }}</td>
                                            <td>$ {{ number_format($list['total_investment'], 2) }}</td>
                                            <td>{{ $list['rate'] }}%</td>
                                            <td>{{ $list['installment'] }}</td>
                                            <td>$ {{ number_format($list['amount'], 4) }}</td>
                                            <td>
                                                <form method="POST" action="{{ route('admin.income.monthlyTradingProfit.toggleAction') }}" class="d-inline roi-action-toggle-form">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $list['id'] }}">
                                                    <button type="submit"
                                                        class="btn btn-sm roi-action-btn {{ $currentAction === 'Submitted' ? 'btn-roi-submitted' : 'btn-roi-pending' }}"
                                                        data-action-status="{{ $currentAction }}">
                                                        {{ $currentAction }}
                                                    </button>
                                                </form>
                                            </td>
                                            <td>
                                                @if ($list['status'] == 'Paid')
                                                    <label class="badge badge-success">{{ $list['status'] }}</label>
                                                @else
                                                    <label class="badge badge-danger">{{ $list['status'] }}</label>
                                                @endif
                                            </td>
                                        </tr>
                                        @php $i++;  @endphp
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script src="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.js') }}"></script>
        <script src="{{ asset('adm_assets/assets/js/datatables.js') }}"></script>
        <script>
            (function () {
                const feedbackEl = document.getElementById('roiActionFeedback');

                function showFeedback(message, isSuccess) {
                    if (!feedbackEl) return;
                    feedbackEl.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-warning');
                    feedbackEl.textContent = message;
                    feedbackEl.classList.remove('d-none');
                }

                document.addEventListener('submit', function (event) {
                    const form = event.target.closest('.roi-action-toggle-form');
                    if (!form) return;

                    event.preventDefault();

                    const button = form.querySelector('.roi-action-btn');
                    if (!button || button.disabled) return;

                    const formData = new FormData(form);
                    button.disabled = true;

                    fetch(form.getAttribute('action'), {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok || !payload.status) {
                                throw new Error(payload.message || 'Unable to update action status.');
                            }
                            return payload;
                        });
                    })
                    .then(function (payload) {
                        const nextAction = payload.new_action;
                        button.dataset.actionStatus = nextAction;
                        button.textContent = nextAction;
                        button.classList.remove('btn-roi-submitted', 'btn-roi-pending');
                        button.classList.add(nextAction === 'Submitted' ? 'btn-roi-submitted' : 'btn-roi-pending');
                        showFeedback(payload.message, nextAction === 'Submitted');
                    })
                    .catch(function (error) {
                        if (feedbackEl) {
                            feedbackEl.className = 'alert alert-danger';
                            feedbackEl.textContent = error.message || 'Error updating action status.';
                            feedbackEl.classList.remove('d-none');
                        }
                    })
                    .finally(function () {
                        button.disabled = false;
                    });
                });
            })();
        </script>
    @endpush
@endsection
