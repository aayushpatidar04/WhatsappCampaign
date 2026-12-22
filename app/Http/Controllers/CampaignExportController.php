<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ScopesRecords;
use App\Models\Campaign;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignExportController extends Controller
{
    use ScopesRecords;

    public function exportCsv(Campaign $campaign)
    {
        $campaign = $this->visibleCampaign($campaign);
        $campaign->load('messages');

        $filename = 'campaign_' . $campaign->id . '_' . $campaign->name . '_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        $response = new StreamedResponse(function () use ($campaign) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Campaign Summary Header
            fputcsv($handle, ['CAMPAIGN ANALYTICS REPORT']);
            fputcsv($handle, []);
            fputcsv($handle, ['Campaign Name', $campaign->name]);
            fputcsv($handle, ['Description', $campaign->description ?? 'N/A']);
            fputcsv($handle, ['Template', $campaign->template->name ?? $campaign->template_name]);
            fputcsv($handle, ['Language', $campaign->language_code]);
            fputcsv($handle, ['Status', ucfirst($campaign->status)]);
            fputcsv($handle, ['Created At', $campaign->created_at->format('Y-m-d H:i:s')]);
            fputcsv($handle, ['Started At', $campaign->started_at ? $campaign->started_at->format('Y-m-d H:i:s') : 'N/A']);
            fputcsv($handle, ['Completed At', $campaign->completed_at ? $campaign->completed_at->format('Y-m-d H:i:s') : 'N/A']);
            fputcsv($handle, []);

            // Stats Summary
            fputcsv($handle, ['SUMMARY STATISTICS']);
            fputcsv($handle, []);
            fputcsv($handle, ['Metric', 'Count', 'Percentage']);
            $total = $campaign->messages()->count();
            $sent = $campaign->messages()->where('status', 'sent')->count();
            $delivered = $campaign->messages()->where('status', 'delivered')->count();
            $read = $campaign->messages()->where('status', 'read')->count();
            $failed = $campaign->messages()->where('status', 'failed')->count();
            $pending = $campaign->pendingMessages()->count();
            $sentDeliveredRead = $sent + $delivered + $read;
            fputcsv($handle, ['Total Numbers', $total, '100%']);
            fputcsv($handle, ['Sent', $sent, $this->safePercent($sentDeliveredRead, $total)]);
            fputcsv($handle, ['Delivered', $delivered, $this->safePercent($delivered + $read, $sentDeliveredRead)]);
            fputcsv($handle, ['Read', $read, $this->safePercent($read, $delivered + $read)]);
            fputcsv($handle, ['Failed', $failed, $this->safePercent($failed, $total)]);
            fputcsv($handle, ['Pending', $pending, $this->safePercent($pending, $total)]);
            fputcsv($handle, []);

            // Failure Breakdown
            $failureBreakdown = $campaign->messages()
                ->where('status', 'failed')
                ->selectRaw('failure_reason, COUNT(*) as count')
                ->groupBy('failure_reason')
                ->pluck('count', 'failure_reason')
                ->toArray();

            if (!empty($failureBreakdown)) {
                fputcsv($handle, ['FAILURE BREAKDOWN']);
                fputcsv($handle, []);
                fputcsv($handle, ['Failure Reason', 'Count', 'Percentage of Failures']);
                foreach ($failureBreakdown as $reason => $count) {
                    fputcsv($handle, [
                        $reason,
                        $count,
                        $this->safePercent($count, $failed)
                    ]);
                }
                fputcsv($handle, []);
            }

            // Delivery Rates
            fputcsv($handle, ['DELIVERY RATES']);
            fputcsv($handle, []);
            fputcsv($handle, ['Rate Type', 'Percentage']);
            fputcsv($handle, [
                'Delivery Rate (Delivered / Sent)',
                $this->safePercent($delivered + $read, $sentDeliveredRead)
            ]);
            fputcsv($handle, [
                'Read Rate (Read / Delivered)',
                $this->safePercent($read, $delivered + $read)
            ]);
            fputcsv($handle, [
                'Overall Success Rate (Delivered / Total)',
                $this->safePercent($delivered + $read, $total)
            ]);
            fputcsv($handle, []);

            // Individual Messages Detail
            fputcsv($handle, ['INDIVIDUAL MESSAGE DETAILS']);
            fputcsv($handle, []);
            fputcsv($handle, [
                'Phone Number',
                'Status',
                'WhatsApp Message ID',
                'Error Message',
                'Error Code',
                'Failure Reason',
                'Sent At',
                'Delivered At',
                'Read At',
                'Failed At'
            ]);

            foreach ($campaign->messages as $message) {
                fputcsv($handle, [
                    $message->phone_number,
                    ucfirst($message->status),
                    $message->whatsapp_message_id ?? 'N/A',
                    $message->error_message ?? 'N/A',
                    $message->error_code ?? 'N/A',
                    $message->failure_reason ?? 'N/A',
                    $message->sent_at ? $message->sent_at->format('Y-m-d H:i:s') : 'N/A',
                    $message->delivered_at ? $message->delivered_at->format('Y-m-d H:i:s') : 'N/A',
                    $message->read_at ? $message->read_at->format('Y-m-d H:i:s') : 'N/A',
                    $message->failed_at ? $message->failed_at->format('Y-m-d H:i:s') : 'N/A',
                ]);
            }

            fclose($handle);
        }, 200, $headers);

        return $response;
    }

    public function exportJson(Campaign $campaign)
    {
        $campaign = $this->visibleCampaign($campaign);
        $campaign->load('messages');

        $filename = 'campaign_' . $campaign->id . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $campaign->name) . '_' . now()->format('Y-m-d_H-i-s') . '.json';

        $total = $campaign->messages()->count();
            $sent = $campaign->messages()->where('status', 'sent')->count();
            $delivered = $campaign->messages()->where('status', 'delivered')->count();
            $read = $campaign->messages()->where('status', 'read')->count();
            $failed = $campaign->messages()->where('status', 'failed')->count();
            $sentDeliveredRead = $sent + $delivered + $read;

            $data = [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'template_name' => $campaign->template_name,
                'language_code' => $campaign->language_code,
                'status' => $campaign->status,
                'total_numbers' => $total,
                'sent_count' => $sent,
                'delivered_count' => $delivered,
                'read_count' => $read,
                'failed_count' => $failed,
                'created_at' => $campaign->created_at->toDateTimeString(),
                'started_at' => $campaign->started_at?->toDateTimeString(),
                'completed_at' => $campaign->completed_at?->toDateTimeString(),
            ],
            'summary' => [
                'delivery_rate' => $this->safePercentNumeric($delivered, $sentDeliveredRead),
                'read_rate' => $this->safePercentNumeric($read, $delivered + $read),
                'success_rate' => $this->safePercentNumeric($delivered + $read, $total),
            ],
            'failure_breakdown' => $campaign->messages()
                ->where('status', 'failed')
                ->selectRaw('failure_reason, COUNT(*) as count')
                ->groupBy('failure_reason')
                ->pluck('count', 'failure_reason')
                ->toArray(),
            'messages' => $campaign->messages->map(function ($msg) {
                return [
                    'phone_number' => $msg->phone_number,
                    'status' => $msg->status,
                    'whatsapp_message_id' => $msg->whatsapp_message_id,
                    'error_message' => $msg->error_message,
                    'error_code' => $msg->error_code,
                    'failure_reason' => $msg->failure_reason,
                    'sent_at' => $msg->sent_at?->toDateTimeString(),
                    'delivered_at' => $msg->delivered_at?->toDateTimeString(),
                    'read_at' => $msg->read_at?->toDateTimeString(),
                    'failed_at' => $msg->failed_at?->toDateTimeString(),
                ];
            })->toArray(),
            'exported_at' => now()->toDateTimeString(),
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     * Format a percentage safely, returning '0%' when the denominator is zero.
     */
    protected function safePercent(float $numerator, float $denominator): string
    {
        return $denominator > 0 ? round(($numerator / $denominator) * 100, 2) . '%' : '0%';
    }

    /**
     * Format a percentage as a number safely, returning 0 when the denominator is zero.
     */
    protected function safePercentNumeric(float $numerator, float $denominator): float
    {
        return $denominator > 0 ? round(($numerator / $denominator) * 100, 2) : 0;
    }
}