<?php

namespace Tests\Unit;

use App\Models\CertificationScheme;
use App\Models\ExamBlueprint;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\PassingScore;
use App\Services\PassingScoreResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PassingScoreResolverServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_priority_institution_override_blueprint_special_and_default(): void
    {
        $resolver = app(PassingScoreResolverService::class);

        $fotMr = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $fotTd = FieldOfTest::create(['code' => 'TD', 'name' => 'Treasury Dealer']);
        $schemeMr = CertificationScheme::create(['field_of_test_id' => $fotMr->id, 'code' => 'MR1', 'name' => 'MR Level 1', 'priority' => 1]);
        $schemeTd = CertificationScheme::create(['field_of_test_id' => $fotTd->id, 'code' => 'TD1', 'name' => 'TD Dealer', 'priority' => 1]);
        $schemeExec = CertificationScheme::create(['field_of_test_id' => $fotMr->id, 'code' => 'COEX', 'name' => 'Kepatuhan Perbankan - Executive', 'priority' => 9]);

        // No blueprint -> default 66 for standard, 67 for special schemes
        $this->assertSame(66.0, $resolver->resolve(null, $schemeMr, null)['standard_score']);
        $this->assertSame(67.0, $resolver->resolve(null, $schemeTd, null)['standard_score']);
        $this->assertSame(67.0, $resolver->resolve(null, $schemeExec, null)['standard_score']);

        $blueprint = ExamBlueprint::create([
            'certification_scheme_id' => $schemeMr->id,
            'code' => 'BP-MR1',
            'standard_score' => 72.0,
            'questions_per_session' => 40,
        ]);

        // Blueprint fallback
        $this->assertSame(72.0, $resolver->resolve($blueprint, $schemeMr, null, Carbon::parse('2026-08-15'))['standard_score']);

        // Global override (NULL institution)
        PassingScore::create([
            'exam_blueprint_id' => $blueprint->id,
            'institution_id' => null,
            'standard_score' => 75.0,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
            'show_result' => true,
            'status' => 'approved',
        ]);
        $this->assertSame(75.0, $resolver->resolve($blueprint, $schemeMr, null, Carbon::parse('2026-08-15'))['standard_score']);

        // Institution-specific override takes precedence over global
        $inst = Institution::create(['name' => 'Bank A']);
        $instScore = PassingScore::create([
            'exam_blueprint_id' => $blueprint->id,
            'institution_id' => $inst->id,
            'standard_score' => 80.0,
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-20',
            'show_result' => false,
            'status' => 'approved',
        ]);

        $resolved = $resolver->resolve($blueprint, $schemeMr, $inst->id, Carbon::parse('2026-08-15'));
        $this->assertSame(80.0, $resolved['standard_score']);
        $this->assertSame($instScore->id, $resolved['passing_score_id']);
        $this->assertFalse($resolved['is_visible']);

        // Overlapping date range validation rejects conflicts
        try {
            $resolver->validateDateRange($inst->id, $blueprint->id, Carbon::parse('2026-08-15'), Carbon::parse('2026-08-25'));
            $this->fail('Expected date overlap ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_date', $e->errors());
        }

        // Inverted date range rejected
        try {
            $resolver->validateDateRange($inst->id, $blueprint->id, Carbon::parse('2026-09-10'), Carbon::parse('2026-09-01'));
            $this->fail('Expected inverted date ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('end_date', $e->errors());
        }
    }
}
