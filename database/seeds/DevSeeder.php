<?php
declare(strict_types=1);

/**
 * SYNTHETIC development/demo data only. All names and LRNs are fictitious.
 * Never run against a production database (bin/seed.php refuses when APP_ENV=production).
 */

use App\Core\Database;
use App\Services\AuthService;

final class DevSeeder
{
    public const DEMO_PASSWORD = 'DTechDemo2026';

    private array $subjects = [];

    private Database $db;
    private string $storageDir;

    public function __construct(Database $db, string $storageDir)
    {
        $this->db = $db;
        $this->storageDir = $storageDir;
    }

    public function run(): void
    {
        mt_srand(20261128);
        $hash = AuthService::hash(self::DEMO_PASSWORD);

        $this->db->transaction(function () use ($hash) {
            // ---- School years
            $syPrev = $this->db->insert('INSERT INTO school_years (label, starts_on, ends_on, is_active) VALUES ("2025-2026", "2025-06-16", "2026-04-15", 0)');
            $syCur  = $this->db->insert('INSERT INTO school_years (label, starts_on, ends_on, is_active) VALUES ("2026-2027", "2026-06-15", "2027-04-09", 1)');

            // ---- Staff
            $admin   = $this->user('ictadmin', 'admin', 'Lorna', 'Villanueva', $hash, false);
            $santos  = $this->user('adviser.santos', 'adviser', 'Marites', 'Santos', $hash, false);
            $garcia  = $this->user('adviser.garcia', 'adviser', 'Ramon', 'Garcia', $hash, false);
            $reyes   = $this->user('teacher.reyes', 'teacher', 'Joanna', 'Reyes', $hash, false);
            $cruz    = $this->user('teacher.cruz', 'teacher', 'Paolo', 'Cruz', $hash, false);

            // ---- Subjects (JHS learning areas)
            foreach ([
                ['FIL', 'Filipino'], ['ENG', 'English'], ['MATH', 'Mathematics'], ['SCI', 'Science'],
                ['AP', 'Araling Panlipunan'], ['ESP', 'Edukasyon sa Pagpapakatao'],
                ['TLE', 'Technology and Livelihood Education'], ['MAPEH', 'MAPEH'],
            ] as [$code, $name]) {
                $this->subjects[$code] = $this->db->insert('INSERT INTO subjects (subject_code, subject_name) VALUES (?, ?)', [$code, $name]);
            }
            $teacherFor = [
                'FIL' => $reyes, 'ENG' => $reyes, 'SCI' => $reyes,
                'MATH' => $santos, 'ESP' => $santos,
                'AP' => $cruz, 'TLE' => $cruz, 'MAPEH' => $cruz,
            ];
            $teacherForG8 = $teacherFor;
            $teacherForG8['ESP'] = $garcia;
            $teacherForG8['MATH'] = $garcia;

            // ---- Sections
            $prevRizal = $this->section($syPrev, 9, 'Rizal', $santos);
            $curRizal  = $this->section($syCur, 10, 'Rizal', $santos);
            $curMabini = $this->section($syCur, 8, 'Mabini', $garcia);

            $prevMaps  = $this->mapAll($prevRizal, $teacherFor);
            $rizalMaps = $this->mapAll($curRizal, $teacherFor);
            $mabiniMaps = $this->mapAll($curMabini, $teacherForG8);

            // ---- Learners (synthetic)
            $g10 = [
                ['136500000001', 'Andrea', 'Dela Cruz', true, 95],
                ['136500000002', 'Benjie', 'Manalo', false, 91],
                ['136500000003', 'Carla', 'Bautista', true, 88],
                ['136500000004', 'Dominic', 'Ramos', true, 97],
                ['136500000005', 'Erika', 'Navarro', true, 84],
                ['136500000006', 'Francis', 'Aquino', true, 92],
            ];
            $g8 = [
                ['136500000011', 'Gabriel', 'Mendoza', true, 90],
                ['136500000012', 'Hannah', 'Torres', true, 86],
                ['136500000013', 'Isaac', 'Flores', true, 93],
                ['136500000014', 'Jasmine', 'Villareal', true, 89],
            ];
            $rizalLearners = [];
            foreach ($g10 as [$lrn, $fn, $ln, $changed, $base]) {
                $lid = $this->learner($lrn, $fn, $ln, $hash, !$changed);
                $rizalLearners[$lid] = $base;
                $this->enroll($lid, $prevRizal, $syPrev);
                $this->enroll($lid, $curRizal, $syCur);
            }
            $mabiniLearners = [];
            foreach ($g8 as [$lrn, $fn, $ln, $changed, $base]) {
                $lid = $this->learner($lrn, $fn, $ln, $hash, !$changed);
                $mabiniLearners[$lid] = $base;
                $this->enroll($lid, $curMabini, $syCur);
            }
            // One learner without enrollment for the roster "add by LRN" demo
            $this->learner('136500000099', 'Kevin', 'Pascual', $hash, false);

            // ---- Grades: previous year fully published
            $this->grades($rizalLearners, $prevMaps, $syPrev, [1, 2, 3, 4]);
            foreach ($prevMaps as $m) {
                for ($q = 1; $q <= 4; $q++) {
                    $this->lock($m['mapping_id'], $q, 'locked', $santos);
                }
            }

            // ---- Current year: Q1 published; Q2 mixed workflow states
            $this->grades($rizalLearners, $rizalMaps, $syCur, [1, 2]);
            $q2State = ['FIL' => 'locked', 'ENG' => 'locked', 'MATH' => 'locked', 'SCI' => 'submitted',
                        'AP' => 'locked', 'ESP' => 'locked', 'TLE' => 'draft', 'MAPEH' => 'returned'];
            foreach ($rizalMaps as $code => $m) {
                $this->lock($m['mapping_id'], 1, 'locked', $santos);
                $state = $q2State[$code];
                $this->lock($m['mapping_id'], 2, $state, $state === 'locked' ? $santos : null,
                    $state === 'returned' ? 'Please double-check the ratings of two learners.' : null);
            }
            // TLE Q2 is a partial draft: remove some ratings
            $this->db->exec('UPDATE quarterly_grades SET q2 = NULL WHERE subject_id = ? AND sy_id = ? AND learner_id IN (SELECT learner_id FROM enrollments WHERE section_id = ?) ORDER BY learner_id LIMIT 2',
                [$this->subjects['TLE'], $syCur, $curRizal]);

            $this->grades($mabiniLearners, $mabiniMaps, $syCur, [1]);
            foreach ($mabiniMaps as $m) {
                $this->lock($m['mapping_id'], 1, 'submitted', null);
            }

            // ---- Reviewers (synthetic PDFs)
            $reviewers = [
                ['MATH', 1, 'Quadratic Equations Reviewer', $santos],
                ['MATH', 2, 'Quadratic Functions Activity Sheet', $santos],
                ['MATH', 2, 'Rational Algebraic Expressions Practice', $santos],
                ['ENG', 1, 'Reading Comprehension: Philippine Literature', $reyes],
                ['ENG', 2, 'Argumentative Essay Writing Guide', $reyes],
                ['SCI', 1, 'Plate Tectonics Reviewer', $reyes],
                ['SCI', 2, 'Electromagnetic Spectrum Activity Sheet', $reyes],
                ['FIL', 1, 'Mga Akdang Pampanitikan sa Asya', $reyes],
                ['AP', 1, 'Kontemporaryong Isyu: Mga Hamong Pangkapaligiran', $cruz],
                ['TLE', 2, 'Computer Systems Servicing Basics', $cruz],
                ['MAPEH', 1, 'Music of Latin America Reviewer', $cruz],
                ['ESP', 1, 'Pagpapahalaga at Birtud', $santos],
                ['SCI', 3, 'Reproductive System Reviewer', $reyes],
            ];
            $revIds = [];
            foreach ($reviewers as [$code, $q, $title, $by]) {
                $revIds[] = $this->reviewer($this->subjects[$code], $q, $title, $by);
            }
            // An archived (superseded) version to show history handling
            $old = $this->reviewer($this->subjects['MATH'], 1, 'Quadratic Equations Reviewer (old version)', $santos);
            $this->db->exec('UPDATE reviewers SET archived_at = UTC_TIMESTAMP() WHERE rev_id = ?', [$old]);

            // ---- Some progress for the first demo learner
            $first = array_key_first($rizalLearners);
            foreach (array_slice($revIds, 0, 4) as $rid) {
                $this->db->exec('INSERT INTO reviewer_progress (learner_id, rev_id, is_completed, completed_at) VALUES (?, ?, 1, UTC_TIMESTAMP())', [$first, $rid]);
            }
            $this->db->exec('INSERT INTO reviewer_progress (learner_id, rev_id, is_completed, completed_at) VALUES (?, ?, 1, UTC_TIMESTAMP())', [$first, $old]);

            $this->db->exec('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, after_json) VALUES (?, "seed.run", "system", NULL, ?)',
                [$admin, json_encode(['note' => 'Synthetic development data loaded'])]);
        });
    }

