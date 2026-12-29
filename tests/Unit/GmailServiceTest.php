<?php

namespace Tests\Unit;

use App\Mail\ParentAcademicReportMail;
use App\Models\ParentModel;
use App\Models\Student;
use App\Services\GmailMailService;
use App\Services\GmailService;
use Google\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GmailServiceTest extends TestCase
{
    use RefreshDatabase;

    private function config(bool $enabled = true): void
    {
        Config::set('services.gmail', [
            'enabled' => $enabled,
            'client_id' => 'test-client-id',
            'client_secret' => 'test-client-secret',
            'redirect_uri' => 'http://localhost/gmail/callback',
            'sender_email' => 'reports@example.test',
            'sender_name' => 'Ona Campus Reports',
            'refresh_token' => 'test-refresh-token',
        ]);
    }

    public function test_gmail_configuration_and_send_scope_are_applied_without_network_access(): void
    {
        $this->config();
        $client = new Client();
        $gmail = new GmailService($client);
        $configured = $gmail->client();

        $this->assertSame(['https://www.googleapis.com/auth/gmail.send'], $configured->getScopes());
        $this->assertSame('test-client-id', $configured->getClientId());
    }

    public function test_missing_configuration_fails_without_exposing_secret_values(): void
    {
        Config::set('services.gmail', ['enabled' => true, 'client_id' => null, 'client_secret' => 'secret-value', 'refresh_token' => 'refresh-value']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Gmail configuration is missing: client_id.');
        try {
            (new GmailService())->client();
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('secret-value', $exception->getMessage());
            $this->assertStringNotContainsString('refresh-value', $exception->getMessage());
            throw $exception;
        }
    }

    public function test_disabled_gmail_does_not_attempt_authentication_or_send(): void
    {
        $this->config(false);
        $this->expectExceptionMessage('Gmail integration is disabled.');
        (new GmailService())->sendRawMessage('Subject: Test\r\n\r\nBody');
    }

    public function test_adapter_builds_mime_with_existing_mailable_and_does_not_require_google_network(): void
    {
        $this->config();
        $parent = Mockery::mock(ParentModel::class);
        $student = new Student(['student_id' => 'STU/TEST 01']);
        $report = [
            'student' => ['name' => 'Test Student', 'student_id' => 'STU/TEST 01'],
            'parent' => ['name' => 'Test Parent'],
            'academic_period' => ['academic_year' => '2026-2027', 'semester' => '1'],
            'performance' => ['semester_gpa' => 3.5, 'cgpa' => 3.4, 'attempted_credits' => 3, 'earned_credits' => 3, 'passed_courses' => 1, 'failed_courses' => 0],
            'results' => [], 'registration' => ['courses' => [], 'total_registered_credits' => 3, 'status' => 'Registered'],
            'payment' => ['total_amount_due' => 0, 'total_amount_paid' => 0, 'outstanding_balance' => 0, 'status' => 'No payment record'],
        ];
        $mail = new ParentAcademicReportMail($parent, $student, '2026-2027', '1', $report);
        $raw = (new GmailMailService(new GmailService()))->rawMessage($mail, 'parent@example.test');

        $this->assertStringContainsString('parent@example.test', $raw);
        $this->assertStringContainsString('Academic Report', $raw);
        $this->assertStringContainsString('application/pdf', $raw);
        $this->assertStringContainsString('2026-2027', $raw);
        $this->assertStringContainsString('Test Student', $raw);
    }
}
