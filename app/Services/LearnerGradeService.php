<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Repositories\GradeRepository;

/**
 * Builds the learner's PUBLISHED grade view (FR-02). Identity comes from the session only.
 * A quarter value is exposed only when that quarter's grade_lock is 'locked' (published);
 * the final rating only when all four quarters are published.
 */
final class LearnerGradeService
{
    private GradeRepository $repo;

    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->repo = new GradeRepository($app->db);
    }

    public function view(int $learnerId, ?int $requestedSy): array
    {
        $enrollments = $this->repo->enrollments($learnerId);
        $years = array_map(fn ($e) => ['sy_id' => (int) $e['sy_id'], 'label' => $e['label'], 'is_active' => (bool) $e['is_active']], $enrollments);
        $current = null;
        foreach ($enrollments as $e) {
            if ($requestedSy !== null && (int) $e['sy_id'] === $requestedSy) {
                $current = $e;
            }
        }
        if ($current === null) {
            foreach ($enrollments as $e) {
                if ($e['is_active']) {
                    $current = $e;
                }
            }
        }
        $current ??= $enrollments[0] ?? null;
        if ($current === null) {
            return ['years' => [], 'school_year' => null, 'enrollment' => null, 'subjects' => [], 'summary' => null];
        }

        [$rows, $locked] = $this->repo->sectionSubjectGrades($learnerId, (int) $current['section_id'], (int) $current['sy_id']);
        $subjects = [];
        $publishedCount = 0;
        $finals = [];
        foreach ($rows as $r) {
            $mid = (int) $r['mapping_id'];
            $item = [
                'subject_id' => (int) $r['subject_id'],
                'subject_code' => $r['subject_code'],
                'subject_name' => $r['subject_name'],
            ];
            $allPublished = true;
            for ($q = 1; $q <= 4; $q++) {
                $pub = !empty($locked[$mid][$q]) && $r["q$q"] !== null;
                $item["q$q"] = $pub ? (int) $r["q$q"] : null;
                $publishedCount += $pub ? 1 : 0;
                $allPublished = $allPublished && $pub;
            }
            $item['final_rating'] = ($allPublished && $r['final_rating'] !== null) ? (int) $r['final_rating'] : null;
            $finals[] = $item['final_rating'];
            $subjects[] = $item;
        }
        $gwa = HonorsCalculator::gwa($finals);
        return [
            'years' => $years,
            'school_year' => ['sy_id' => (int) $current['sy_id'], 'label' => $current['label'], 'is_active' => (bool) $current['is_active']],
            'enrollment' => [
                'grade_level' => (int) $current['grade_level'],
                'section' => $current['section_name'],
                'adviser' => $current['adviser_name'],
            ],
            'subjects' => $subjects,
            'summary' => [
                'published_quarters' => $publishedCount,
                'total_quarters' => count($subjects) * 4,
                'gwa' => $gwa,
                'tier' => HonorsCalculator::tier($gwa),
            ],
        ];
    }
}
