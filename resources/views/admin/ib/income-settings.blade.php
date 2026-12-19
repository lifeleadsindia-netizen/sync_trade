@extends('admin.layouts.main')
@section('title', 'IB Income Settings')
@section('content')
    @push('head')
        <style>
            .ib-levels-grid {
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                gap: 12px;
            }
            @media (max-width: 1199.98px) {
                .ib-levels-grid {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                }
            }
            @media (max-width: 767.98px) {
                .ib-levels-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }
            @media (max-width: 479.98px) {
                .ib-levels-grid {
                    grid-template-columns: 1fr;
                }
            }
            .ib-level-box {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 10px 12px;
                transition: border-color 0.15s ease, box-shadow 0.15s ease;
            }
            .ib-level-box:focus-within {
                border-color: #2563eb;
                box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
                background: #ffffff;
            }
            .ib-level-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 6px;
            }
            .ib-level-title {
                font-size: 13px;
                font-weight: 700;
                color: #1e293b;
            }
            .ib-level-key {
                font-size: 10.5px;
                font-weight: 600;
                color: #2563eb;
                background: rgba(37, 99, 235, 0.1);
                padding: 2px 7px;
                border-radius: 4px;
            }
            .ib-level-box .form-control {
                height: 36px;
                font-size: 13.5px;
                padding: 4px 10px;
            }
            .ib-level-box .input-group-text {
                height: 36px;
                font-size: 12.5px;
                padding: 4px 10px;
            }
            .ib-save-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                height: auto !important;
                min-height: 40px;
                line-height: 1.25;
                border-radius: 6px;
                padding: 9px 24px;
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
        </style>
    @endpush

    <div class="container-fluid">
        <div class="page-header mb-3">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-layers bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('IB Income Settings') }}</h5>
                            <span>{{ __('Configure dynamic IB income percentage rates across 10 levels') }}</span>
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

            <div class="col-12">
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-3">
                        <div>
                            <h3 class="mb-0 font-weight-bold">
                                <i class="ik ik-sliders mr-2 text-primary"></i>{{ __('IB 10-Level Rates Configuration') }}
                            </h3>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-primary px-3 py-1" style="border-radius: 6px; font-size: 12px;">
                                {{ __('10 Levels') }}
                            </span>
                            <span class="badge badge-success px-3 py-1" style="border-radius: 6px; font-size: 12px;">
                                {{ __('Total:') }} <span id="ibTotalRateDisplay">0.00</span>%
                            </span>
                        </div>
                    </div>

                    <div class="card-body py-3">
                        <form action="{{ route('admin.ib.saveIncomeSettings') }}" method="POST" id="ibIncomeSettingsForm">
                            @csrf

                            <div class="ib-levels-grid">
                                @for ($i = 1; $i <= 10; $i++)
                                    @php
                                        $field = "level_{$i}";
                                        $val = old($field, optional($setting)->{$field} !== null
                                            ? number_format((float) $setting->{$field}, 2, '.', '')
                                            : '0.00');
                                    @endphp
                                    <div class="ib-level-box">
                                        <div class="ib-level-top">
                                            <label for="{{ $field }}" class="ib-level-title mb-0">
                                                {{ __('Level :num', ['num' => $i]) }}
                                            </label>
                                            <span class="ib-level-key">{{ $field }}</span>
                                        </div>
                                        <div class="input-group">
                                            <input type="number"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                class="form-control font-weight-bold ib-rate-input @error($field) is-invalid @enderror"
                                                id="{{ $field }}"
                                                name="{{ $field }}"
                                                value="{{ $val }}"
                                                placeholder="0.00"
                                                required>
                                            <div class="input-group-append">
                                                <span class="input-group-text font-weight-bold bg-light">%</span>
                                            </div>
                                        </div>
                                        @error($field)
                                            <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                        @enderror
                                    </div>
                                @endfor
                            </div>

                            <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                                <button type="submit" class="btn ib-save-btn" id="btnSaveIbIncomeSettings">
                                    <i class="ik ik-save"></i><span>{{ __('Save IB Income Settings') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if (isset($logs) && $logs->count() > 0)
                <div class="col-12 mt-2">
                    <div class="card shadow-sm border-0">
                        <div class="card-header">
                            <h3 class="mb-0 font-weight-bold">{{ __('Recent IB Rate Changes') }}</h3>
                        </div>
                        <div class="card-body" style="overflow-x: auto;">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Level') }}</th>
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
                const inputs = document.querySelectorAll('.ib-rate-input');
                const totalEl = document.getElementById('ibTotalRateDisplay');

                function updateTotal() {
                    let sum = 0;
                    inputs.forEach(function (input) {
                        const val = parseFloat(input.value);
                        if (!isNaN(val) && val > 0) {
                            sum += val;
                        }
                    });
                    if (totalEl) {
                        totalEl.textContent = sum.toFixed(2);
                    }
                }

                inputs.forEach(function (input) {
                    input.addEventListener('input', updateTotal);
                });

                updateTotal();
            })();
        </script>
    @endpush
@endsection
