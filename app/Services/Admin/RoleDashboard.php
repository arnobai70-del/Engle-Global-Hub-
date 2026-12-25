<?php

namespace App\Services\Admin;

use App\Models\Agent;
use App\Models\Appointment;
use App\Models\BillingDocument;
use App\Models\ContentEntry;
use App\Models\FlightEnquiry;
use App\Models\ForumPost;
use App\Models\MessageDelivery;
use App\Models\OnlinePayment;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\Review;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Models\StudentEnquiry;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Backup\BackupCenter;
use App\Services\Billing\InvoiceBalance;
use App\Services\Billing\Money;
use App\Services\Billing\OfficeDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The first page after login, one for each staff role. A figure appears only
 * when the person may open the list behind it, and it is counted with that
 * list's own query.
 */
class RoleDashboard
{
    /**
     * Role => what the page shows. "numbers" and "lists" are keys of COUNTERS or
     * WorkQueues::QUEUES, "actions" are keys of AdminMenu actions.
     *
     * @var array<string, array{title: string, intro: string, numbers: list<string>, lists: list<string>, actions: list<string>, money?: bool, health?: bool}>
     */
    private const ROLES = [
        'super-admin' => [
            'title' => 'Overview of everything', 'intro' => 'Approvals and alerts first, then the numbers of the whole business.',
            'numbers' => ['content-approval', 'refund-approval', 'agent-pending', 'payment-verify', 'dues-overdue', 'service-new', 'student-new', 'flight-new', 'application-active', 'review-pending', 'users'],
            'lists' => ['content-approval', 'refund-approval'], 'actions' => ['invoice', 'tour-package', 'offer', 'user'], 'money' => true, 'health' => true,
        ],
        'admin' => [
            'title' => 'Daily operations', 'intro' => 'New requests and today\'s work.',
            'numbers' => ['service-new', 'student-new', 'flight-new', 'appointment-today', 'application-documents', 'payment-verify', 'refund-approval', 'dues-overdue', 'agent-pending', 'review-pending', 'content-draft', 'application-active'],
            'lists' => ['service-new', 'appointment-today'], 'actions' => ['invoice', 'quotation', 'tour-package', 'offer', 'student'], 'money' => true,
        ],
        'finance' => [
            'title' => 'Finance', 'intro' => 'Money to check, money to collect and money to give back.',
            'numbers' => ['payment-verify', 'online-review', 'dues-overdue', 'dues-all', 'refund-approval', 'refund-pay', 'quotation-accepted', 'payment-month'],
            'lists' => ['payment-verify', 'dues-overdue'], 'actions' => ['invoice', 'quotation', 'verify', 'overdue'], 'money' => true,
        ],
        'admission-consultant' => [
            'title' => 'My students', 'intro' => 'Only the applications assigned to you, and enquiries to follow up.',
            'numbers' => ['application-active', 'application-follow-up', 'application-documents', 'student-mine', 'student-follow-up', 'student-new', 'appointment-today', 'appointment-requested'],
            'lists' => ['student-follow-up', 'appointment-today'], 'actions' => ['quotation', 'invoice'],
        ],
        'visa-officer' => [
            'title' => 'Documents and visas', 'intro' => 'Only the applications assigned to you.',
            'numbers' => ['application-documents', 'application-active', 'application-follow-up', 'appointment-today'],
            'lists' => ['application-documents', 'application-follow-up'], 'actions' => [],
        ],
        'crm-staff' => [
            'title' => 'Enquiries and follow-ups', 'intro' => 'Answer new requests first, then the follow-ups that are due.',
            'numbers' => ['service-new', 'service-mine', 'student-new', 'student-mine', 'student-follow-up', 'appointment-requested', 'appointment-today', 'forum-pending'],
            'lists' => ['service-new', 'student-follow-up'], 'actions' => ['quotation', 'invoice', 'tour-package'],
        ],
        'content-editor' => [
            'title' => 'Website content', 'intro' => 'Drafts to finish and content waiting for work.',
            'numbers' => ['content-draft', 'content-changes', 'package-draft', 'offer-draft', 'review-pending', 'forum-pending'],
            'lists' => ['content-changes', 'content-draft'], 'actions' => ['section', 'faq', 'article', 'tour-package', 'destination', 'photo'],
        ],
        'seo-manager' => [
            'title' => 'Search engines', 'intro' => 'Published pages that still need a search description.',
            'numbers' => ['content-seo', 'package-seo', 'content-draft'],
            'lists' => ['content-seo', 'package-seo'], 'actions' => [],
        ],
    ];

