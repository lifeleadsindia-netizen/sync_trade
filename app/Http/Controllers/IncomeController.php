<?php

namespace App\Http\Controllers;

use App\Models\DailyTeamShareIncome;
use App\Models\DirectIncome;
use App\Models\LevelIncome;
use App\Models\HeroOfTheMonthReward;
use App\Models\IbIncome;
use App\Models\MemberDetail;
use App\Models\PartnershipIncome;
use App\Models\RoiLevelIncome;
use App\Models\SingleLegIncome;
use App\Models\StakingIncome;
use App\Models\WithdrawalIncome;

class IncomeController extends Controller
{
    public function roiIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['rData'] = StakingIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.roi-incomes')->with($result);
    }

    public function directIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['dData'] = DirectIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.direct-incomes')->with($result);
    }

    public function stakingLevelIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['sData'] = LevelIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.staking-level-incomes')->with($result);
    }

    public function levelIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['lData'] = DailyTeamShareIncome::where('memberid', $result['data']['memberid'])->orderby('created_at', 'desc')->get();

        return view('member.income.level-incomes')->with($result);
    }

    public function heroIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['hData'] = HeroOfTheMonthReward::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.hero-rewards')->with($result);
    }

    public function ibIncome()
    {
        $member = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        if (! $member || ! $member->isIbActive()) {
            session()->flash('failedMsg', 'IB Income is not active for your account.');

            return redirect('/member/dashboard');
        }

        $result['data'] = $member;
        $result['ibData'] = IbIncome::where([['memberid', $member->memberid], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.ib-incomes')->with($result);
    }

    // public function singleLegIncome()
    // {
    //     $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
    //     $result['sData'] = SingleLegIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

    //     return view('member.income.singleleg-incomes')->with($result);
    // }

    public function partnershipIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['pData'] = PartnershipIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.partnership-incomes')->with($result);
    }

    public function withdrawalCommissionIncome()
    {
        $result['data'] = MemberDetail::where('memberid', session('MEMBER_ID'))->first();
        $result['wData'] = WithdrawalIncome::where([['memberid', $result['data']['memberid']], ['status', 'Paid']])->orderby('created_at', 'desc')->get();

        return view('member.income.withdrawal-Commission')->with($result);
    }
}
