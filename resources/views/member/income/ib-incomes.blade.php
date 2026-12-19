@extends('member.layouts.main')
@section('title', 'IB Income')
@section('container')
    @include('member.income._income-styles')

    <div class="content-body inc-page">
        <div class="container-fluid py-4">

            <div class="inc-hero">
                <div class="inc-eyebrow">Income Section</div>
                <h1><i class="fa-solid fa-layer-group me-2"></i>IB Income</h1>
                <p>IB Income distributed across 10 active IB levels on deactivated packages at the configured dynamic IB level rate.</p>
            </div>

            <div class="inc-card">
                <div class="inc-card-header">
                    <div class="inc-header-icon"><i class="fa-solid fa-sitemap"></i></div>
                    <div>
                        <div class="inc-header-title">IB Income History</div>
                        <div class="inc-header-sub">IB commissions earned from your downline team across 10 active IB levels</div>
                    </div>
                </div>
                <div class="inc-table-shell">
                    <table id="example3" class="inc-table display dataTable no-footer">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Date</th>
                                <th>Member ID</th>
                                <th>Level</th>
                                <th>Level ID</th>
                                <th>Level ID’s Name</th>
                                <th>Package</th>
                                <th>Rate</th>
                                <th>IB Income</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $i = 1; @endphp
                            @foreach ($ibData as $list)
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
                                        @if ($list['status'] == 'Unpaid')
                                            <span class="inc-badge unpaid"><i class="fa-solid fa-clock"></i>{{ $list['status'] }}</span>
                                        @elseif ($list['status'] == 'Paid')
                                            <span class="inc-badge paid"><i class="fa-solid fa-circle-check"></i>{{ $list['status'] }}</span>
                                        @else
                                            <span class="inc-badge pending"><i class="fa-solid fa-hourglass-half"></i>{{ $list['status'] }}</span>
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
@endsection