    /**
     * Figures whose list page has its own filter: [label, route, parameters].
     *
     * @var array<string, array{0: string, 1: string, 2: array<string, string>}>
     */
    private const COUNTERS = [
        'content-approval' => ['Waiting for owner review', 'admin.content.approvals', ['review' => 'needs_owner_review']],
        'refund-approval' => ['Refunds to approve', 'admin.refunds.index', ['status' => PaymentRefund::REQUESTED]],
        'refund-pay' => ['Refunds to pay', 'admin.refunds.index', ['status' => PaymentRefund::APPROVED]],
        'agent-pending' => ['Agents awaiting approval', 'admin.agents.index', ['status' => Agent::STATUS_PENDING]],
        'payment-verify' => ['Payments to verify', 'admin.payments.index', ['status' => PaymentRecord::STATUS_PENDING]],
        'online-review' => ['Online payments to look at', 'admin.online-payments.index', ['status' => OnlinePayment::REVIEW]],
        'dues-overdue' => ['Overdue invoices', 'admin.dues.index', ['period' => 'overdue']],
        'dues-all' => ['Unpaid invoices', 'admin.dues.index', []],
        'quotation-accepted' => ['Accepted quotations', 'admin.billing.index', ['type' => 'quotations', 'status' => BillingDocument::ACCEPTED]],
        'review-pending' => ['Reviews to check', 'admin.reviews.index', []],
        'forum-pending' => ['Forum posts to check', 'admin.forums.index', []],
        'users' => ['Registered users', 'admin.users.index', []],
    ];

    public function __construct(private AdminAccess $access, private WorkQueues $queues, private AdminMenu $menu, private LaunchChecklist $checklist, private BackupCenter $backups) {}

    /**
     * The role whose dashboard is shown: the one the person chose, or their widest one.
     */
    public static function activeRole(User $user, ?string $chosen): string
    {
        $roles = $user->backOfficeRoles();

        return in_array($chosen, $roles, true) ? $chosen : $roles[0];
    }

    /** @return array<string, mixed> */
    public function build(User $user, string $role): array
    {
        $page = self::ROLES[$role];

        return [
            'role' => $role,
            'title' => __($page['title']),
            'intro' => __($page['intro']),
            'numbers' => array_values(array_filter(array_map(fn (string $key): ?array => $this->number($key, $user), $page['numbers']))),
            'lists' => array_values(array_filter(array_map(fn (string $key): ?array => $this->rows($key, $user), $page['lists']))),
            'actions' => $this->menu->actions($user, $page['actions']),
            'money' => ($page['money'] ?? false) ? $this->money($user) : [],
            'health' => ($page['health'] ?? false) ? $this->health($user) : [],
        ];
    }

    /** @return list<string> every text, for the translation test */
    public static function labels(): array
    {
        return [
            ...collect(self::ROLES)->flatMap(fn (array $page): array => [$page['title'], $page['intro']])->all(),
            ...array_column(self::COUNTERS, 0), ...array_column(WorkQueues::QUEUES, 0),
        ];
    }

    /** @return array{key: string, label: string, value: int, url: string}|null */
    private function number(string $key, User $user): ?array
    {
        [$label, $route, $parameters] = $this->target($key);

        return $this->access->allows($user, $route)
            ? ['key' => $key, 'label' => __($label), 'value' => $this->query($key, $user)->count(), 'url' => route($route, $parameters)]
            : null;
    }

