<?php

namespace Tests\Feature;

use App\Models\HealthcareWorker;
use App\Models\HealthcareWorkerNote;
use App\Models\EmploymentHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HealthcareRegistrationResumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_saves_care_area_and_note_without_professional_details(): void
    {
        $this->post('/healthcare-register', [
            'firstName' => 'Ava',
            'lastName' => 'Nguyen',
            'email' => 'ava.nguyen@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'care_area' => 'both',
            'age_confirmation' => '1',
            'note' => 'Available on weekends.',
        ])->assertRedirect('/login')->assertSessionHasNoErrors();

        $worker = HealthcareWorker::firstOrFail();
        $this->assertNull($worker->profession);
        $this->assertFalse((bool) $worker->user->approved);
        $this->assertSame('both', $worker->registrationNote->care_area);
        $this->assertSame('Available on weekends.', $worker->registrationNote->note);
        $this->assertNotNull($worker->registrationNote->age_confirmed_at);

        $admin = User::factory()->create(['accounttype' => 'admin']);
        $this->withSession(['user' => ['id' => $admin->id, 'accounttype' => 'admin']])
            ->get('/admin-registrations')->assertOk()->assertSee('Both care areas')->assertSee('Available on weekends.');

        $worker->delete();
        $this->assertDatabaseCount('hw_notes', 0);
    }

    public function test_registration_rejects_an_invalid_care_area_and_missing_age_confirmation(): void
    {
        $this->post('/healthcare-register', $this->validRegistrationData([
            'care_area' => 'invalid',
            'age_confirmation' => null,
        ]))->assertSessionHasErrors(['care_area', 'age_confirmation']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('hw_notes', 0);
    }

    public function test_healthcare_worker_can_sign_up_with_pdf_resume(): void
    {
        Storage::fake('public');

        $response = $this->post('/healthcare-register', $this->validRegistrationData([
            'resume' => UploadedFile::fake()->create('resume.pdf', 128, 'application/pdf'),
        ]));

        $response->assertRedirect('/login');

        $worker = HealthcareWorker::first();

        $this->assertNotNull($worker);
        $this->assertNotNull($worker->resume_path);
        Storage::disk('public')->assertExists($worker->resume_path);
        $this->assertStringStartsWith('resumes/', $worker->resume_path);
    }

    public function test_healthcare_worker_resume_must_be_a_pdf(): void
    {
        Storage::fake('public');

        $response = $this->from('/healthcare-register')->post('/healthcare-register', $this->validRegistrationData([
            'resume' => UploadedFile::fake()->create('resume.txt', 32, 'text/plain'),
        ]));

        $response->assertRedirect('/healthcare-register');
        $response->assertSessionHasErrors('resume');
        $this->assertDatabaseCount('users', 0);
        Storage::disk('public')->assertMissing('resumes/resume.txt');
    }

    public function test_admin_can_download_worker_signup_resume(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('resumes/signup-resume.pdf', 'PDF contents');

        $admin = User::factory()->create(['accounttype' => 'admin']);
        $workerUser = User::factory()->create([
            'fullname' => 'Ava Nguyen',
            'accounttype' => 'healthcare_worker',
        ]);

        HealthcareWorker::create([
            'user_id' => $workerUser->id,
            'profession' => 'nurse',
            'resume_path' => 'resumes/signup-resume.pdf',
        ]);

        $response = $this->withSession([
            'user' => ['id' => $admin->id, 'accounttype' => 'admin'],
        ])->get('/admin-registrations/' . $workerUser->id . '/resume');

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=ava-nguyen-resume.pdf');
    }

    public function test_registration_saves_multiple_jobs_and_ignores_end_year_for_current_job(): void
    {
        $this->post('/healthcare-register', $this->validRegistrationData([
            'employment_history' => [
                ['company_name' => 'Previous Clinic', 'job_position' => 'Nurse', 'year_started' => '2019', 'year_ended' => '2022'],
                ['company_name' => 'Current Clinic', 'job_position' => 'Nurse', 'year_started' => '2022', 'year_ended' => 'Present', 'is_currently_employed' => '1'],
            ],
        ]))->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employment_history', ['company_name' => 'Previous Clinic', 'year_started' => 2019, 'year_ended' => 2022]);
        $this->assertDatabaseHas('employment_history', ['company_name' => 'Current Clinic', 'year_started' => 2022, 'year_ended' => null, 'is_currently_employed' => 1]);
    }

    public function test_invalid_year_has_one_readable_error_and_all_jobs_are_restored(): void
    {
        $this->from('/healthcare-register')->post('/healthcare-register', $this->validRegistrationData([
            'employment_history' => [
                ['company_name' => 'First Clinic', 'job_position' => 'Nurse', 'year_started' => '2020'],
                3 => ['company_name' => 'Second Clinic', 'job_position' => 'Senior Nurse', 'summary' => 'Community care', 'year_started' => 'January 2023', 'is_currently_employed' => '1'],
            ],
        ]))->assertRedirect('/healthcare-register')->assertSessionHasErrors([
            'employment_history.3.year_started' => 'Employment entry #4: enter the start year as four digits (for example, 2020).',
        ]);

        $this->assertCount(1, session('errors')->get('employment_history.3.year_started'));
        $this->get('/healthcare-register')->assertOk()
            ->assertSee('value="First Clinic"', false)
            ->assertSee('value="Second Clinic"', false)
            ->assertSee('value="Senior Nurse"', false)
            ->assertSee('Community care')
            ->assertSee('value="January 2023"', false)
            ->assertSee('name="employment_history[3][is_currently_employed]" value="1" checked', false);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_year_outside_database_range_is_rejected_before_account_creation(): void
    {
        $this->post('/healthcare-register', $this->validRegistrationData([
            'employment_history' => [
                ['company_name' => 'Clinic', 'job_position' => 'Nurse', 'year_started' => '0000', 'year_ended' => '9999'],
            ],
        ]))->assertSessionHasErrors(['employment_history.0.year_started', 'employment_history.0.year_ended']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_blank_optional_job_does_not_prevent_registration(): void
    {
        $this->post('/healthcare-register', $this->validRegistrationData([
            'skills' => [''],
            'employment_history' => [['company_name' => '', 'job_position' => '', 'year_started' => '', 'year_ended' => '']],
        ]))->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('healthcare_workers', 1);
        $this->assertDatabaseCount('employment_history', 0);
        $this->assertDatabaseCount('skills', 0);
    }

    public function test_duplicate_email_and_password_mismatch_are_still_rejected(): void
    {
        User::factory()->create(['email' => 'ava.nguyen@example.test']);

        $this->post('/healthcare-register', $this->validRegistrationData([
            'password_confirmation' => 'different-password',
        ]))->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('healthcare_workers', 0);
    }

    public function test_failed_profile_save_rolls_back_account_and_removes_resume(): void
    {
        $this->assertRegistrationFailureIsAtomic(HealthcareWorker::class);
    }

    public function test_failed_employment_save_rolls_back_account_and_profile(): void
    {
        $this->assertRegistrationFailureIsAtomic(EmploymentHistory::class);
    }

    public function test_failed_note_save_rolls_back_account_and_removes_resume(): void
    {
        $this->assertRegistrationFailureIsAtomic(HealthcareWorkerNote::class);
    }

    private function assertRegistrationFailureIsAtomic(string $model): void
    {
        Storage::fake('public');
        $model::creating(function () {
            throw new \RuntimeException('Simulated registration write failure');
        });
        $this->withoutExceptionHandling();

        try {
            $this->post('/healthcare-register', $this->validRegistrationData([
                'resume' => UploadedFile::fake()->create('resume.pdf', 128, 'application/pdf'),
                'employment_history' => [['company_name' => 'Clinic', 'job_position' => 'Nurse', 'year_started' => '2020']],
            ]));
            $this->fail('Expected a simulated write failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated registration write failure', $exception->getMessage());
        } finally {
            $model::flushEventListeners();
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('healthcare_workers', 0);
        $this->assertDatabaseCount('employment_history', 0);
        $this->assertDatabaseCount('hw_notes', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('resumes'));
    }

    private function validRegistrationData(array $overrides = []): array
    {
        return array_merge([
            'care_area' => 'aged_care',
            'age_confirmation' => '1',
            'firstName' => 'Ava',
            'lastName' => 'Nguyen',
            'email' => 'ava.nguyen@example.test',
            'phone' => '0400000000',
            'profession' => 'nurse',
            'specialization' => 'Aged Care',
            'licenseNumber' => 'NURSE-123',
            'experience' => 5,
            'facility' => 'Our Care Clinic',
            'facilityAddress' => '10 Care Street',
            'location' => 'Sydney NSW',
            'credentials' => 'Registered nurse with community care experience.',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }
}
