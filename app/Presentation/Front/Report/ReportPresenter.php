<?php

declare(strict_types=1);

namespace App\Presentation\Front\Report;

use App\Model\ClientFacade;
use App\Model\ReportFacade;
use App\Model\UserSettingFacade;
use App\Model\WorkFacade;
use Nette;
use App\Presentation\Accessory\RequireLoggedUser;
use Nette\Application\UI\Form;

final class ReportPresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;

    public function __construct(
        private ReportFacade $reportFacade,
        private WorkFacade $workFacade,
        private ClientFacade $clientFacade,
        private UserSettingFacade $userSettingFacade,
    ) {
    }

    public function renderDefault(): void
    {
        $this->template->active = 'reports';
        $this->template->invoices = $this->reportFacade->getAllByUser($this->getUser()->getId());
    }

    // Add this inside ReportPresenter class:

    public function renderView(int $id): void
    {
        $this->template->active = 'reports';

        $invoice = $this->reportFacade->get($id);

        // SECURITY CHECK: Ensure the invoice belongs to the logged-in user
        if (!$invoice || $invoice->user_id !== $this->getUser()->getId()) {
            $this->error('Invoice not found or access denied');
        }

        $this->template->invoice = $invoice;

        // Fetch the specific logs that fall under this report's timeframe
        $logs = $this->workFacade->getLogsForReport(
            $this->getUser()->getId(),
            $invoice->client_id,
            $invoice->start_date->format('Y-m-d'),
            $invoice->end_date->format('Y-m-d')
        );

        $this->template->logs = $logs;
    }

    public function renderCreate(): void
    {
        $this->template->active = 'reports';
        $userId = $this->getUser()->getId();

        $this->template->userSettings = $this->userSettingFacade->getByUserId($userId);

        // Default preview empty state
        if (!isset($this->template->previewData)) {
            $this->template->previewData = null;
        }
    }

    /**
     * AJAX Signal to calculate the preview without reloading the page.
     */
    public function handleCalculatePreview(?int $clientId, ?string $startDate, ?string $endDate, bool $useFixed = false): void
    {
        if (!$clientId || !$startDate || !$endDate) {
            $this->template->previewData = null;
            $this->redrawControl('previewSnippet');
            return;
        }

        $userId = $this->getUser()->getId();
        $settings = $this->userSettingFacade->getByUserId($userId);
        $logs = $this->workFacade->getLogsForReport($userId, $clientId, $startDate, $endDate);

        // Calculate total hours
        $totalMinutes = 0;
        foreach ($logs as $log) {
            $diff = $log->start_time->diff($log->end_time);
            $totalMinutes += ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
        }
        $totalHours = $totalMinutes / 60;

        // Determine Pricing
        $hourlyRate = 0.00;
        $totalAmount = 0.00;

        if ($useFixed && $settings && $settings->has_fixed_payment) {
            $totalAmount = (float) $settings->fixed_payment;
            $hourlyRate = $totalHours > 0 ? ($totalAmount / $totalHours) : 0;
        } else {
            $hourlyRate = $settings ? (float) $settings->hourly_rate : 0.00;
            $totalAmount = $totalHours * $hourlyRate;
        }

        $this->template->previewData = [
            'logs' => $logs,
            'totalHours' => round($totalHours, 2),
            'hourlyRate' => round($hourlyRate, 2),
            'totalAmount' => round($totalAmount, 2),
            'client' => $this->clientFacade->get($clientId)
        ];

        $this->redrawControl('previewSnippet');
    }

    protected function createComponentReportForm(): Form
    {
        $form = new Form;
        $userId = $this->getUser()->getId();

        $clients = $this->clientFacade->getAllByUser($userId)->fetchPairs('id', 'name');

        $form->addSelect('client_id', 'Client', $clients)
            ->setPrompt('Select a client...')
            ->setRequired('Please select a client.');

        $form->addText('start_date', 'Start Date')
            ->setRequired('Start date is required.');

        $form->addText('end_date', 'End Date')
            ->setRequired('End date is required.');

        // Only add fixed payment checkbox if user settings allow it
        $settings = $this->userSettingFacade->getByUserId($userId);
        if ($settings && $settings->has_fixed_payment) {
            $form->addCheckbox('use_fixed_payment', 'Use Fixed Payment (' . number_format((float) $settings->fixed_payment, 2) . ')');
        }

        $form->addSubmit('generate', 'Create Invoice');

        $form->onSuccess[] = function (Form $form, array $data) use ($userId, $settings): void {
            // Recalculate server-side for security before saving
            $logs = $this->workFacade->getLogsForReport($userId, $data['client_id'], $data['start_date'], $data['end_date']);

            $totalMinutes = 0;
            foreach ($logs as $log) {
                $diff = $log->start_time->diff($log->end_time);
                $totalMinutes += ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
            }
            $totalHours = $totalMinutes / 60;

            if ($totalHours <= 0) {
                $this->flashMessage('No work logged for this period.', 'error');
                $this->redirect('this');
            }

            $useFixed = isset($data['use_fixed_payment']) && $data['use_fixed_payment'];

            if ($useFixed && $settings && $settings->has_fixed_payment) {
                $totalAmount = (float) $settings->fixed_payment;
                $hourlyRate = $totalAmount / $totalHours;
            } else {
                $hourlyRate = $settings ? (float) $settings->hourly_rate : 0.00;
                $totalAmount = $totalHours * $hourlyRate;
            }

            $invoiceData = [
                'user_id' => $userId,
                'client_id' => $data['client_id'],
                'invoice_number' => $this->reportFacade->generateInvoiceNumber($userId),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'total_hours' => $totalHours,
                'hourly_rate' => $hourlyRate,
                'total_amount' => $totalAmount,
                'is_fixed_payment' => $useFixed
            ];

            $invoice = $this->reportFacade->add($invoiceData);
            $this->flashMessage('Invoice created successfully.', 'success');

            // Redirect straight to download
            $this->redirect('download', $invoice->id);
        };

        return $form;
    }

    public function actionDownload(int $id): void
    {
        $invoice = $this->reportFacade->get($id);
        if (!$invoice || $invoice->user_id !== $this->getUser()->getId()) {
            $this->error('Invoice not found');
        }

        // REQUIRES: composer require mpdf/mpdf
        if (class_exists('\Mpdf\Mpdf')) {
            $mpdf = new \Mpdf\Mpdf();

            // Basic HTML template for the PDF. You can expand this heavily.
            $html = "
                <h1>INVOICE {$invoice->invoice_number}</h1>
                <p><strong>Date:</strong> {$invoice->created_at->format('Y-m-d')}</p>
                <p><strong>Period:</strong> {$invoice->start_date->format('Y-m-d')} to {$invoice->end_date->format('Y-m-d')}</p>
                <hr>
                <p><strong>Client:</strong> {$invoice->ref('client', 'client_id')->name}</p>
                <p><strong>Total Hours:</strong> {$invoice->total_hours}h</p>
                <p><strong>Hourly Rate:</strong> $" . number_format((float) $invoice->hourly_rate, 2) . "</p>
                <h3><strong>TOTAL DUE: $" . number_format((float) $invoice->total_amount, 2) . "</strong></h3>
            ";

            $mpdf->WriteHTML($html);
            $mpdf->Output("Invoice_{$invoice->invoice_number}.pdf", \Mpdf\Output\Destination::DOWNLOAD);
            $this->terminate();
        } else {
            $this->flashMessage('PDF generation library not installed. Please contact admin.', 'error');
            $this->redirect('default');
        }
    }

    public function handleDelete(int $id): void
    {
        $invoice = $this->reportFacade->get($id);
        if ($invoice && $invoice->user_id === $this->getUser()->getId()) {
            $this->reportFacade->delete($id);
            $this->flashMessage('Report deleted.', 'success');
        }
        $this->redirect('this');
    }
}