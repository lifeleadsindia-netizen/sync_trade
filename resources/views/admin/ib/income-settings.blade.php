@extends('admin.layouts.main')
@section('title', 'IB Income Settings')
@section('content')
    @push('head')
        <style>
            .ib-save-btn {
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
                letter-spacing: 0.25px;
                background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
                border: 1px solid #1e40af;
                color: #ffffff !important;
                box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.18);
                transition: all 0.18s ease;
            }
            .ib-save-btn i {
                line-height: 1;
                font-size: 15px;
            }
            .ib-save-btn:hover {
                background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
                box-shadow: 0 5px 14px rgba(37, 99, 235, 0.35);
                transform: translateY(-1px);
            }
            .ib-preview-box {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 14px 16px;
            }
            .ib-preview-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 7px 0;
                border-bottom: 1px dashed #cbd5e1;
                font-size: 13px;
            }
            .ib-preview-row:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }
        </style>
    @endpush

    @php
        $rateVal = old('level_rate', number_format((float) ($currentRate ?? 0.00), 2, '.', ''));
    @endphp

    <div class="container-fluid">
        <div class="page-header mb-3">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-layers bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('IB Income Settings') }}</h5>
                            <span>{{ __('Configure the single dynamic IB level rate (%) applied directly on package amount across 10 active IB levels') }}</span>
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
                            <li class="breadcrumb-item active" aria-current="page">{{ __('IB Income Settings') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                @if (session()->has('successMsg'))
                    <div class="alert alert-success alert-dismissible fade show py-2 mb-3" role="alert">
                        <strong><i class="ik ik-check-circle mr-1"></i></strong> {{ session('successMsg') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show py-2 mb-3" role="alert">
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
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-3" style="gap: 8px;">
                        <h3 class="mb-0 font-weight-bold">
                            <i class="ik ik-sliders mr-2 text-primary"></i>{{ __('Level Rate (%)') }}
                        </h3>
                        <span class="badge badge-primary px-3 py-1" style="border-radius: 6px; font-size: 12px;">
                            {{ __('Current:') }} <span id="ibCurrentRateBadge">{{ number_format((float) ($currentRate ?? 0.00), 2) }}</span>% ({{ __('All 10 Levels') }})
                        </span>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('admin.ib.saveIncomeSettings') }}" method="POST" id="ibIncomeSettingsForm">
                            @csrf

                            <div class="form-group mb-3">
                                <label for="level_rate" class="font-weight-bold text-dark">
                                    {{ __('Level Rate (%)') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        class="form-control font-weight-bold @error('level_rate') is-invalid @enderror"
                                        id="level_rate"
                                        name="level_rate"
                                        value="{{ $rateVal }}"
                                        placeholder="0.00"
                                        required>
                                    <div class="input-group-append">
                                        <span class="input-group-text font-weight-bold bg-light">%</span>
                                    </div>
                                </div>
                                @error('level_rate')
                                    <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                @enderror
                                <small class="form-text text-muted mt-2">
                                    {{ __('This single percentage is applied directly to the deactivated package amount and distributed equally up to 10 upline members whose IB Status is Active (Level 1 to Level 10).') }}
                                </small>
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="btn ib-save-btn" id="btnSaveIbIncomeSettings">
                                    <i class="ik ik-save"></i><span>{{ __('Save IB Income Settings') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header py-3">
                        <h3 class="mb-0 font-weight-bold">
                            <i class="ik ik-bar-chart-2 mr-2 text-success"></i>{{ __('Live IB Distribution Preview') }}
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label for="samplePackageAmount" class="font-weight-bold text-dark">
                                {{ __('Sample Package Amount ($)') }}
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light font-weight-bold">$</span>
                                </div>
                                <input type="number" step="0.01" min="0" class="form-control font-weight-bold" id="samplePackageAmount" value="100">
                            </div>
                        </div>

                        <div class="ib-preview-box">
                            <div class="ib-preview-row">
                                <span class="text-muted">{{ __('Deactivated Package Amount') }}</span>
                                <strong id="ibPreviewPackage">$100.00</strong>
                            </div>
                            <div class="ib-preview-row">
                                <span class="text-muted">{{ __('Per Active IB Level') }} (<span id="ibPreviewRate">0.00</span>%)</span>
                                <strong class="text-success" id="ibPreviewPerLevel">$0.0000</strong>
                            </div>
                            <div class="ib-preview-row">
                                <span class="font-weight-bold text-dark">{{ __('Max Total Across 10 Active IB Levels') }}</span>
                                <strong class="text-primary" id="ibPreviewMaxTotal">$0.0000</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if (isset($logs) && $logs->count() > 0)
                <div class="col-12 mt-1">
                    <div class="card shadow-sm border-0">
                        <div class="card-header">
                            <h3 class="mb-0 font-weight-bold">{{ __('Recent IB Rate Changes') }}</h3>
                        </div>
                        <div class="card-body" style="overflow-x: auto;">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Setting') }}</th>
                                        <th>{{ __('Old Rate (%)') }}</th>
                                        <th>{{ __('New Rate (%)') }}</th>
                                        <th>{{ __('Updated By') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($logs as $log)
                                        <tr>
                                            <td>{{ date('d-m-Y h:i A', strtotime($log->created_at)) }}</td>
                                            <td><strong>{{ strtoupper(str_replace('_', ' ', $log->field_name)) }}</strong></td>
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
                const rateInput = document.getElementById('level_rate');
                const sampleInput = document.getElementById('samplePackageAmount');
                const previewPkg = document.getElementById('ibPreviewPackage');
                const previewRate = document.getElementById('ibPreviewRate');
                const previewPerLevel = document.getElementById('ibPreviewPerLevel');
                const previewMaxTotal = document.getElementById('ibPreviewMaxTotal');

                function updatePreview() {
                    const rate = Math.max(0, Math.min(100, parseFloat(rateInput ? rateInput.value : 0) || 0));
                    const pkg = Math.max(0, parseFloat(sampleInput ? sampleInput.value : 0) || 0);
                    const perLevel = (pkg * rate) / 100;
                    const maxTotal = perLevel * 10;

                    if (previewPkg) previewPkg.textContent = '$' + pkg.toFixed(2);
                    if (previewRate) previewRate.textContent = rate.toFixed(2);
                    if (previewPerLevel) previewPerLevel.textContent = '$' + perLevel.toFixed(4);
                    if (previewMaxTotal) previewMaxTotal.textContent = '$' + maxTotal.toFixed(4);
                }

                if (rateInput) rateInput.addEventListener('input', updatePreview);
                if (sampleInput) sampleInput.addEventListener('input', updatePreview);
                updatePreview();
            })();
        </script>
    @endpush
@endsection