    private function user(string $username, string $role, string $fn, string $ln, string $hash, bool $mustChange): int
    {
        return $this->db->insert(
            'INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password) VALUES (?, ?, ?, ?, ?, 1, ?)',
            [$username, $hash, $role, $fn, $ln, $mustChange ? 1 : 0]
        );
    }

    private function learner(string $lrn, string $fn, string $ln, string $hash, bool $mustChange): int
    {
        $uid = $this->user($lrn, 'learner', $fn, $ln, $hash, $mustChange);
        return $this->db->insert('INSERT INTO learners (user_id, lrn, first_name, last_name) VALUES (?, ?, ?, ?)', [$uid, $lrn, $fn, $ln]);
    }

    private function section(int $sy, int $grade, string $name, int $adviser): int
    {
        return $this->db->insert('INSERT INTO sections (sy_id, grade_level, name, adviser_id) VALUES (?, ?, ?, ?)', [$sy, $grade, $name, $adviser]);
    }

    /** @return array<string,array{mapping_id:int,subject_id:int}> */
    private function mapAll(int $section, array $teacherFor): array
    {
        $out = [];
        foreach ($this->subjects as $code => $sid) {
            $mid = $this->db->insert('INSERT INTO section_subjects (section_id, subject_id, teacher_id) VALUES (?, ?, ?)', [$section, $sid, $teacherFor[$code]]);
            $out[$code] = ['mapping_id' => $mid, 'subject_id' => $sid];
        }
        return $out;
    }

