<?php

use App\Models\DailyTeamShareIncome;
use App\Models\Country;
use App\Models\DirectIncome;
use App\Models\HeroOfTheMonthReward;
use App\Models\IbIncome;
use App\Models\IbRate;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\PackageDistribution;
use App\Models\PartnershipIncome;
use App\Models\RoiLevelIncome;
use App\Models\SingleLegIncome;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\UplineMember;
use App\Models\WithdrawalIncome;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

function userId()
{
    $userid = 'ST' . rand(1000000, 9999999);
    $member = MemberDetail::where('memberid', $userid)->count();
    if ($member > 0) {
        userId();
    } else {
        return $userid;
    }
}

function getName($memberid)
{
    $member = MemberDetail::where('memberid', $memberid)->first();
    return $member ? $member->name : ($memberid ?? 'N/A');
}

function getMobile($memberid)
{
    $member = MemberDetail::where('memberid', $memberid)->first();
    return $member ? $member->mobile : '';
}

function getMobileCode($memberid)
{
    $member = MemberDetail::where('memberid', $memberid)->first();
    return $member ? $member->phonecode : '';
}

function updateDownline($sponsorid)
{
    if ($sponsorid != 'Root') {
        $var = MemberDetail::where('memberid', $sponsorid)->first();
        $var->downline += 1;
        $var->save();
    }
}

function sponsorBizUpdate($sponsorid, $amount)
{
    if ($sponsorid != 'Root') {
        $var = MemberDetail::where('memberid', $sponsorid)->first();
        $var->direct_biz += $amount;
        $var->save();
    }
}

function updateUpline($sponsorid, $memberid)
{
    if ($memberid != 'ST1234567') {
        $pool = UplineMember::where('memberid', $sponsorid)->first();
        $var = new UplineMember;
        $var->memberid = $memberid;
        $var->upline_1 = $pool ? $pool->memberid : $sponsorid;
        $var->upline_2 = $pool->upline_1 ?? null;
        $var->upline_3 = $pool->upline_2 ?? null;
        $var->upline_4 = $pool->upline_3 ?? null;
        $var->upline_5 = $pool->upline_4 ?? null;
        $var->upline_6 = $pool->upline_5 ?? null;
        $var->upline_7 = $pool->upline_6 ?? null;
        $var->upline_8 = $pool->upline_7 ?? null;
        $var->upline_9 = $pool->upline_8 ?? null;
        $var->upline_10 = $pool->upline_9 ?? null;
        $var->save();
    }
}

function totalsingleLevel($memberid, $level)
{
    $upline = 'upline_' . $level;
    $var = UplineMember::where($upline, $memberid)->count();
    return $var;
}

function team_update($sponsorid)
{
    $limit = 11;
    for ($i = 1; $i < $limit; $i++) {
        if (empty($sponsorid) || strtoupper($sponsorid) === 'ROOT') {
            break;
        }
        $query = MemberDetail::where('memberid', $sponsorid)->first();
        if (!$query) {
            break;
        }
        $query->team += 1;
        $query->save();
        $sponsorid = $query->sponsorid;
    }
}

function team_biz_update($sponsorid, $value)
{
    $limit = 11;
    for ($i = 1; $i < $limit; $i++) {
        if (empty($sponsorid) || strtoupper($sponsorid) === 'ROOT') {
            break;
        }
        $query = MemberDetail::where('memberid', $sponsorid)->first();
        if (!$query) {
            break;
        }
        $query->team_biz += $value;
        $query->daily_team_biz += $value;
        $query->save();
        $sponsorid = $query->sponsorid;
    }
}

function part_team_biz_update($sponsorid, $value)
{
    $limit = 11;
    for ($i = 1; $i < $limit; $i++) {
        if (empty($sponsorid) || strtoupper($sponsorid) === 'ROOT') {
            break;
        }
        $query = MemberDetail::where('memberid', $sponsorid)->first();
        if (!$query) {
            break;
        }
        $query->partnership_team_biz += $value;
        $query->part_daily_team_biz += $value;
        $query->save();
        $sponsorid = $query->sponsorid;
    }
}

