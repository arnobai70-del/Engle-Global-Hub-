<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessService;
use App\Http\Controllers\Controller;
use App\Models\BillingDocument;
use App\Services\Billing\InvoiceBalance;
use App\Services\Billing\Money;
use App\Services\Billing\OfficeDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Who owes money, how much and how late.
 */
class DuesController extends Controller
{
    /** @var array<string, string> */
    public const PERIODS = [
        'overdue' => 'Overdue', 'late30' => 'More than 30 days late', 'week' => 'Due in the next 7 days', 'undated' => 'No due date',
    ];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.dues.index', [
            'invoices' => $this->query($request, $filters)->withBalance()->with('source')
                ->orderByRaw('due_date IS NULL')->orderBy('due_date')->orderBy('id')->paginate(25)->withQueryString(),
            'totals' => $this->query($request, $filters)->select('currency')->selectRaw('COUNT(*) AS invoices, SUM('.InvoiceBalance::DUE_SQL.') AS due_minor')
                ->groupBy('currency')->orderBy('currency')->toBase()->get()
                ->map(fn (object $row): array => ['amount' => Money::format(Money::fromMinor($row->due_minor), $row->currency), 'count' => (int) $row->invoices])->all(),
            'filters' => $filters,
            'services' => BusinessService::cases(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->query($request, $this->filters($request))->withBalance()->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [__('Invoice'), __('Customer'), __('Phone'), __('Email'), __('Service'), __('Due date'), __('Days late'), __('Currency'), __('Total'), __('Paid'), __('Refunded'), __('Due')], escape: '');
            foreach ($query->lazy(200) as $invoice) {
                $balance = $invoice->balance();
                fputcsv($file, array_map($this->safeCell(...), [
                    $invoice->number, $invoice->customer_name, $invoice->customer_phone, $invoice->customer_email,
                    $invoice->service ? __($invoice->service->label()) : '', $invoice->due_date?->toDateString(), $invoice->daysLate(),
                    $invoice->currency, $balance->total, $balance->paid, $balance->refunded, $balance->due,
                ]), escape: '');
            }
            fclose($file);
        }, 'dues-'.OfficeDate::today().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** @return array{period: string, service: string, search: string} */
    private function filters(Request $request): array
    {
        return [
            'period' => array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : '',
            'service' => BusinessService::tryFrom((string) $request->query('service', ''))?->value ?? '',
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * @param  array{period: string, service: string, search: string}  $filters
     * @return Builder<BillingDocument>
     */
    private function query(Request $request, array $filters): Builder
    {
        return BillingDocument::query()->withDue()->visibleToStaff($request->user())
            ->when($filters['service'] !== '', fn ($query) => $query->where('service', $filters['service']))
            ->when($filters['search'] !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('number', 'like', '%'.$filters['search'].'%')
                ->orWhere('customer_name', 'like', '%'.$filters['search'].'%')
                ->orWhere('customer_phone', 'like', '%'.$filters['search'].'%')
                ->orWhere('customer_email', 'like', '%'.$filters['search'].'%')))
            ->when($filters['period'] !== '', fn ($query) => match ($filters['period']) {
                'overdue' => $query->whereDate('due_date', '<', OfficeDate::today()),
                'late30' => $query->whereDate('due_date', '<', OfficeDate::inDays(-30)),
                'week' => $query->whereDate('due_date', '>=', OfficeDate::today())->whereDate('due_date', '<=', OfficeDate::inDays(7)),
                'undated' => $query->whereNull('due_date'),
            });
    }

    /** Text a customer typed must not run as a formula when the file is opened in Excel. */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 && ! is_numeric($value) ? "'".$value : $value;
    }
}
