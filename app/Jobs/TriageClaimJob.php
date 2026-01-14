<?php
namespace App\Jobs;

use App\Models\WarrantyClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TriageClaimJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public WarrantyClaim $claim) {}

    public function handle()
    {
        $redFlags = $this->hasRedFlags($this->claim);

        if ($this->claim->warranty->isActive() && !$redFlags) {
            $this->claim->update(['status' => 'approved']);
            \App\Services\RMAService::issueRMA($this->claim);
        } else {
            $this->claim->update(['status' => 'triage_pending']);
            $agentEmail = getWebConfig(name: 'warranty_agent_email')['value'] ?? 'agent@yourapp.com';
            // Send event or mail directly
            event(new \App\Events\ClaimForReviewEvent($this->claim, $agentEmail));
        }
    }

    private function hasRedFlags(WarrantyClaim $claim): bool
    {
        // Same logic...
    }
}