function totalMemberRoiIncome($memberid)
{
    $sum = StakingIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberStakingLevelIncome($memberid)
{
    $sum = LevelIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberLevelIncome($memberid)
{
    $sum = DailyTeamShareIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberSingleLegIncome($memberid)
{
    $sum = SingleLegIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberPartnershipIncome($memberid)
{
    $sum = PartnershipIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberTeamWithdrawalCommissionIncome($memberid)
{
    $sum = WithdrawalIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberDirectIncome($memberid)
{
    $sum = DirectIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $sum;
}

function totalMemberHeroOfTheMonthIncome($memberid)
{
    $col = Schema::hasColumn('hero_of_the_month_rewards', 'amount') ? 'amount' : 'prize_amount';
    $sum = HeroOfTheMonthReward::where([['memberid', $memberid], ['status', 'Paid']])->sum($col);

    return (float) $sum;
}

function totalMemberMonthlyTradingProfit($memberid)
{
    return totalMemberRoiIncome($memberid);
}

function totalMemberReferralBonus($memberid)
{
    return totalMemberDirectIncome($memberid);
}

function totalMemberTeamTradingProfit($memberid)
{
    return totalMemberStakingLevelIncome($memberid);
}

function totalMemberDailyTeamInvestmentShare($memberid)
{
    return totalMemberLevelIncome($memberid);
}

function totalMemberIbIncome($memberid)
{
    return (float) IbIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
}

function totalIncome($memberid)
{
    $sum = totalMemberRoiIncome($memberid)
        + totalMemberDirectIncome($memberid)
        + totalMemberStakingLevelIncome($memberid)
        + totalMemberLevelIncome($memberid)
        + totalMemberHeroOfTheMonthIncome($memberid)
        + totalMemberPartnershipIncome($memberid)
        + totalMemberSingleLegIncome($memberid)
        + totalMemberIbIncome($memberid);

    return $sum;
}

function totalWithdrawalIncome($memberid)
{
    $var = WithdrawalIncome::where([['memberid', $memberid], ['status', 'Paid'], ['type', 'Withdrawal']])->sum('amount');
    return $var;
}

function totalRoiIncome($memberid)
{
    $var = StakingIncome::where([['memberid', $memberid], ['status', 'Paid']])->sum('amount');
    return $var;
}

function todayWithdrawals($memberid)
{
    $var = WithdrawalRequest::where([['memberid', $memberid], ['status', 'Approved']])
        ->whereNotIn('type', ['Airdrop Withdrawal', 'Trading Withdrawal'])
        ->where(function ($q) {
            $q->whereDate('payment_date', date('Y-m-d'))
                ->orWhereDate('created_at', date('Y-m-d'));
        })
        ->sum('gross_amount');

    return (float) $var;
}

function totalWithdrawals($memberid)
{
    $var = WithdrawalRequest::where([['memberid', $memberid], ['status', 'Approved']])
        ->whereNotIn('type', ['Airdrop Withdrawal', 'Trading Withdrawal'])
        ->sum('gross_amount');

    return (float) $var;
}

function todayTradingWithdrawals($memberid)
{
    $var = WithdrawalRequest::where([['memberid', $memberid], ['status', 'Approved'], ['type', 'Trading Withdrawal']])
        ->where(function ($q) {
            $q->whereDate('payment_date', date('Y-m-d'))

                ->orWhereDate('created_at', date('Y-m-d'));
        })
        ->sum('gross_amount');

    return (float) $var;
}


function totalTradingWithdrawals($memberid)
{
    $var = WithdrawalRequest::where([['memberid', $memberid], ['status', 'Approved'], ['type', 'Trading Withdrawal']])
        ->sum('gross_amount');

    return (float) $var;
}

// function totalLevelMembers($memberid)
// {
//     $total = 0;
//     $limit = 11;
//     for ($i = 1; $i < $limit; $i++) {
//         $upline = 'upline_' . $i;
//         $var = UplineMember::where($upline, $memberid)->count();
//         $total += $var;
//     }

//     return $total;
// }

function totalLevelMembers($memberid)
{
    if (empty($memberid)) {
        return 0;
    }

    return (int) UplineMember::where(function ($q) use ($memberid) {
        for ($i = 1; $i <= 10; $i++) {
            $q->orWhere('upline_' . $i, $memberid);
        }
    })->count();
}

/**
 * Calculate 10-level team trading volume weighted by dynamic IB level rates for a given staking status.
 */
function teamTradingVolumeByStatus(string $memberid, string $stakingStatus = 'Active'): float
{
    if (empty($memberid)) {
        return 0.0;
    }

    $levelRates = IbRate::getLevelRates();

    $uplineRows = UplineMember::where(function ($q) use ($memberid) {
        for ($i = 1; $i <= 10; $i++) {
            $q->orWhere('upline_' . $i, $memberid);
        }
    })->get(['memberid', 'upline_1', 'upline_2', 'upline_3', 'upline_4', 'upline_5', 'upline_6', 'upline_7', 'upline_8', 'upline_9', 'upline_10']);

    if ($uplineRows->isEmpty()) {
        return 0.0;
    }

    $memberLevels = [];
    foreach ($uplineRows as $row) {
        for ($i = 1; $i <= 10; $i++) {
            if (strcasecmp((string) ($row->{'upline_' . $i} ?? ''), $memberid) === 0) {
                $memberLevels[strtolower((string) $row->memberid)] = [
                    'memberid' => (string) $row->memberid,
                    'level' => $i,
                ];
                break;
            }
        }
    }

    if (empty($memberLevels)) {
        return 0.0;
    }

    $rawTeamIds = array_column($memberLevels, 'memberid');
    $stakingTotals = StakingDetail::whereIn('memberid', $rawTeamIds)
        ->where('status', $stakingStatus)
        ->selectRaw('LOWER(memberid) as member_key, SUM(COALESCE(trading_wallet_amount, 0)) as total_trading_amount')
        ->groupBy('member_key')
        ->pluck('total_trading_amount', 'member_key');

    $totalVolume = 0.0;
    foreach ($memberLevels as $memberKey => $meta) {
        $tradingAmount = (float) ($stakingTotals[$memberKey] ?? 0);
        if ($tradingAmount <= 0) {
            continue;
        }
        $rate = (float) ($levelRates[$meta['level']] ?? 0);
        $totalVolume += ($tradingAmount * $rate) / 100;
    }

    return round($totalVolume, 4);
}

/**
 * Get total active 10-level team trading volume using dynamic IB level rates.
 */
function totalTeamTradingVolume($memberid): float
{
    return teamTradingVolumeByStatus((string) $memberid, 'Active');
}

/**
 * Get total deactive 10-level team trading volume using dynamic IB level rates.
 */
function totalDeactiveTeamTradingVolume($memberid): float
{
    return teamTradingVolumeByStatus((string) $memberid, 'Deactive');
}

/**
 * Get combined (Active + Deactive) 10-level team trading volume.
 */
function totalCombinedTeamTradingVolume($memberid): float
{
    return round(totalTeamTradingVolume($memberid) + totalDeactiveTeamTradingVolume($memberid), 4);
}

/**
 * Get achieved trading volume (total paid IB income from ib_incomes).
 */
function totalAchievedTeamTradingVolume($memberid): float
{
    return round((float) totalMemberIbIncome($memberid), 4);
}

/**
 * Get matured trading volume (deactive 10-level staking trading volume).
 */
function totalMaturedTeamTradingVolume($memberid): float
{
    return totalDeactiveTeamTradingVolume($memberid);
}

/**
 * Get eligible trading volume (active 10-level staking trading volume if member IB status is Active, else 0).
 */
function totalEligibleTeamTradingVolume($memberid): float
{
    if (empty($memberid)) {
        return 0.0;
    }

    $member = MemberDetail::where('memberid', $memberid)->first(['ib_status']);
    if (! $member || ($member->ib_status ?? 'Active') !== 'Active') {
        return 0.0;
    }

    return totalTeamTradingVolume($memberid);
}

function getSponsorid($memberid)
{
    $member = MemberDetail::where('memberid', $memberid)->first();
    return $member['sponsorid'];
}

function getAllData($memberid)
{
    $var = MemberDetail::where('memberid', $memberid)->first();
    return $var;
}

function getCountryData($country)
{
    $var = Country::where('name', $country)->first();
    return $var->symbol;
}

function totalEarning($id)
{
    $totalEarning = StakingIncome::where('staking_id', $id)->sum('amount');
    return $totalEarning;
}

function maxEarning($id)
{
    $maxEarning = StakingDetail::find($id);
    $trading_wallet_amount = $maxEarning->trading_wallet_amount;

    $cap = PackageDistribution::find(1);
    $capping = $cap->capping;

    if ($capping == 0) {
        return 'No Limit';
    } else {
        return $trading_wallet_amount * ($capping / 100);
    }
}

function monthlyMaxBiz()
{
    // $start = date('Y-m-01', strtotime('-1 month'));
    // $last  = date('Y-m-t', strtotime('-1 month'));

    $activeMemberIds = \App\Models\StakingDetail::where('status', 'Active')->pluck('memberid')->unique()->toArray();

    $query = MemberDetail::where([['status', 'Active'], ['direct_biz', '>', 0]])
        ->whereIn('memberid', $activeMemberIds);
    // ->whereBetween('created_at', [$start, $last]);

    $maxBiz = (clone $query)->max('direct_biz');

    if ($maxBiz === null) {
        return [
            'memberid' => null,
            'direct_biz' => null,
            'member_count' => 0,
        ];
    }

    $members = (clone $query)
        ->where('direct_biz', $maxBiz)
        ->get(['memberid', 'direct_biz']);

    return [
        'memberid' => $members->pluck('memberid'),
    ];
}

function pepSyn($member): array
{
    try {
        // Central API URL
        $apiUrl = 'https://webtesting.fun/api/v1/registrations';

        // Valid token generated by api_pro
        $apiToken = 'sec_trk_sync_trade_local_key_7d2f8';

        $response = Http::withToken($apiToken)
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post($apiUrl, [
                'member_id'   => (string) $member->memberid,
                'name'        => (string) $member->name,
                'email'       => (string) $member->email,
                'mobile'      => (string) $member->mobile,
                'project_name' => config('detailsApp.name'),
            ]);

        if ($response->successful()) {
            return [
                'success' => true,
                'status'  => $response->status(),
                'data'    => $response->json(),
            ];
        }

        Log::error('Central API member save failed', [
            'status'   => $response->status(),
            'response' => $response->body(),
        ]);

        return [
            'success' => false,
            'status'  => $response->status(),
            'message' => $response->json('message')
                ?? 'Central API request failed.',
        ];
    } catch (Throwable $e) {
        Log::error('Central API connection exception', [
            'message' => $e->getMessage(),
        ]);

        return [
            'success' => false,
            'message' => 'Could not connect to central API.',
        ];
    }
}

// function pepSyn($member): array
// {
//     try {
        
//         $apiUrl = 'https://webtesting.fun/api/v1/registrations';
//         $apiToken = 'sec_trk_sync_trade_local_key_7d2f8';

//         $payload = [
//             'member_id'   => (string) $member->memberid,
//             'name'        => (string) $member->name,
//             'email'       => (string) $member->email,
//             'mobile'      => (string) $member->mobile,
//             'project_name' => config('detailsApp.name'),
//         ];

//         $response = \Illuminate\Support\Facades\Http::withToken($apiToken)
//             ->acceptJson()
//             ->asJson()
//             ->timeout(15)
//             ->post($apiUrl, $payload);

//         \Illuminate\Support\Facades\Log::info(
//             'Central API registration sync result',
//             [
//                 'member_id' => (string) $member->memberid,
//                 'status'    => $response->status(),
//                 'successful' => $response->successful(),
//                 // Temporary debugging; remove after diagnosis.
//                 'response_body' => $response->body(),
//             ]
//         );

//         if ($response->successful()) {
//             return [
//                 'success' => true,
//                 'status'  => $response->status(),
//                 'data'    => $response->json(),
//             ];
//         }

//         return [
//             'success' => false,
//             'status'  => $response->status(),
//             'message' => $response->json('message')
//                 ?? 'Central API request failed.',
//         ];

//     } catch (\Throwable $e) {
//         \Illuminate\Support\Facades\Log::error(
//             'Central API registration sync exception',
//             [
//                 'member_id' => isset($member->memberid)
//                     ? (string) $member->memberid
//                     : null,
//                 'exception' => get_class($e),
//                 'message'   => $e->getMessage(),
//             ]
//         );

//         return [
//             'success' => false,
//             'message' => 'Could not connect to central API.',
//         ];
//     }
// }

function totalStakingBalance($stakId)
{
    $sum = StakingIncome::where('staking_id', $stakId)->sum('amount');
    $tradeAmount = StakingDetail::find($stakId)->trading_wallet_amount;
    $capping = PackageDistribution::find(1)->capping;
    $cap = ($tradeAmount * $capping) / 100;
    $balance = $cap - $sum;

    return $balance;
}
