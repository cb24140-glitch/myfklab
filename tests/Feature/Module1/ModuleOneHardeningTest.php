<?php

namespace Tests\Feature\Module1;

use App\Models\BorrowingVerification;
use App\Models\User;
use App\Services\Module1\AccountDecisions;
use App\Services\Module1\Attention\PendingVerifications;
use App\Services\Module1\VerificationSubmissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Final Module 1 hardening: review eligibility, consistent verification counts, duplicate accounts
 * created at the same moment, narrow account-decision locks, the queue fallback and the password form.
 */
class ModuleOneHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function submission(User $student, string $status = BorrowingVerification::STATUS_PENDING, int $daysAgo = 1): BorrowingVerification
    {
        return BorrowingVerification::create([
            'user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b',
            'verification_status' => $status, 'submitted_at' => now()->subDays($daysAgo),
            'reviewed_at' => $status === BorrowingVerification::STATUS_PENDING ? null : now(),
        ]);
    }

    // --- A. Only active student accounts can be reviewed ---------------------------------------

    /** @return array<string, array{callable(User): void, string}> */
    public static function ineligibleStudents(): array
    {
        return [
            'rejected account' => [fn (User $student) => $student->forceFill(['account_status' => User::STATUS_REJECTED])->save(), "The student's account is not approved."],
            'deleted account' => [fn (User $student) => $student->delete(), "The student's account has been deleted."],
            'role changed' => [fn (User $student) => $student->forceFill(['role' => User::ROLE_LAB_TECHNICAL_STAFF])->save(), 'The account is no longer a Student account.'],
        ];
    }

    #[DataProvider('ineligibleStudents')]
    public function test_a_submission_cannot_be_reviewed_after_the_student_stops_being_an_active_student(callable $change, string $reason): void
    {
        $student = User::factory()->create();
        $verification = $this->submission($student);
        $change($student);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('m1.verifications.show', $verification))
            ->assertOk()
            ->assertSee('This submission can no longer be reviewed.')
            ->assertSee($reason)
            ->assertDontSee(route('m1.verifications.approve', $verification), false);

        $this->post(route('m1.verifications.approve', $verification))->assertSessionHasErrors('form');
        $this->post(route('m1.verifications.reject', $verification), ['review_remarks' => 'Not valid.'])->assertSessionHasErrors('form');

        $verification->refresh();
        $this->assertSame(BorrowingVerification::STATUS_PENDING, $verification->verification_status, 'The submission is kept, undecided.');
        $this->assertNull($verification->reviewed_by);
    }

    public function test_an_active_student_can_still_be_reviewed_and_history_of_removed_students_is_kept(): void
    {
        $staff = User::factory()->staff()->create();
        $active = User::factory()->create();
        $pending = $this->submission($active);

        $this->actingAs($staff)->post(route('m1.verifications.approve', $pending))->assertSessionHasNoErrors();
        $this->assertSame(BorrowingVerification::STATUS_APPROVED, $pending->fresh()->verification_status);

        $removed = User::factory()->create(['full_name' => 'Removed Student Example']);
        $decided = $this->submission($removed, BorrowingVerification::STATUS_APPROVED, 30);
        $removed->delete();

        $this->get(route('m1.verifications.show', $decided))->assertOk()->assertSee('Removed Student Example');
        $this->get(route('m1.verifications.index', ['status' => BorrowingVerification::STATUS_APPROVED]))->assertSee('Removed Student Example');
    }

    // --- B. Counts match the records they describe ------------------------------------------------

    public function test_pending_counts_match_the_queue_everywhere(): void
    {
        $staff = User::factory()->staff()->create();
        $this->submission(User::factory()->create(['full_name' => 'Active Pending Student']));
        $this->submission(User::factory()->create(['account_status' => User::STATUS_REJECTED]));
        $this->submission(tap(User::factory()->create())->delete());
        $this->submission(User::factory()->staff()->create());
        $this->submission(User::factory()->create(), BorrowingVerification::STATUS_APPROVED);
        $this->submission(tap(User::factory()->create())->delete(), BorrowingVerification::STATUS_APPROVED);
        $this->submission(User::factory()->create(), BorrowingVerification::STATUS_REJECTED);

        $index = $this->actingAs($staff)->get(route('m1.verifications.index'))->assertOk();
        $counts = $index->viewData('counts');
        $this->assertSame(1, $counts[BorrowingVerification::STATUS_PENDING]);
        $this->assertSame(1, $index->viewData('verifications')->total(), 'The Pending tab lists what its count says.');
        $this->assertSame(2, $counts[BorrowingVerification::STATUS_APPROVED]);
        $this->assertSame(2, $this->get(route('m1.verifications.index', ['status' => BorrowingVerification::STATUS_APPROVED]))->viewData('verifications')->total());
        $this->assertSame(1, $counts[BorrowingVerification::STATUS_REJECTED]);

        $dashboard = $this->get(route('staff.dashboard'))->assertOk();
        $this->assertSame(1, $dashboard->viewData('queueCount'));
        $this->assertSame(1, $dashboard->viewData('verificationSummary')[BorrowingVerification::STATUS_PENDING]);

        $this->assertStringStartsWith('1 verification', app(PendingVerifications::class)->items($staff)[0]['title']);
    }

    public function test_search_finds_decided_submissions_of_deleted_students(): void
    {
        $removed = User::factory()->create(['full_name' => 'Zulaikha Removed', 'university_id' => 'CB21999']);
        $this->submission($removed, BorrowingVerification::STATUS_REJECTED);
        $removed->delete();

        $results = $this->actingAs(User::factory()->staff()->create())
            ->get(route('m1.verifications.index', ['status' => BorrowingVerification::STATUS_REJECTED, 'q' => 'CB21999']));

        $this->assertSame(1, $results->viewData('verifications')->total());
        $results->assertSee('Zulaikha Removed');
    }

    // --- C. Accounts created or edited at the same moment ----------------------------------------

    private function accountPayload(array $overrides = []): array
    {
        return [
            'full_name' => 'Hajar Sulaiman', 'university_id' => 'STF0042', 'email' => 'hajar.staff@umpsa.edu.my',
            'role' => User::ROLE_LAB_TECHNICAL_STAFF, 'password' => 'bench-lab-2026', 'password_confirmation' => 'bench-lab-2026',
            ...$overrides,
        ];
    }

    /** Another administrator saves a clashing account after this request's unique rules have passed. */
    private function anotherAdministratorSavesFirst(string $event, array $clash): void
    {
        call_user_func([User::class, $event], function () use ($clash): void {
            User::withoutEvents(fn () => User::factory()->create($clash));
        });
    }

    public function test_two_administrators_creating_the_same_university_id_get_a_message_not_an_error(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->anotherAdministratorSavesFirst('creating', ['university_id' => 'STF0042']);

        $response = $this->actingAs($admin)->post(route('m1.users.store'), $this->accountPayload());

        $response->assertRedirect()->assertSessionHasErrors(['university_id' => 'Another account already uses this University ID.']);
        $this->assertStringNotContainsString('SQLSTATE', json_encode(session('errors')->getBag('default')->all()));
        $this->assertSame(1, User::where('university_id', 'STF0042')->count());
    }

    public function test_two_administrators_creating_the_same_email_get_a_message_not_an_error(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->anotherAdministratorSavesFirst('creating', ['email' => 'hajar.staff@umpsa.edu.my']);

        $this->actingAs($admin)->post(route('m1.users.store'), $this->accountPayload())
            ->assertSessionHasErrors(['email' => 'Another account already uses this email.'])
            ->assertSessionDoesntHaveErrors('university_id');
        $this->assertSame(1, User::where('email', 'hajar.staff@umpsa.edu.my')->count());
    }

    public function test_an_edit_that_clashes_at_the_same_moment_gets_a_message_and_changes_nothing(): void
    {
        $admin = User::factory()->administrator()->create();
        $account = User::factory()->staff()->create(['email' => 'before@umpsa.edu.my']);
        $this->anotherAdministratorSavesFirst('updating', ['email' => 'taken@umpsa.edu.my']);

        $this->actingAs($admin)->put(route('m1.users.update', $account), $this->accountPayload([
            'university_id' => $account->university_id, 'email' => 'taken@umpsa.edu.my', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors(['email' => 'Another account already uses this email.']);

        $this->assertSame('before@umpsa.edu.my', $account->fresh()->email);
    }

    // --- D. Account decisions lock only the rows they need -----------------------------------------

    /** @return list<string> */
    private function lockingQueries(callable $action): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $action();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql) => str_contains(strtolower($sql), 'for update'))->values()->all();
    }

    public function test_account_decisions_lock_rows_by_primary_key_only(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->pending()->create();
        $otherAdmin = User::factory()->administrator()->create();
        $this->actingAs($admin);

        $queries = [
            ...$this->lockingQueries(fn () => $this->post(route('m1.users.approve', $student))->assertSessionHasNoErrors()),
            ...$this->lockingQueries(fn () => $this->post(route('m1.users.reject', $student))->assertSessionHasNoErrors()),
            ...$this->lockingQueries(fn () => $this->delete(route('m1.users.destroy', $otherAdmin))->assertSessionHasNoErrors()),
        ];

        $this->assertCount(3, $queries);
        foreach ($queries as $sql) {
            $where = substr($sql, strpos(strtolower($sql), ' where '));
            $this->assertMatchesRegularExpression('/^ where `User`\.`user_id` in \([0-9?, ]+\) order by `user_id` asc for update$/', $where, 'Rows are locked by primary key only, never through a scan of unindexed columns.');
        }
    }

    public function test_the_last_approved_administrator_is_still_protected(): void
    {
        // Signed-in administrators are always approved, so the guard is exercised on the service directly.
        $only = User::factory()->administrator()->create();
        $pendingAdmin = User::factory()->administrator()->pending()->create();
        tap(User::factory()->administrator()->create())->delete();
        $decisions = app(AccountDecisions::class);

        // Neither a pending nor a deleted administrator counts as the one that remains.
        foreach ([
            fn () => $decisions->reject($only, $pendingAdmin),
            fn () => $decisions->keepingAnAdministrator($only, 'delete', fn () => $only->delete()),
            fn () => $decisions->keepingAnAdministrator($only, 'change the role of', fn () => $only->forceFill(['role' => User::ROLE_STUDENT])->save()),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Removing the only approved System Administrator was allowed.');
            } catch (ValidationException $exception) {
                $this->assertSame('account', array_key_first($exception->errors()));
            }
        }

        $only->refresh();
        $this->assertSame(User::STATUS_APPROVED, $only->account_status);
        $this->assertSame(User::ROLE_SYSTEM_ADMINISTRATOR, $only->role);
        $this->assertFalse($only->trashed());
    }

    public function test_another_administrators_role_can_change_while_an_approved_one_remains(): void
    {
        $acting = User::factory()->administrator()->create();
        $target = User::factory()->administrator()->create();

        $this->actingAs($acting)->put(route('m1.users.update', $target), $this->accountPayload([
            'university_id' => $target->university_id, 'email' => $target->email, 'role' => User::ROLE_LAB_TECHNICAL_STAFF, 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(User::ROLE_LAB_TECHNICAL_STAFF, $target->fresh()->role);
    }

    // --- Queue fallback and the password form ------------------------------------------------------

    public function test_a_missing_queue_connection_falls_back_to_sync_without_database_tables(): void
    {
        $names = ['QUEUE_CONNECTION', 'QUEUE_FAILED_DRIVER'];
        $saved = array_map(fn (string $name) => [$_ENV[$name] ?? null, $_SERVER[$name] ?? null, getenv($name)], array_combine($names, $names));

        $set = function (?string $value) use ($names): void {
            foreach ($names as $name) {
                unset($_ENV[$name], $_SERVER[$name]);
                putenv($name);
                if ($value !== null) {
                    $_ENV[$name] = $_SERVER[$name] = $value;
                    putenv("{$name}={$value}");
                }
            }
        };

        try {
            $set(null);
            $config = require config_path('queue.php');

            $set('database');
            $explicit = require config_path('queue.php');
        } finally {
            $set(null);
            foreach ($saved as $name => [$env, $server, $put]) {
                if ($env !== null) {
                    $_ENV[$name] = $env;
                }
                if ($server !== null) {
                    $_SERVER[$name] = $server;
                }
                if ($put !== false) {
                    putenv("{$name}={$put}");
                }
            }
        }

        $this->assertSame('sync', $config['default']);
        $this->assertSame('null', $config['failed']['driver']);
        $this->assertSame('database', $explicit['default'], 'An explicitly set QUEUE_CONNECTION is still used.');
        $this->assertSame('database', $explicit['failed']['driver']);
    }

    // --- Review findings: decisions on deleted accounts, submissions from inactive accounts ----------

    public function test_an_account_deleted_meanwhile_cannot_be_approved_or_rejected(): void
    {
        $admin = User::factory()->administrator()->create();
        $account = User::factory()->pending()->create();
        $decisions = app(AccountDecisions::class);
        $stale = User::find($account->user_id); // the copy an open page was built from
        $account->delete();

        foreach ([fn () => $decisions->approve($stale, $admin), fn () => $decisions->reject($stale, $admin)] as $attempt) {
            try {
                $attempt();
                $this->fail('A deleted account was decided.');
            } catch (ValidationException $exception) {
                $this->assertSame('This account has been deleted, so it cannot be changed.', $exception->errors()['account'][0]);
            }
        }

        $this->assertSame(User::STATUS_PENDING, User::withTrashed()->find($account->user_id)->account_status);
    }

    public function test_an_account_that_stopped_being_an_active_student_cannot_submit_and_leaves_no_files(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        $stale = User::find($student->user_id);
        $student->forceFill(['account_status' => User::STATUS_REJECTED])->save();

        try {
            app(VerificationSubmissions::class)->submit($stale, UploadedFile::fake()->create('id.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('slip.pdf', 10, 'application/pdf'));
            $this->fail('A rejected account submitted documents.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('form', $exception->errors());
        }

        $this->assertSame(0, BorrowingVerification::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_documents_are_removed_when_saving_the_submission_fails(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        BorrowingVerification::creating(fn () => throw new RuntimeException('Database unavailable'));

        try {
            app(VerificationSubmissions::class)->submit($student, UploadedFile::fake()->create('id.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('slip.pdf', 10, 'application/pdf'));
            $this->fail('The failure was swallowed.');
        } catch (RuntimeException) {
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_pending_tab_says_how_many_submissions_cannot_be_reviewed(): void
    {
        $this->submission(User::factory()->create());
        $this->submission(User::factory()->create(['account_status' => User::STATUS_REJECTED]));
        $this->submission(User::factory()->staff()->create());

        $this->actingAs(User::factory()->staff()->create())->get(route('m1.verifications.index'))
            ->assertSee('2 pending submissions are not listed because the accounts are deleted, not approved or no longer Student accounts.');
        $this->get(route('m1.verifications.index', ['status' => BorrowingVerification::STATUS_APPROVED]))
            ->assertDontSee('are not listed');
    }

    public function test_the_password_form_names_the_account_for_password_managers_without_sending_it(): void
    {
        $user = User::factory()->create(['university_id' => 'CB23047']);

        $html = $this->actingAs($user)->get(route('m1.profile.show'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input type="text" autocomplete="username" value="CB23047" hidden readonly>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="username"/', $html);
    }
}
