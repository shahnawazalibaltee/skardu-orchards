<?php

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_subscribers_csv')
                ->label('Export Subscribers CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function () {
                    $filename = 'skardu-orchards-newsletter-' . now()->format('Y-m-d') . '.csv';
                    $subscribers = NewsletterSubscriber::query()->latest('subscribed_at')->get();

                    return response()->streamDownload(function () use ($subscribers) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['Email', 'Active', 'Subscribed At']);
                        foreach ($subscribers as $sub) {
                            fputcsv($out, [
                                $sub->email,
                                $sub->is_active ? 'Yes' : 'No',
                                $sub->subscribed_at?->format('Y-m-d H:i'),
                            ]);
                        }
                        fclose($out);
                    }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
            CreateAction::make(),
        ];
    }
}
