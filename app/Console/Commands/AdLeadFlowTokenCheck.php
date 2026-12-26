<?php
namespace App\Console\Commands;

use App\Models\MetaConnection;
use App\Models\NotificationLog;
use Illuminate\Console\Command;

class AdLeadFlowTokenCheck extends Command
{
    protected $signature = 'adleadflow:token-check';
    protected $description = 'Alert owners whose Facebook login token expires within 7 days (once per day per business).';

    public function handle(): int
    {
        $count = 0;
        MetaConnection::with('business')->where('status', 'connected')
            ->whereNotNull('token_expires_at')
            ->where('token_expires_at', '<=', now()->addDays(7))
            ->each(function ($conn) use (&$count) {
                $business = $conn->business;
                if (!$business) return;
                $already = NotificationLog::where('business_id', $business->id)
                    ->where('message', 'like', 'Facebook login expire%')
                    ->whereDate('created_at', today())->exists();
                if ($already) return;
                $to = preg_replace('/\D/', '', $business->whatsapp_number);
                if (strlen($to) === 10) $to = '91' . $to;
                NotificationLog::create([
                    'business_id' => $business->id, 'channel' => 'whatsapp', 'to_number' => $to,
                    'message' => 'Facebook login expire hone wala hai (' . $conn->token_expires_at->format('d M') . '). '
                        . 'AdLeadFlow me Connect Facebook se dobara login karo, warna ads band ho sakte hain.',
                    'status' => 'simulated', 'delivery_status' => 'simulated', 'wa_link' => 'https://wa.me/' . $to,
                ]);
                $count++;
                $this->info("Token expiry alert: {$business->name} expires {$conn->token_expires_at}");
            });
        $this->info("Token expiry alerts sent: {$count}");
        return self::SUCCESS;
    }
}
