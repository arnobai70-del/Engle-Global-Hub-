<?php

namespace Tests\Feature\Admin;

use App\Models\BillingDocument;
use App\Models\Country;
use App\Models\PaymentRecord;
use App\Models\ServiceEnquiry;
use App\Models\Student;
use App\Models\StudentApplication;
use App\Models\User;
use App\Services\Admin\AdminMenu;
use App\Services\Admin\RoleDashboard;
use App\Services\Billing\OfficeDate;
use App\Services\Consultancy\StudentApplicationWorkflow;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CountrySeeder::class]);
        Notification::fake();
    }

    private function user(string ...$roles): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->assignRole($roles));
    }

    /** @return array<string, array{0: string, 1: string, 2: list<string>, 3: list<string>}> role, title, pages in the menu, pages not in the menu */
    public static function roles(): array
    {
        return [
            'super admin' => ['super-admin', 'Overview of everything', ['admin.features.index', 'admin.refunds.index', 'admin.homepage.index', 'admin.content.approvals'], []],
            'admin' => ['admin', 'Daily operations', ['admin.service-enquiries.index', 'admin.dues.index', 'admin.users.index'], ['admin.features.index', 'admin.content.approvals', 'admin.system-logs.index']],
            'finance' => ['finance', 'Finance', ['admin.dues.index', 'admin.payments.index', 'admin.refunds.index'], ['admin.content.index', 'admin.users.index', 'admin.student-applications.index']],
            'consultant' => ['admission-consultant', 'My students', ['admin.student-applications.index', 'admin.appointments.index'], ['admin.service-enquiries.index', 'admin.users.index']],
            'visa officer' => ['visa-officer', 'Documents and visas', ['admin.student-applications.index'], ['admin.payments.index', 'admin.student-enquiries.index']],
            'crm' => ['crm-staff', 'Enquiries and follow-ups', ['admin.service-enquiries.index', 'admin.messages.index'], ['admin.payments.index', 'admin.agents.index']],
            'editor' => ['content-editor', 'Website content', ['admin.content.index', 'admin.media.index'], ['admin.seo.index', 'admin.dues.index']],
            'seo' => ['seo-manager', 'Search engines', ['admin.seo.index', 'admin.content.index'], ['admin.forums.index', 'admin.dues.index']],
        ];
    }

    /**
     * @param  list<string>  $shown
     * @param  list<string>  $hidden
     */
    #[DataProvider('roles')]
    public function test_each_role_lands_on_its_own_dashboard_and_every_menu_page_opens(string $role, string $title, array $shown, array $hidden): void
    {
        $user = $this->user($role);
        $page = $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('data-dashboard="'.$role.'"', false)->assertSee($title);

        foreach ($shown as $route) {
            $page->assertSee('href="'.route($route).'"', false);
        }
        foreach ($hidden as $route) {
            $page->assertDontSee(route($route).'"', false);
            $this->get(route($route))->assertForbidden();
        }

        $menu = app(AdminMenu::class);
        $sections = $menu->for($user, Request::create('/dashboard'));
        foreach ($menu->searchable($user, $sections) as $entry) {
            if (! str_contains($entry['url'], '/account/two-factor')) {
                $this->assertSame(200, $this->get($entry['url'])->status(), $entry['url']);
            }
        }
    }

    public function test_menu_marks_the_current_page_and_opens_only_its_section(): void
    {
        $html = (string) $this->actingAs($this->user('admin'))->get(route('admin.billing.index', 'invoices'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'aria-current="page" >') + substr_count($html, 'aria-current="page">'));
        $this->assertMatchesRegularExpression('/data-section="finance"\s+open/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-section="website"\s+open/', $html);
    }

    public function test_menu_and_search_have_both_languages(): void
    {
        $bengali = json_decode((string) file_get_contents(lang_path('bn.json')), true);
        foreach ([...AdminMenu::labels(), ...RoleDashboard::labels(), ...array_map(User::roleLabel(...), explode('|', User::BACK_OFFICE_ROLES))] as $label) {
            $this->assertArrayHasKey($label, $bengali);
        }

        $user = $this->user('super-admin');
        $this->actingAs($user)->get(route('dashboard'))->assertSee('Refunds')->assertSee('title="রিফান্ড"', false);
        $this->get(route('dashboard', ['lang' => 'bn']))->assertSee('বিদেশে পড়াশোনা')->assertSee('title="Refunds"', false)->assertSee('সবকিছুর সারসংক্ষেপ');
    }

    public function test_numbers_follow_data_access_and_match_the_linked_list(): void
    {
        $consultant = $this->user('admission-consultant');
        $mine = $this->application($consultant, 'mine@example.com');
        $this->application($this->user('admission-consultant'), 'other@example.com');

        $numbers = $this->numbers($consultant, 'admission-consultant');
        $this->assertSame(1, $numbers['application-active']['value']);
        $this->actingAs($consultant)->get($numbers['application-active']['url'])->assertOk()->assertSee($mine->reference)->assertSee('Show the whole list')->assertViewHas('applications', fn ($list) => $list->total() === 1);
        $this->assertSame(2, $this->numbers($this->user('admin'), 'admin')['application-active']['value']);
    }

    public function test_finance_numbers_are_real_sums(): void
    {
        $finance = $this->user('finance');
        $invoice = BillingDocument::factory()->total('1000.00')->create(['due_date' => OfficeDate::inDays(-3)]);
        BillingDocument::factory()->total('500.00')->create(['due_date' => OfficeDate::inDays(3)]);
        foreach (['verified' => '300', 'pending_verification' => '50'] as $status => $amount) {
            PaymentRecord::query()->create(['reference' => 'P'.$amount, 'payable_type' => $invoice->getMorphClass(), 'payable_id' => $invoice->id, 'invoice_id' => $invoice->id, 'amount' => $amount, 'currency' => 'BDT', 'method' => 'cash', 'paid_on' => OfficeDate::today(), 'purpose' => 'x'])
                ->forceFill(['status' => $status])->save();
        }

        $numbers = $this->numbers($finance, 'finance');
        $this->assertSame([1, 1, 2, 1], [$numbers['dues-overdue']['value'], $numbers['payment-verify']['value'], $numbers['dues-all']['value'], $numbers['payment-month']['value']]);
        $this->actingAs($finance)->get(route('dashboard'))->assertSee('BDT 300.00')->assertSee('BDT 1,200.00');
        foreach ($numbers as $number) {
            $this->get($number['url'])->assertOk();
        }
    }

    public function test_every_number_equals_the_rows_of_its_list(): void
    {
        ServiceEnquiry::query()->create(['reference' => 'S1', 'service' => 'tour_package', 'full_name' => 'Rahim', 'phone' => '01711111111', 'email' => 'r@example.com', 'consented_at' => now()]);
        foreach (['super-admin', 'admin', 'crm-staff', 'content-editor', 'seo-manager', 'visa-officer'] as $role) {
            $user = $this->user($role);
            foreach ($this->numbers($user, $role) as $key => $number) {
                $response = $this->actingAs($user)->get($number['url'])->assertOk();
                foreach (['enquiries', 'applications', 'appointments', 'payments', 'entries', 'packages', 'offers', 'refunds', 'agents', 'users', 'reviews'] as $list) {
                    $rows = $response->original->getData()[$list] ?? null;
                    if ($rows instanceof LengthAwarePaginator) {
                        $this->assertSame($number['value'], $rows->total(), $role.' '.$key);
                    }
                }
            }
        }
    }

    public function test_a_person_with_two_roles_can_switch_but_not_to_a_role_they_lack(): void
    {
        $user = $this->user('crm-staff', 'content-editor');
        $this->actingAs($user)->get(route('dashboard'))->assertSee('data-dashboard="crm-staff"', false)->assertSee('Show dashboard for');
        $this->post(route('dashboard.switch'), ['role' => 'content-editor'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertSee('data-dashboard="content-editor"', false);
        $this->post(route('dashboard.switch'), ['role' => 'super-admin'])->assertForbidden();

        $user->removeRole('content-editor');
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertSee('data-dashboard="crm-staff"', false);
        $this->actingAs($this->user('customer'))->post(route('dashboard.switch'), ['role' => 'admin'])->assertForbidden();
    }

    /** @return array<string, array{value: int, url: string}> */
    private function numbers(User $user, string $role): array
    {
        $this->actingAs($user);

        return collect(app(RoleDashboard::class)->build($user, $role)['numbers'])->keyBy('key')->all();
    }

    private function application(User $consultant, string $email): StudentApplication
    {
        $student = Student::query()->create(['first_name' => 'Student', 'last_name' => $email, 'email' => $email, 'reference_code' => 'EGH-ST-'.strtoupper(substr(md5($email), 0, 10)), 'status' => Student::STATUS_ACTIVE]);

        return app(StudentApplicationWorkflow::class)->open($student, ['destination_country_id' => (int) Country::query()->where('iso2', 'SG')->value('id'), 'assigned_consultant_id' => $consultant->id], null);
    }
}
