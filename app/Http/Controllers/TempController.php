<?php

namespace App\Http\Controllers;

use App\Models\DailyTeamShareIncome;
use App\Models\HeroOfTheMonthReward;
use App\Models\IbIncome;
use App\Models\IbRate;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\PackageDetail;
use App\Models\PackageDistribution;
use App\Models\PartnershipDetail;
use App\Models\PartnershipIncome;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\UplineMember;

class TempController extends Controller
{
    public function dailyIncomeDis()
    {
        // Monthly Income(Run Daily)
        //if (date('D') != 'Sat' && date('D') != 'Sun') {
            $stakings = StakingDetail::where('status', 'Active')->get();
            foreach ($stakings as $value) {
                $memberid = $value->memberid;
                $staking_id = $value->id;
                $installment = $value->installments + 1;
    
                $packageDis = PackageDistribution::find(1);
                if ($value->package == 'Package1') {
                    $rate = $packageDis->package_1_rate;
                } elseif ($value->package == 'Package2') {
                    $rate = $packageDis->package_2_rate;
                } elseif ($value->package == 'Package3') {
                    $rate = $packageDis->package_3_rate;
                } else {
                    $rate = 0;
                }
                $tradingWalletAmount = $value->trading_wallet_amount;
    
                $stak_amount = ($tradingWalletAmount / 100 * $rate) / 23;
                if (rand(0, 1) == 1) {
                    $stak_amount += $stak_amount / 100 * rand(1, 10);
                } else {
                    $stak_amount -= $stak_amount / 100 * rand(1, 10);
                }
                $memUpdate = MemberDetail::where('memberid', $memberid)->first();
                $cap = $packageDis->capping;
                if ($cap == 0) {
                    $amount = $stak_amount;
                    $balance = 0;
                } else {
                    $capValue = ($tradingWalletAmount / 100) * $cap;
                    $achieved = StakingIncome::where([['status', 'Paid'], ['staking_id', $staking_id], ['memberid', $memberid]])->sum('amount');
                    $balance = $capValue - $achieved;
                    if ($balance <= $stak_amount) {
                        $amount = $balance;
                    } else {
                        $amount = $stak_amount;
                    }
                }
    
                if ($amount > 0.00) {
    
                    $qry = new StakingIncome;
                    $qry->date = date('Y-m-d');
                    $qry->staking_id = $value->id;
                    $qry->memberid = $memberid;
                    $qry->total_investment = $tradingWalletAmount;
                    $qry->rate = $rate;
                    $qry->amount = $amount;
                    $qry->installment = $installment;
                    $qry->status = 'Paid';
                    $qry->save();
    
                    $update = StakingDetail::where('id', $value->id)->first();
                    $update->installments += 1;
                    $update->invest_date = date('Y-m-d');
                    if ($cap != 0 && $balance <= $stak_amount) {
                        $memUpdate->trading_wallet -= $tradingWalletAmount;
                        $update->status = 'Deactive';
                    }
                    $update->save();
    
                    $wallet = $memUpdate->wallet;
                    $memUpdate->wallet += $amount;
                    $memUpdate->save();
    
                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Staking Income', 'Staking Income amount has been transfered into wallet.');
    
                } else {
                    $value->status = 'Deactive';
                    $value->save();
                }
            }
        //}
    }

    public function teamTradingProfit()
    {
        // if (date('D') != 'Sat' && date('D') != 'Sun') {
            $incomes = StakingIncome::where([['status', 'Paid'], ['level_status', 0]])->whereDate('created_at', date('Y-m-d'))->limit(50)->get();
            foreach ($incomes as $value) {
                $memberid = $value['memberid'];
                $name = getName($memberid);
                $package = $value['amount'];
                $sponsorid = getSponsorid($memberid);
                $limit = 11;
                for ($i = 1; $i < $limit; $i++) {
                    $level = $i;
                    $rate = teamLevelRate($level);
                    $amount = $package * $rate / 100;
    
                    if ($sponsorid != 'Root') {
                        $var = MemberDetail::where('memberid', $sponsorid)->first();
                        $status = $var->status;
                        $name = $var->name;
                        $downline = $var->downline;
    
                        if ($amount > 0 && $status == 'Active') {
    
                            $insert = new LevelIncome;
                            $insert->memberid = $sponsorid;
                            $insert->level = $level;
                            $insert->level_id = $memberid;
                            $insert->amount = $amount;
                            $insert->package = $package;
                            $insert->name = getName($memberid);
                            $insert->rate = $rate;
                            $insert->downline = $downline;
                            $insert->type = 'Team Trading Profit';
                            $insert->status = 'Paid';
                            $insert->save();
    
                            $wallet = $var->wallet;
                            $var->wallet += $amount;
                            $var->save();
    
                            walletTransfer($sponsorid, $amount, 'debit', $wallet, 'Team Trading Profit Income', ''.$i.' Level Team Trading Profit Income Amount Added into wallet.');
                        }
    
                        $sponsorid = $var['sponsorid'];
                    }
                }
                $update = StakingIncome::where('id', $value->id)->update(['level_status' => 1]);
            }
        // }
    }

