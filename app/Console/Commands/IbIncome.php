<?php

namespace App\Console\Commands;

use App\Models\IbIncome as IbIncomeModel;
use App\Models\IbRate;
use App\Models\MemberDetail;
use App\Models\StakingDetail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:ib-income')]
#[Description('Command description')]
class IbIncome extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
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
                        $insert = new IbIncomeModel;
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