    /** @return array{label: string, url: string, rows: list<array{title: string, note: string, url: string}>}|null */
    private function rows(string $key, User $user): ?array
    {
        [$label, $route, $parameters] = $this->target($key);
        if (! $this->access->allows($user, $route)) {
            return null;
        }
        $query = $this->query($key, $user);
        $query = match ($key) {
            'dues-overdue' => $query->orderBy('due_date')->orderBy('id'),
            'student-follow-up', 'application-follow-up' => $query->orderBy('follow_up_at')->orderBy('id'),
            'appointment-today' => $query->orderBy('scheduled_at'),
            default => $query->latest('id'),
        };

        return ['label' => __($label), 'url' => route($route, $parameters), 'rows' => $query->limit(5)->get()->map(fn (Model $row): array => $this->row($row, $user))->all()];
    }

    /** @return array{0: string, 1: string, 2: array<string, string>} */
    private function target(string $key): array
    {
        return self::COUNTERS[$key] ?? [...WorkQueues::QUEUES[$key], ['queue' => $key]];
    }

    /** @return Builder<*> */
    private function query(string $key, User $user): Builder
    {
        return match ($key) {
            'content-approval' => ContentEntry::query()->where('status', '!=', ContentEntry::STATUS_PUBLISHED)->where('review_status', 'needs_owner_review'),
            'refund-approval' => PaymentRefund::query()->visibleToStaff($user)->where('status', PaymentRefund::REQUESTED),
            'refund-pay' => PaymentRefund::query()->visibleToStaff($user)->where('status', PaymentRefund::APPROVED),
            'agent-pending' => Agent::query()->where('status', Agent::STATUS_PENDING),
            'payment-verify' => PaymentRecord::query()->visibleToStaff($user)->where('status', PaymentRecord::STATUS_PENDING),
            'online-review' => OnlinePayment::query()->whereIn('invoice_id', BillingDocument::query()->visibleToStaff($user)->select('id'))->where('status', OnlinePayment::REVIEW),
            'dues-overdue' => BillingDocument::query()->withDue()->visibleToStaff($user)->whereDate('due_date', '<', OfficeDate::today()),
            'dues-all' => BillingDocument::query()->withDue()->visibleToStaff($user),
            'quotation-accepted' => BillingDocument::query()->where('type', BillingDocument::QUOTATION)->visibleToStaff($user)->where('status', BillingDocument::ACCEPTED),
            'review-pending' => Review::query()->where('status', Review::STATUS_PENDING),
            'forum-pending' => ForumPost::query()->where('status', ForumPost::STATUS_PENDING),
            'users' => User::query(),
            default => $this->queues->query($key, $user),
        };
    }