    public function dailyTeamInvestmentShare()
    {
        $members = MemberDetail::where('status', 'Active')
            ->where('downline', '>=', 4)
            ->get();

        foreach ($members as $value) {
            $memberid = $value->memberid;
            $downline = (int) $value->downline;
            // $dailyTeamBiz = (float) $value->daily_team_biz;

            if ($memberid != 'Root') {
                $limit = 11;
                for ($i = 1; $i < $limit; $i++) {
                    $level = $i;
                    $levelData = dailyTeamLevelRate($level);
                    $requiredDirects = (int) ($levelData['direct'] ?? 4);
                    $rate = (int) ($levelData['rate'] ?? 1);

                    if ($downline < $requiredDirects) {
                        break;
                    }

                    $downlineMemberIds = UplineMember::where('upline_'.$level, $memberid)->pluck('memberid')->toArray();
                    if (count($downlineMemberIds) == 0) {
                        break;
                    }
                    $dailyTeamBiz = StakingDetail::whereIn('memberid', $downlineMemberIds)->whereDate('created_at', date('Y-m-d', strtotime('-1 day')))->sum('invest_amount');

                    $amount = $dailyTeamBiz * $rate / 100;

                    if ($amount > 0) {

                        $new = new DailyTeamShareIncome;
                        $new->memberid = $memberid;
                        $new->level = $level;
                        $new->total_members = count($downlineMemberIds);
                        $new->rate = $rate;
                        $new->downline = $downline;
                        $new->daily_team_biz = $dailyTeamBiz;
                        $new->amount = $amount;
                        $new->type = 'Daily Team Investment Share';
                        $new->status = 'Paid';
                        $new->save();

                        $wallet = $value->wallet;
                        $value->wallet += $amount;
                        $value->save();

                        walletTransfer(
                            $memberid,
                            $amount,
                            'debit',
                            $wallet,
                            'Daily Team Investment Share Income',
                            'Level '.$level.' Daily Team Investment Share Income Amount Added into wallet.'
                        );

                    }
                }
            }
        }
    }

    public function heroOfTheMonthDis()
    {
        // Step 1: Pichle month ke top direct business wale members nikalna
        $max = monthlyMaxBiz();

        // Agar koi eligible member nahi mila to yahin se wapas ho jaye
        if (empty($max['memberid'])) {
            return;
        }

        $totalMember = count($max['memberid']);
        if ($totalMember == 0) {
            return;
        }

        // Step 2: Pichle month (Last Month) ka Year aur Month nikalna
        $lastMonthYear = date('Y', strtotime('last month'));
        $lastMonthMonth = date('m', strtotime('last month'));

        // Step 3: StakingDetail table se pichle month ka total investment nikalna
        $totalInvestment = StakingDetail::whereYear('created_at', $lastMonthYear)
            ->whereMonth('created_at', $lastMonthMonth)
            ->sum('invest_amount');

        // Agar pichle month koi investment nahi hua to return kar jaye
        if ($totalInvestment <= 0) {
            return;
        }

        // Step 4: Total investment ka 2% nikalna (Pool Amount)
        $poolAmount = ($totalInvestment * 2) / 100;

        // Step 5: Har member ka barabar share (hissa) nikalna
        $share = round($poolAmount / $totalMember, 2);

        // Step 6: Sabhi winner members me reward distribute karna
        foreach ($max['memberid'] as $memberid) {
            $value = MemberDetail::where([['memberid', $memberid], ['status', 'Active']])->first();
            if (! $value) {
                continue;
            }

            $direct_biz = $value->direct_biz;

            // 1. HeroOfTheMonthReward table me record save karna
            $new = new HeroOfTheMonthReward;
            $new->month = date('Y-m');
            $new->memberid = $memberid;
            $new->direct_business = $direct_biz;
            $new->total_members = $totalMember;
            $new->mon_total_biz = $totalInvestment;
            $new->amount = $share;
            $new->status = 'Paid';
            $new->save();

            // 2. Member ke wallet me share add karna
            $wallet = $value->wallet;
            $value->wallet += $share;
            $value->save();

            // 3. Wallet ledger transfer entry save karna
            walletTransfer(
                $memberid,
                $share,
                'debit',
                $wallet,
                'Hero of the month Reward',
                'Hero of the month Reward Amount Added into wallet.'
            );
        }
    }

    // monthly command
    public function monthlyDirectBizUpdate()
    {
        $update = MemberDetail::query()->update([
            'direct_biz' => 0,
        ]);
    }

