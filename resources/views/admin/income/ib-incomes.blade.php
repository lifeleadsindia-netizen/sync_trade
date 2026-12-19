@extends('admin.layouts.main')
@section('title', 'IB Income')
@section('content')
    @push('head')
        <link rel="stylesheet" href="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.css') }}">
    @endpush
    <div class="container-fluid">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <i class="ik ik-layers bg-blue"></i>
                        <div class="d-inline">
                            <h5>{{ __('IB Income') }}</h5>
                            <span>{{ __('IB Income distribution records across 10 active IB levels on deactivated packages') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <nav class="breadcrumb-container" aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="{{ url('hdgteyusjasget/dashboard') }}"><i class="ik ik-home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="#">{{ __('Income Section') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('IB Income') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                @include('admin.partials.history-date-filter', ['showMemberIdFilter' => true])

                <div class="card">
                    <div class="card-header">
                        <h3>{{ __('IB Income') }}</h3>
                    </div>
                    <div class="card-body px-5" style="overflow: auto">
                        <div class="responsive">
                            <table id="data_table" class="table">
                                <thead>
                                    <tr>
                                        <th>{{ __('S.No') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Member ID') }}</th>
                                        <th>{{ __('Level') }}</th>
                                        <th>{{ __('Level ID') }}</th>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Package') }}</th>
                                        <th>{{ __('Rate') }}</th>
                                        <th>{{ __('Amount') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $i = 1; @endphp
                                    @foreach ($data as $list)
                                        <tr>
                                            <td>{{ $i }}</td>
                                            <td>{{ date('d-m-Y', strtotime($list['created_at'])) }}</td>
                                            <td>{{ $list['memberid'] }}</td>
                                            <td>Level {{ $list['level'] }}</td>
                                            <td>{{ $list['level_id'] }}</td>
                                            <td>{{ !empty($list['name']) ? $list['name'] : getName($list['level_id']) }}</td>
                                            <td>$ {{ number_format((float) ($list['package'] ?? 0), 2) }}</td>
                                            <td>{{ number_format((float) ($list['rate'] ?? 0), 2) }}%</td>
                                            <td>$ {{ number_format((float) ($list['amount'] ?? 0), 4) }}</td>
                                            <td>
                                                @if ($list['status'] == 'Paid')
                                                    <label class="badge badge-success">{{ $list['status'] }}</label>
                                                @else
                                                    <label class="badge badge-danger">{{ $list['status'] }}</label>
                                                @endif
                                            </td>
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
    </div>

    @push('script')
        <script src="{{ asset('adm_assets/assets/plugins/DataTables/datatables.min.js') }}"></script>
        <script src="{{ asset('adm_assets/assets/js/datatables.js') }}"></script>
    @endpush
@endsection