    /** @return array{title: string, note: string, url: string} */
    private function row(Model $row, User $user): array
    {
        [$title, $note, $url] = match (true) {
            $row instanceof StudentEnquiry => [$row->full_name, $row->follow_up_at === null ? $row->reference : __('Follow up').' '.OfficeDate::typed($row->follow_up_at), route('admin.student-enquiries.show', $row)],
            $row instanceof ServiceEnquiry => [$row->full_name, $row->service->label().' · '.OfficeDate::time($row->created_at), route('admin.service-enquiries.show', $row)],
            $row instanceof FlightEnquiry => [$row->contact_name, $row->origin.' → '.$row->destination, route('admin.flight-enquiries.show', $row)],
            $row instanceof StudentApplication => [trim($row->student->first_name.' '.$row->student->last_name), $row->reference.' · '.$row->status->label(), route('admin.student-applications.show', $row)],
            $row instanceof Appointment => [$row->application !== null ? trim($row->application->student->first_name.' '.$row->application->student->last_name) : ($row->enquiry?->full_name ?? '—'), OfficeDate::typed($row->scheduled_at).' · '.$row->statusLabel(), route('admin.appointments.index', ['queue' => 'appointment-today'])],
            $row instanceof PaymentRecord => [Money::format($row->amount, $row->currency), $row->payableLabel(), route('admin.payments.show', $row)],
            $row instanceof PaymentRefund => [Money::format($row->amount, $row->currency), $row->reference.' · '.$row->reason, route('admin.refunds.show', $row)],
            $row instanceof BillingDocument => [$row->customer_name, $row->displayNumber().' · '.Money::format($row->balance()->due, $row->currency).' · '.__('due').' '.$row->due_date?->format('j M Y'), route('admin.billing.show', $row)],
            $row instanceof ContentEntry => [$row->title, $row->type->label(), $this->contentUrl($row, $user)],
            $row instanceof TourPackage => [$row->title, $row->destination, $this->access->allows($user, 'admin.tour-packages.edit') ? route('admin.tour-packages.edit', $row) : route('admin.tour-packages.preview', $row)],
        };

        return ['title' => (string) $title, 'note' => (string) $note, 'url' => $url];
    }

    private function contentUrl(ContentEntry $entry, User $user): string
    {
        return $this->access->allows($user, 'admin.content.edit') ? route('admin.content.edit', $entry) : ($entry->publicUrl() ?? route('admin.content.index', ['search' => $entry->slug]));
    }

    /** @return list<array{label: string, value: string, url: string}> real sums, one line for each currency */
    private function money(User $user): array
    {
        $lines = [];
        if ($this->access->allows($user, 'admin.payments.index')) {
            $received = $this->queues->query('payment-month', $user)->toBase()->select('currency')->selectRaw('SUM(ROUND(amount * 100)) AS minor')->groupBy('currency')->orderBy('currency')->get();
            foreach ($received as $row) {
                $lines[] = ['label' => __('Received this month'), 'value' => Money::format(Money::fromMinor($row->minor), $row->currency), 'url' => route('admin.payments.index', ['queue' => 'payment-month'])];
            }
        }
        if ($this->access->allows($user, 'admin.dues.index')) {
            $due = BillingDocument::query()->withDue()->visibleToStaff($user)->select('currency')->selectRaw('SUM('.InvoiceBalance::DUE_SQL.') AS due_minor')->groupBy('currency')->orderBy('currency')->toBase()->get();
            foreach ($due as $row) {
                $lines[] = ['label' => __('Still to collect'), 'value' => Money::format(Money::fromMinor($row->due_minor), $row->currency), 'url' => route('admin.dues.index')];
            }
        }

        return $lines;
    }

    /** @return list<array{label: string, detail: string, ok: bool, url: string}> */
    private function health(User $user): array
    {
        $counts = $this->checklist->counts();
        $backup = $this->backups->lastSuccess();
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $failedMessages = MessageDelivery::query()->where('status', MessageDelivery::FAILED)->where('created_at', '>', now()->subDays(7))->count();
        $items = [
            ['admin.launch-checklist', __('Website launch checklist'), __(':red to fix, :amber to fill in', ['red' => $counts['red'], 'amber' => $counts['amber']]), $counts['red'] === 0],
            ['admin.backups.index', __('Last backup'), $backup === null ? __('No backup yet') : OfficeDate::time($backup->finished_at), $this->backups->isFresh($backup)],
            ['admin.system-logs.index', __('Failed background jobs'), (string) $failedJobs, $failedJobs === 0],
            ['admin.messages.log', __('SMS and WhatsApp not sent, last 7 days'), (string) $failedMessages, $failedMessages === 0],
        ];

        return array_values(array_map(
            fn (array $item): array => ['label' => $item[1], 'detail' => $item[2], 'ok' => $item[3], 'url' => route($item[0])],
            array_filter($items, fn (array $item): bool => $this->access->allows($user, $item[0])),
        ));
    }
}
