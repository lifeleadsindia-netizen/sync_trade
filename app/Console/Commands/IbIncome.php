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
        $ibRate = IbRate::getActiveSetting();

        foreach ($stakings as $value) {
            $memberid = $value->memberid;
            $package = (float) $value->trade_percentage;
            $ibTotal = ($package * 5) / 100;
            $sponsorid = getSponsorid($memberid);

            for ($i = 1; $i <= 10; $i++) {
                if (empty($sponsorid) || $sponsorid == 'Root') {
                    break;
                }

                $var = MemberDetail::where('memberid', $sponsorid)->first();
                if (! $var) {
                    break;
                }

                $rate = (float) ($ibRate->{"level_{$i}"} ?? 0);
                $amount = round(($ibTotal * $rate) / 100, 4);

                if ($amount > 0 && $var->status == 'Active' && ($var->ib_status ?? 'Active') == 'Active') {
                    $insert = new IbIncomeModel;
                    $insert->staking_id = $value->id;
                    $insert->memberid = $sponsorid;
                    $insert->level = $i;
                    $insert->level_id = $memberid;
                    $insert->name = getName($memberid);
                    $insert->package = $package;
                    $insert->ib_pool = $ibTotal;
                    $insert->rate = $rate;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->save();

                    $wallet = (float) $var->wallet;
                    $var->wallet = $wallet + $amount;
                    $var->save();

                    walletTransfer($sponsorid, $amount, 'debit', $wallet, 'IB Income', 'Level '.$i.' IB Income Amount Added into wallet.');
                }

                $sponsorid = $var->sponsorid;
            }

            $value->ib_status = 1;
            $value->save();
        }
    }
}
