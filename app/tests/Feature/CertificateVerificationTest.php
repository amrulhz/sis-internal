<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleCertificate(string $status = 'released', ?string $legacyHash = 'abc123def4567890'): Certificate
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko Perbankan', 'is_active' => true]);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'M1', 'name' => 'MR Jenjang 4', 'is_active' => true]);
        $inst = Institution::create(['name' => 'Bank Contoh', 'is_active' => true]);
        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => '1234567',
            'name' => 'Budi Santoso',
            'nik' => '3174010101900001',
            'email' => 'budi.rahasia@example.com',
            'mother_name' => 'Ibu Rahasia',
            'personal_mobile' => '081234567890',
            'npwp' => '012345678901234',
            'institution_id' => $inst->id,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        return Certificate::create([
            'legacy_hash' => $legacyHash,
            'partner_id' => $partner->id,
            'institution_id' => $inst->id,
            'certification_scheme_id' => $scheme->id,
            'field_of_test_id' => $fot->id,
            'certificate_type' => 'kompetensi',
            'code' => '64121 1234 4 0000001 2026',
            'reg_number' => 'KEU.030 1234567 2026',
            'exam_at' => '2026-06-01 09:00:00',
            'expires_at' => $status === 'expired' ? '2024-06-01' : '2029-06-01',
            'status' => $status,
            'is_active' => true,
        ]);
    }

    public function test_verify_by_uuid_token_shows_public_data_and_hides_pii(): void
    {
        $cert = $this->createSampleCertificate('released');

        $response = $this->get('/verify/certificate/'.$cert->verification_token);

        $response->assertOk();
        $response->assertSee('VALID / DITERBITKAN');
        $response->assertSee('64121 1234 4 0000001 2026');
        $response->assertSee('Budi Santoso');
        $response->assertSee('1234567');
        $response->assertSee('<svg', false);
        // PII must NEVER leak
        $response->assertDontSee('3174010101900001');
        $response->assertDontSee('budi.rahasia@example.com');
        $response->assertDontSee('Ibu Rahasia');
        $response->assertDontSee('081234567890');
        $response->assertDontSee('012345678901234');
    }

    public function test_verify_by_legacy_hash_and_expired_status(): void
    {
        $this->createSampleCertificate('expired', 'deadbeef12345678');

        $response = $this->get('/verify/certificate/deadbeef12345678');

        $response->assertOk();
        $response->assertSee('KADALUARSA');
        $response->assertDontSee('3174010101900001');
    }

    public function test_verify_invalid_token_returns_404(): void
    {
        $this->get('/verify/certificate/not-a-valid-cert')->assertNotFound();
    }

    public function test_api_v1_verify_returns_safe_json_and_404_when_missing(): void
    {
        $cert = $this->createSampleCertificate('released', 'api1234567890abc');

        $res = $this->getJson('/api/v1/certificates/verify/'.$cert->verification_token);
        $res->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('data.holder_name', 'Budi Santoso')
            ->assertJsonPath('data.status', 'released')
            ->assertJsonMissing(['nik', 'email', 'mother_name', 'npwp', 'personal_mobile']);

        $this->getJson('/api/v1/certificates/verify/api1234567890abc')
            ->assertOk()
            ->assertJsonPath('found', true);

        $this->getJson('/api/v1/certificates/verify/unknown-token')
            ->assertNotFound()
            ->assertJsonPath('found', false);
    }
}