    public function partnershipIncomeDis()
    {
        $stakings = PartnershipDetail::where('status', 'Active')->get();
        foreach ($stakings as $value) {
            $memberid = $value->memberid;
            $rank = $value->rank;
            $achieved = $value->achieved;
            $capping = $value->capping;
            $installment = $value->installments + 1;
            $rate = $value->rate;
            $invest_id = $value->id;

            // $achieved = PartnershipIncome::where([['status', 'Paid'], ['memberid', $memberid], ['invest_id', $invest_id]])->sum('amount');
            if ($achieved >= $capping) {
                $value->status = 'Deactive';
                $value->save();
            }

            $memUpdate = MemberDetail::where('memberid', $memberid)->first();
            $stack_dailyTeamBiz = $memUpdate->daily_team_biz;
            // $part_dailyTeamBiz = $memUpdate->part_daily_team_biz;
            $dailyTeamBiz = $stack_dailyTeamBiz;

            if ($dailyTeamBiz <= 0) {
                continue;
            }
            $_amount = $dailyTeamBiz / 100 * $rate;
            $balance = $capping - $achieved;
            if ($balance <= $_amount) {
                $amount = $balance;
            } else {
                $amount = $_amount;
            }

            if ($amount > 0) {

                $update = PartnershipDetail::where('id', $invest_id)->first();
                $update->installments += 1;
                $update->achieved = $achieved + $amount;
                if ($balance <= $_amount) {
                    $update->status = 'Deactive';
                }
                $update->save();

                $qry = new PartnershipIncome;
                $qry->date = date('Y-m-d');
                $qry->invest_id = $invest_id;
                $qry->memberid = $memberid;
                $qry->total_investment = $value->invest_amount;
                $qry->rate = $rate;
                $qry->rank = $rank;
                $qry->daily_team_biz = $dailyTeamBiz;
                $qry->achieved = $update->achieved;
                $qry->amount = $amount;
                $qry->installment = $installment;
                $qry->status = 'Paid';
                $qry->save();

                $wallet = $memUpdate->wallet;
                $memUpdate->wallet += $amount;
                $memUpdate->save();

                walletTransfer($memberid, $amount, 'debit', $wallet, 'Partnership Income', 'Partnership Income amount has been transfered into wallet.');
            } else {
                $value->status = 'Deactive';
                $value->save();
            }
        }
    }

     // daily command
    public function dailyPartTeamBizUpdate()
    {
        $update = MemberDetail::where('status', '!=', 'Temp')->update(['daily_team_biz' => 0, 'part_daily_team_biz' => 0]);
    }

    //  use for testing purpose only
    public function addTempMember($Sponsorid)
    {
        for ($i = 1; $i <= 50; $i++) {

            $memberid = userId();

            $var = new MemberDetail;
            $var->memberid = $memberid;
            $var->member_wallet = 'xyz';
            $var->sponsorid = $Sponsorid;
            $var->name = 'test'.$i;
            $var->email = 'test'.$i.'@gmail.com';
            $var->mobile = '0123456789';
            $var->phonecode = '+91';
            $var->country = 'India';
            $var->status = 'Temp';
            $var->p2p_wallet = 10000;
            $var->status = 'Active';
            $var->activated_at = now();
            $var->activation_amount = 30;
            $var->save();
            updateDownline($Sponsorid);
            updateUpline($Sponsorid, $memberid);
            team_update($Sponsorid);

            $new = new PackageDetail;
            $new->memberid = $memberid;
            $new->package_type = 'Account Activation';
            $new->package_value = 30;
            $new->payment_mode = 'Fund Wallet';
            $new->txnid = 'A/'.date('YmdHis');
            $new->status = 'Accepted';
            $new->save();

            $Sponsorid = $var->memberid;

            sleep(1);
        }
    }

    public function ibIncome()
    {
        $stakings = StakingDetail::where('status', 'Deactive')->where('ib_status', 0)->get();
        $rate = IbRate::getCommonLevelRate();

        foreach ($stakings as $value) {
            $memberid = $value->memberid;
            $package = (float) $value->trade_percentage;
            $amount = round(($package * $rate) / 100, 4);

            if ($amount > 0) {
                $sponsorid = getSponsorid($memberid);
                $level = 1;
                $visited = [$memberid => true];

                while ($level <= 10) {
                    if (empty($sponsorid) || $sponsorid == 'Root' || isset($visited[$sponsorid])) {
                        break;
                    }
                    $visited[$sponsorid] = true;

                    $var = MemberDetail::where('memberid', $sponsorid)->first();
                    if (! $var) {
                        break;
                    }

                    if ($var->status == 'Active' && ($var->ib_status ?? 'Active') == 'Active') {
                        $insert = new IbIncome;
                        $insert->staking_id = $value->id;
                        $insert->memberid = $sponsorid;
                        $insert->level = $level;
                        $insert->level_id = $memberid;
                        $insert->name = getName($memberid);
                        $insert->package = $package;
                        $insert->ib_pool = 0;
                        $insert->rate = $rate;
                        $insert->amount = $amount;
                        $insert->status = 'Paid';
                        $insert->save();

                        $wallet = (float) $var->wallet;
                        $var->wallet = $wallet + $amount;
                        $var->save();

                        walletTransfer($sponsorid, $amount, 'debit', $wallet, 'IB Income', 'Level '.$level.' IB Income Amount Added into wallet.');

                        $level++;
                    }

                    $sponsorid = $var->sponsorid;
                }
            }

            $value->ib_status = 1;
            $value->save();
        }
    }
}
