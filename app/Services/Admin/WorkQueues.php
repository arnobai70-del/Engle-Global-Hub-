<?php

namespace App\Services\Admin;

use App\Models\Appointment;
use App\Models\ContentEntry;
use App\Models\FlightEnquiry;
use App\Models\Offer;
use App\Models\PaymentRecord;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Models\StudentDocument;
use App\Models\StudentEnquiry;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Billing\OfficeDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Named pieces of work, such as "documents to check". A dashboard counts a queue
 * and its list page narrows to the same query (?queue=…), so the number always
 * matches the rows and always follows the person's data access.
 */
class WorkQueues
{
    private const OPEN_ENQUIRY = ['new', 'contacted', 'consultation_scheduled', 'quotation_sent'];

    private const CLOSED_APPLICATION = ['completed', 'rejected', 'withdrawn'];

    /**
     * Queue => [label, list route].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const QUEUES = [
        'student-new' => ['New student enquiries', 'admin.student-enquiries.index'],
        'student-mine' => ['My student enquiries', 'admin.student-enquiries.index'],
        'student-follow-up' => ['Student follow-ups due', 'admin.student-enquiries.index'],
        'service-new' => ['New service enquiries', 'admin.service-enquiries.index'],
        'service-mine' => ['My service enquiries', 'admin.service-enquiries.index'],
        'flight-new' => ['New flight enquiries', 'admin.flight-enquiries.index'],
        'application-active' => ['Active applications', 'admin.student-applications.index'],
        'application-documents' => ['Applications with documents to check', 'admin.student-applications.index'],
        'application-follow-up' => ['Application follow-ups due', 'admin.student-applications.index'],
        'appointment-today' => ['Appointments today', 'admin.appointments.index'],
        'appointment-requested' => ['Appointments to confirm', 'admin.appointments.index'],
        'payment-month' => ['Payments received this month', 'admin.payments.index'],
        'content-draft' => ['Draft content', 'admin.content.index'],
        'content-changes' => ['Changes asked by the owner', 'admin.content.index'],
        'content-seo' => ['Published content without an SEO description', 'admin.content.index'],
        'package-draft' => ['Draft tour packages', 'admin.tour-packages.index'],
        'package-seo' => ['Tour packages without an SEO description', 'admin.tour-packages.index'],
        'offer-draft' => ['Draft offers', 'admin.offers.index'],
    ];

    /** @return Builder<*> */
    public function query(string $queue, User $user): Builder
    {
        // Appointment and follow-up times are saved exactly as staff type them, in office time.
        $today = CarbonImmutable::parse(OfficeDate::today());

        return match ($queue) {
            'student-new' => StudentEnquiry::query()->where('status', StudentEnquiry::STATUS_NEW),
            'student-mine' => StudentEnquiry::query()->where('assigned_to_user_id', $user->getKey())->whereIn('status', self::OPEN_ENQUIRY),
            'student-follow-up' => StudentEnquiry::query()->whereIn('status', self::OPEN_ENQUIRY)->where('follow_up_at', '<', $today->addDay())
                ->where(fn (Builder $query) => $query->whereNull('assigned_to_user_id')->orWhere('assigned_to_user_id', $user->getKey())),
            'service-new' => ServiceEnquiry::query()->where('status', ServiceEnquiry::STATUS_NEW),
            'service-mine' => ServiceEnquiry::query()->where('assigned_to_user_id', $user->getKey())->whereIn('status', self::OPEN_ENQUIRY),
            'flight-new' => FlightEnquiry::query()->where('status', 'new_enquiry'),
            'application-active' => $this->applications($user)->whereNotIn('status', self::CLOSED_APPLICATION),
            'application-documents' => $this->applications($user)->whereHas('documents', fn (Builder $query) => $query->where('status', StudentDocument::STATUS_PENDING_REVIEW)),
            'application-follow-up' => $this->applications($user)->whereNotIn('status', self::CLOSED_APPLICATION)->whereDate('follow_up_at', '<=', $today->toDateString()),
            'appointment-today' => $this->appointments($user)->whereIn('status', [Appointment::STATUS_REQUESTED, Appointment::STATUS_CONFIRMED])
                ->where('scheduled_at', '>=', $today)->where('scheduled_at', '<', $today->addDay()),
            'appointment-requested' => $this->appointments($user)->where('status', Appointment::STATUS_REQUESTED),
            'payment-month' => PaymentRecord::query()->visibleToStaff($user)->where('status', PaymentRecord::STATUS_VERIFIED)
                ->whereDoesntHave('onlinePayment', fn (Builder $query) => $query->where('mode', '!=', 'live'))->whereDate('paid_on', '>=', $today->startOfMonth()->toDateString()),
            'content-draft' => ContentEntry::query()->where('status', ContentEntry::STATUS_DRAFT),
            'content-changes' => ContentEntry::query()->where('review_status', 'changes_requested')->where('status', '!=', ContentEntry::STATUS_PUBLISHED),
            'content-seo' => ContentEntry::query()->where('status', ContentEntry::STATUS_PUBLISHED)->whereNotIn('type', ['faq', 'page_section'])
                ->where(fn (Builder $query) => $query->whereNull('seo_description')->orWhere('seo_description', '')),
            'package-draft' => TourPackage::query()->where('is_published', false),
            'package-seo' => TourPackage::query()->where(fn (Builder $query) => $query->whereNull('meta_description')->orWhere('meta_description', '')),
            'offer-draft' => Offer::query()->where('is_published', false),
        };
    }

    /**
     * The queue asked for in the address, when it belongs to the page being shown.
     */
    public static function requested(Request $request): ?string
    {
        $queue = $request->query('queue');

        return is_string($queue) && isset(self::QUEUES[$queue]) && $request->routeIs(self::QUEUES[$queue][1]) ? $queue : null;
    }

    /**
     * Narrows a list page to the requested queue; without one the list stays as it is.
     *
     * @param  Builder<*>  $list
     */
    public function narrow(Builder $list, Request $request): void
    {
        $queue = self::requested($request);
        if ($queue !== null) {
            $list->whereIn($list->getModel()->getQualifiedKeyName(), $this->query($queue, $request->user())->select($list->getModel()->getQualifiedKeyName()));
        }
    }

    /** @return Builder<StudentApplication> */
    private function applications(User $user): Builder
    {
        return StudentApplication::query()->when(! $user->can('student-applications.view-all'), fn (Builder $query) => $query->where('assigned_consultant_id', $user->getKey()));
    }

    /** @return Builder<Appointment> */
    private function appointments(User $user): Builder
    {
        return Appointment::query()->when(! $user->can('student-applications.view-all'), fn (Builder $query) => $query->where(fn (Builder $query) => $query
            ->where('staff_user_id', $user->getKey())->orWhereNull('staff_user_id')));
    }
}