    private function enroll(int $learner, int $section, int $sy): void
    {
        $this->db->insert('INSERT INTO enrollments (learner_id, section_id, sy_id) VALUES (?, ?, ?)', [$learner, $section, $sy]);
    }

    private function grades(array $learners, array $maps, int $sy, array $quarters): void
    {
        foreach ($learners as $lid => $base) {
            foreach ($maps as $m) {
                $vals = [null, null, null, null];
                foreach ($quarters as $q) {
                    $vals[$q - 1] = max(75, min(99, $base + mt_rand(-4, 4)));
                }
                $this->db->exec(
                    'INSERT INTO quarterly_grades (learner_id, subject_id, sy_id, q1, q2, q3, q4) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$lid, $m['subject_id'], $sy, ...$vals]
                );
            }
        }
    }

    private function lock(int $mapping, int $q, string $status, ?int $by, ?string $reason = null): void
    {
        $this->db->exec(
            'INSERT INTO grade_locks (mapping_id, quarter, status, submitted_at, locked_at, locked_by, reason)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $mapping, $q, $status,
                in_array($status, ['submitted', 'locked', 'returned'], true) ? gmdate('Y-m-d H:i:s') : null,
                $status === 'locked' ? gmdate('Y-m-d H:i:s') : null,
                $status === 'locked' ? $by : null,
                $reason,
            ]
        );
    }

    private function reviewer(int $subjectId, int $quarter, string $title, int $by): int
    {
        $pdf = self::makePdf($title, [
            "Quarter $quarter reviewer - synthetic demo content",
            'Generated for development and testing only.',
            '1. Read each item carefully.',
            '2. Answer the practice questions in your notebook.',
            '3. Check your answers with your teacher.',
        ]);
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0750, true);
        }
        $name = bin2hex(random_bytes(16)) . '.pdf';
        file_put_contents($this->storageDir . '/' . $name, $pdf);
        $orig = preg_replace('/[^A-Za-z0-9]+/', '-', $title) . '.pdf';
        return $this->db->insert(
            'INSERT INTO reviewers (subject_id, quarter, title, file_path, uploaded_by, file_size, original_filename, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [$subjectId, $quarter, $title, $name, $by, strlen($pdf), $orig]
        );
    }

    /** Builds a small, valid single-page PDF with Helvetica text. */
    public static function makePdf(string $title, array $lines): string
    {
        $escape = static fn (string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', '?', $s));
        $stream = "BT /F1 20 Tf 72 740 Td (" . $escape($title) . ") Tj ET\n";
        $y = 700;
        foreach ($lines as $l) {
            $stream .= "BT /F1 12 Tf 72 $y Td (" . $escape($l) . ") Tj ET\n";
            $y -= 22;
        }
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= sprintf("%010d 00000 n \n", $off);
        }
        $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $out;
    }
}
