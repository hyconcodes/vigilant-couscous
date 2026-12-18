<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdminSubscriberExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $filename = 'praxcamp-subscribers-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['Email', 'Name', 'Source', 'Subscribed at']);

            NewsletterSubscriber::query()
                ->active()
                ->orderBy('email')
                ->chunk(500, function ($subscribers) use ($output): void {
                    foreach ($subscribers as $subscriber) {
                        fputcsv($output, [
                            $subscriber->email,
                            $subscriber->name,
                            $subscriber->source,
                            $subscriber->subscribed_at?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
