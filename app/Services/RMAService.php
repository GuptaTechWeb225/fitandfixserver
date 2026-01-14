<?php
namespace App\Services;

use App\Models\WarrantyClaim;
use App\Notifications\RMAIssued;  
use Illuminate\Support\Str;
use App\Models\Branch;

class RMAService
{
    public static function issueRMA(WarrantyClaim $claim)
    {
        $claim->update([
            'status' => 'rma_issued',
            'rma_number' => 'RMA-' . Str::upper(Str::random(8)),
            'rma_deadline' => now()->addDays(14),
        ]);

        $instructions = self::generateInstructions($claim);

        $claim->warranty->user->notify(new RMAIssued($claim, $instructions));
    }

    private static function generateInstructions(WarrantyClaim $claim): string
    {
        $branch = $claim->branch ?? Branch::first();
        return "Return to {$branch->name}. Pack securely. Deadline: {$claim->rma_deadline}.";
    }
}