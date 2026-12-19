@extends('admin.layouts.main')
@section('title', 'Withdrawal Setting')
@section('content')
    @push('head')
        <style>
            .ws-save-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                height: auto !important;
                min-height: 40px;
                line-height: 1.25;
                border-radius: 6px;
                padding: 10px 22px;
                font-weight: 600;
                font-size: 13.5px;
                letter-spacing: 0.2px;
                background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
                border: 1px solid #1e40af;
                color: #ffffff !important;
                box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.18);
                transition: all 0.18s ease;
            }
            .ws-save-btn i {
                line-height: 1;
                font-size: 14px;
            }
            .ws-save-btn:hover {
                background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
                box-shadow: 0 5px 14px rgba(37, 99, 235, 0.35);
                transform: translateY(-1px);
            }
            .ws-preview-box {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 14px 16px;
            }
            .ws-preview-title {
                font-size: 12px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                color: #475569;
                margin-bottom: 8px;
            }
            .ws-preview-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 6px 0;
                border-bottom: 1px dashed #cbd5e1;
                font-size: 13px;
            }
            .ws-preview-row:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }
        </style>
    @endpush

    <div class="container-fluid">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-percent bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('Withdrawal Setting') }}</h5>
                            <span>{{ __('Configure dynamic withdrawal charges percentage for Main Wallet & Trading Wallet withdrawals') }}</span>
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
                            <li class="breadcrumb-item active" aria-current="page">{{ __('Withdrawal Setting') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                @if (session()->has('successMsg'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="ik ik-check-circle mr-1"></i></strong> {{ session('successMsg') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
            </div>

            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                        <h3 class="mb-0 font-weight-bold">
                            <i class="ik ik-settings mr-2 text-primary"></i>{{ __('Withdrawal Charges (%)') }}
                        </h3>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <span class="badge badge-primary px-2 py-1" style="border-radius: 6px; font-size: 11.5px;">
                                Main: {{ number_format((float) $withdrawalCharge, 2) }}%
                            </span>
                            <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11.5px;">
                                Trading: {{ number_format((float) ($tradingWithdrawalCharge ?? 0), 2) }}%
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.ib.saveWithdrawalSettings') }}" method="POST" id="withdrawalSettingForm">
                            @csrf
                            <div class="form-group mb-3">
                                <label for="withdrawal_charge" class="font-weight-bold text-dark">
                                    {{ __('Main / Income Wallet Withdrawal Charges (%)') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        class="form-control font-weight-bold @error('withdrawal_charge') is-invalid @enderror"
                                        id="withdrawal_charge"
                                        name="withdrawal_charge"
                                        value="{{ old('withdrawal_charge', number_format((float) $withdrawalCharge, 2, '.', '')) }}"
                                        placeholder="e.g. 10"
                                        required>
                                    <div class="input-group-append">
                                        <span class="input-group-text font-weight-bold bg-light">%</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    {{ __('Applied on Main Wallet (Income Wallet) withdrawals. Set 0 for no fee.') }}
                                </small>
                                @error('withdrawal_charge')
                                    <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group mb-4">
                                <label for="trading_withdrawal_charge" class="font-weight-bold text-dark">
                                    {{ __('Trading Wallet Withdrawal Charges (%)') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        class="form-control font-weight-bold @error('trading_withdrawal_charge') is-invalid @enderror"
                                        id="trading_withdrawal_charge"
                                        name="trading_withdrawal_charge"
                                        value="{{ old('trading_withdrawal_charge', number_format((float) ($tradingWithdrawalCharge ?? 0), 2, '.', '')) }}"
                                        placeholder="e.g. 5"
                                        required>
                                    <div class="input-group-append">
                                        <span class="input-group-text font-weight-bold bg-light">%</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    {{ __('Applied on Trading Wallet withdrawals. Set 0 for no fee.') }}
                                </small>
                                @error('trading_withdrawal_charge')
                                    <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" class="btn ws-save-btn">
                                <i class="ik ik-save"></i><span>{{ __('Save Withdrawal Settings') }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header">
                        <h3 class="mb-0 font-weight-bold">
                            <i class="ik ik-bar-chart-2 mr-2 text-success"></i>{{ __('Live Charge Preview') }}
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label for="sample_withdrawal_amount" class="font-weight-bold text-dark">
                                {{ __('Sample Withdrawal Amount ($)') }}
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light font-weight-bold">$</span>
                                </div>
                                <input type="number" step="any" min="1" id="sample_withdrawal_amount" class="form-control" value="100">
                            </div>
                        </div>

                        <div class="ws-preview-box mb-3">
                            <div class="ws-preview-title">{{ __('Main / Income Wallet Withdrawal') }}</div>
                            <div class="ws-preview-row">
                                <span class="text-muted">{{ __('Withdrawal Charge') }} (<span id="previewRate">{{ number_format((float) $withdrawalCharge, 2) }}</span>%)</span>
                                <strong class="text-danger" id="previewCharge">-${{ number_format((100 * (float) $withdrawalCharge) / 100, 2) }}</strong>
                            </div>
                            <div class="ws-preview-row">
                                <span class="font-weight-bold text-dark">{{ __('Net Payable Amount') }}</span>
                                <strong class="text-success" style="font-size: 14.5px;" id="previewNet">${{ number_format(100 - ((100 * (float) $withdrawalCharge) / 100), 2) }}</strong>
                            </div>
                        </div>

                        <div class="ws-preview-box">
                            <div class="ws-preview-title">{{ __('Trading Wallet Withdrawal') }}</div>
                            <div class="ws-preview-row">
                                <span class="text-muted">{{ __('Withdrawal Charge') }} (<span id="previewTradingRate">{{ number_format((float) ($tradingWithdrawalCharge ?? 0), 2) }}</span>%)</span>
                                <strong class="text-danger" id="previewTradingCharge">-${{ number_format((100 * (float) ($tradingWithdrawalCharge ?? 0)) / 100, 2) }}</strong>
                            </div>
                            <div class="ws-preview-row">
                                <span class="font-weight-bold text-dark">{{ __('Net Payable Amount') }}</span>
                                <strong class="text-success" style="font-size: 14.5px;" id="previewTradingNet">${{ number_format(100 - ((100 * (float) ($tradingWithdrawalCharge ?? 0)) / 100), 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if (isset($logs) && $logs->count() > 0)
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header">
                            <h3 class="mb-0 font-weight-bold">{{ __('Recent Change History') }}</h3>
                        </div>
                        <div class="card-body" style="overflow-x: auto;">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Withdrawal Type') }}</th>
                                        <th>{{ __('Old Charge (%)') }}</th>
                                        <th>{{ __('New Charge (%)') }}</th>
                                        <th>{{ __('Updated By') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($logs as $log)
                                        <tr>
                                            <td>{{ date('d-m-Y h:i A', strtotime($log->created_at)) }}</td>
                                            <td>
                                                <strong>
                                                    {{ $log->field_name === 'trading_withdrawal_charge' ? __('Trading Wallet Withdrawal') : __('Main / Income Wallet Withdrawal') }}
                                                </strong>
                                            </td>
                                            <td>{{ number_format((float) $log->old_value, 2) }}%</td>
                                            <td><strong>{{ number_format((float) $log->new_value, 2) }}%</strong></td>
                                            <td>{{ $log->updated_by ?? 'admin' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @push('script')
        <script>
            (function () {
                const chargeInput = document.getElementById('withdrawal_charge');
                const tradingChargeInput = document.getElementById('trading_withdrawal_charge');
                const sampleInput = document.getElementById('sample_withdrawal_amount');

                const previewRate = document.getElementById('previewRate');
                const previewCharge = document.getElementById('previewCharge');
                const previewNet = document.getElementById('previewNet');

                const previewTradingRate = document.getElementById('previewTradingRate');
                const previewTradingCharge = document.getElementById('previewTradingCharge');
                const previewTradingNet = document.getElementById('previewTradingNet');

                function updatePreview() {
                    const gross = Math.max(0, parseFloat(sampleInput?.value || 0) || 0);

                    const mainRate = Math.max(0, Math.min(100, parseFloat(chargeInput?.value || 0) || 0));
                    const mainFee = (gross * mainRate) / 100;
                    const mainNet = Math.max(0, gross - mainFee);

                    if (previewRate) previewRate.textContent = mainRate.toFixed(2);
                    if (previewCharge) previewCharge.textContent = '-$' + mainFee.toFixed(2);
                    if (previewNet) previewNet.textContent = '$' + mainNet.toFixed(2);

                    const tradingRate = Math.max(0, Math.min(100, parseFloat(tradingChargeInput?.value || 0) || 0));
                    const tradingFee = (gross * tradingRate) / 100;
                    const tradingNet = Math.max(0, gross - tradingFee);

                    if (previewTradingRate) previewTradingRate.textContent = tradingRate.toFixed(2);
                    if (previewTradingCharge) previewTradingCharge.textContent = '-$' + tradingFee.toFixed(2);
                    if (previewTradingNet) previewTradingNet.textContent = '$' + tradingNet.toFixed(2);
                }

                if (chargeInput) chargeInput.addEventListener('input', updatePreview);
                if (tradingChargeInput) tradingChargeInput.addEventListener('input', updatePreview);
                if (sampleInput) sampleInput.addEventListener('input', updatePreview);
            })();
        </script>
    @endpush
@endsection
