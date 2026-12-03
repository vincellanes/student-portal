<?php
declare(strict_types=1);

/**
 * LARGE SYNTHETIC school demo (1 school year, 5 sections x 30 learners, 7 subjects, 7 teaching staff).
 * All names and LRNs are fictitious. Never run against a production database
 * (bin/seed.php and the setup page refuse in production). Deterministic: same data every run.
 */

use App\Core\Database;
use App\Services\AuthService;

require_once __DIR__ . '/DevSeeder.php';

final class SchoolDemoSeeder
{
    public const SECTION_COUNT = 5;
    public const PER_SECTION = 30;

    /** section key => [grade, name, adviser username, SS code used in the LRN] */
    public const SECTIONS = [
        1 => [7, 'Rizal', 'adviser.santos'],
        2 => [8, 'Mabini', 'adviser.garcia'],
        3 => [9, 'Bonifacio', 'adviser.villanueva'],
        4 => [10, 'Luna', 'adviser.mendoza'],
        5 => [10, 'Jacinto', 'adviser.aquino'],
    ];

    private const STAFF = [
        // username, role, first, last, subject taught
        ['adviser.santos', 'adviser', 'Marites', 'Santos', 'MATH'],
        ['adviser.garcia', 'adviser', 'Ramon', 'Garcia', 'ESP'],
        ['adviser.villanueva', 'adviser', 'Elena', 'Villanueva', 'AP'],
        ['adviser.mendoza', 'adviser', 'Ricardo', 'Mendoza', 'SCI'],
        ['adviser.aquino', 'adviser', 'Teresita', 'Aquino', 'FIL'],
        ['teacher.reyes', 'teacher', 'Joanna', 'Reyes', 'ENG'],
        ['teacher.cruz', 'teacher', 'Paolo', 'Cruz', 'MAPEH'],
    ];

    private const SUBJECTS = [
        'FIL' => 'Filipino', 'ENG' => 'English', 'MATH' => 'Mathematics', 'SCI' => 'Science',
        'AP' => 'Araling Panlipunan', 'ESP' => 'Edukasyon sa Pagpapakatao', 'MAPEH' => 'MAPEH',
    ];

    private const FIRST = [
        'Juan', 'Maria', 'Jose', 'Angelica', 'Miguel', 'Katrina', 'Carlo', 'Bianca', 'Rafael', 'Camille',
        'Gabriel', 'Nicole', 'Joshua', 'Danica', 'Mark', 'Kimberly', 'John Paul', 'Shaira', 'Christian', 'Trisha',
        'Daniel', 'Alyssa', 'Jericho', 'Mikaela', 'Adrian', 'Patricia', 'Vincent', 'Joanna', 'Lance', 'Hazel',
        'Kyle', 'Jhoanna', 'Renzo', 'Princess', 'Ethan', 'Samantha', 'Nathan', 'Ysabel', 'Aldrin', 'Czarina',
        'Emmanuel', 'Lorraine', 'Bryan', 'Denise', 'Francis', 'Aira', 'Harvey', 'Jazmine', 'Ivan', 'Louise',
        'Marco', 'Rhea', 'Neil', 'Sophia', 'Paolo', 'Clarisse', 'Russell', 'Mariel', 'Tristan', 'Eunice',
    ];

    private const LAST = [
        'Dela Cruz', 'Garcia', 'Reyes', 'Ramos', 'Mendoza', 'Santos', 'Flores', 'Gonzales', 'Bautista', 'Villanueva',
        'Fernandez', 'Cruz', 'De Guzman', 'Lopez', 'Perez', 'Castillo', 'Francisco', 'Rivera', 'Aquino', 'Castro',
        'Sanchez', 'Torres', 'De Leon', 'Domingo', 'Martinez', 'Rodriguez', 'Santiago', 'Soriano', 'Delos Santos', 'Diaz',
        'Hernandez', 'Tolentino', 'Valdez', 'Ramirez', 'Morales', 'Mercado', 'Tan', 'Aguilar', 'Navarro', 'Manalo',
        'Pascual', 'Salazar', 'Corpuz', 'Gutierrez', 'Marquez', 'Dizon', 'Evangelista', 'Velasco', 'Pangilinan', 'Alvarez',
        'Padilla', 'Estrada', 'Macaraeg', 'Concepcion', 'Lacson', 'Magsaysay', 'Panganiban', 'Bernardo', 'Cabrera', 'Ocampo',
    ];

    /** [quarter, title] per subject: 3 reviewers each (Q1-Q3). */
    private const REVIEWERS = [
        'FIL' => [[1, 'Mga Akdang Pampanitikan sa Asya'], [2, 'Pang-abay at Pang-uri: Gabay sa Pag-aaral'], [3, 'Noli Me Tangere: Buod at Pagsusuri']],
        'ENG' => [[1, 'Reading Comprehension: Philippine Literature'], [2, 'Argumentative Essay Writing Guide'], [3, 'Grammar Review: Modals and Conditionals']],
        'MATH' => [[1, 'Quadratic Equations Reviewer'], [2, 'Rational Algebraic Expressions Practice'], [3, 'Geometry: Triangles and Congruence']],
        'SCI' => [[1, 'Plate Tectonics Reviewer'], [2, 'Electromagnetic Spectrum Activity Sheet'], [3, 'Reproductive System Reviewer']],
        'AP' => [[1, 'Kontemporaryong Isyu: Mga Hamong Pangkapaligiran'], [2, 'Ekonomiks: Demand at Supply'], [3, 'Kasaysayan ng Pilipinas: Rebolusyong 1896']],
        'ESP' => [[1, 'Pagpapahalaga at Birtud'], [2, 'Mga Karapatan at Tungkulin ng Mamamayan'], [3, 'Moral Decision-Making Guide']],
        'MAPEH' => [[1, 'Music of Latin America Reviewer'], [2, 'Philippine Folk Dances Study Guide'], [3, 'Health: First Aid and Safety Basics']],
    ];

    /** Summary filled by run(). */
    public array $summary = [];

    private Database $db;
    private string $storageDir;

    public function __construct(Database $db, string $storageDir)
    {
        $this->db = $db;
        $this->storageDir = $storageDir;
    }

    public function run(): void
    {
        mt_srand(20261201);
        $hash = AuthService::hash(DevSeeder::DEMO_PASSWORD);   // hashed once, reused for every account
        $pdo = $this->db->pdo();

        $this->db->transaction(function () use ($hash, $pdo) {
            $sy = $this->db->insert('INSERT INTO school_years (label, starts_on, ends_on, is_active) VALUES ("2026-2027", "2026-06-15", "2027-04-09", 1)');

            // ---- Staff
            $admin = $this->user('ictadmin', 'admin', 'Lorna', 'Bernardo', $hash);
            $staff = [];
            foreach (self::STAFF as [$un, $role, $fn, $ln, $subj]) {
                $staff[$un] = ['id' => $this->user($un, $role, $fn, $ln, $hash), 'subject' => $subj];
            }
            $teacherFor = [];
            foreach ($staff as $s) {
                $teacherFor[$s['subject']] = $s['id'];
            }

            // ---- Subjects
            $subjects = [];
            foreach (self::SUBJECTS as $code => $name) {
                $subjects[$code] = $this->db->insert('INSERT INTO subjects (subject_code, subject_name) VALUES (?, ?)', [$code, $name]);
            }

            // ---- Sections and mappings
            $sections = [];   // key => [id, adviser, maps[code]=mapping_id]
            foreach (self::SECTIONS as $key => [$grade, $name, $adv]) {
                $sid = $this->db->insert('INSERT INTO sections (sy_id, grade_level, name, adviser_id) VALUES (?, ?, ?, ?)', [$sy, $grade, $name, $staff[$adv]['id']]);
                $maps = [];
                foreach ($subjects as $code => $subId) {
                    $maps[$code] = $this->db->insert('INSERT INTO section_subjects (section_id, subject_id, teacher_id) VALUES (?, ?, ?)', [$sid, $subId, $teacherFor[$code]]);
                }
                $sections[$key] = ['id' => $sid, 'adviser' => $staff[$adv]['id'], 'maps' => $maps];
            }

            // ---- Learners (unique synthetic names)
            $used = [];
            $learners = [];   // key => list of [learner_id, ability]
            $insUser = $pdo->prepare('INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password) VALUES (?, ?, "learner", ?, ?, 1, 0)');
            $insLrn = $pdo->prepare('INSERT INTO learners (user_id, lrn, first_name, last_name) VALUES (?, ?, ?, ?)');
            $insEnr = $pdo->prepare('INSERT INTO enrollments (learner_id, section_id, sy_id) VALUES (?, ?, ?)');
            foreach ($sections as $key => $sec) {
                for ($n = 1; $n <= self::PER_SECTION; $n++) {
                    do {
                        $fn = self::FIRST[mt_rand(0, count(self::FIRST) - 1)];
                        $ln = self::LAST[mt_rand(0, count(self::LAST) - 1)];
                    } while (isset($used["$fn|$ln"]));
                    $used["$fn|$ln"] = true;
                    $lrn = sprintf('1365010%02d%03d', $key, $n);
                    $insUser->execute([$lrn, $hash, $fn, $ln]);
                    $uid = (int) $pdo->lastInsertId();
                    $insLrn->execute([$uid, $lrn, $fn, $ln]);
                    $lid = (int) $pdo->lastInsertId();
                    $insEnr->execute([$lid, $sec['id'], $sy]);
                    $ability = max(76, min(98, $this->normal(84.0, 4.7)));
                    $learners[$key][] = [$lid, $ability];
                }
            }

            // ---- Grades and lock states
            $stateQ2 = [];   // "key:code" => [status, reason]
            foreach (array_keys(self::SUBJECTS) as $code) {
                $stateQ2['5:' . $code] = ['submitted', null];
            }
            $stateQ2['3:ENG'] = ['returned', 'Please re-check the written-work scores of several learners before resubmitting.'];
            $stateQ2['4:AP'] = ['returned', 'Two ratings look inconsistent with the performance tasks. Please review and resubmit.'];
            $stateQ2['1:ENG'] = ['draft', null];
            $stateQ2['3:MAPEH'] = ['draft', null];

            $insGrade = $pdo->prepare('INSERT INTO quarterly_grades (learner_id, subject_id, sy_id, q1, q2, q3, q4) VALUES (?, ?, ?, ?, ?, NULL, NULL)');
            $insLock = $pdo->prepare('INSERT INTO grade_locks (mapping_id, quarter, status, submitted_at, submitted_by, locked_at, locked_by, reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($sections as $key => $sec) {
                foreach ($subjects as $code => $subId) {
                    $offset = null;
                    $st = $stateQ2["$key:$code"] ?? ['locked', null];
                    foreach ($learners[$key] as $i => [$lid, $ability]) {
                        $subOff = mt_rand(-3, 3);
                        $q1 = max(70, min(99, $ability + $subOff + mt_rand(-3, 3)));
                        $q2 = max(70, min(99, $ability + $subOff + mt_rand(-3, 3)));
                        if ($st[0] === 'draft' && $i >= 20) {
                            $q2 = null;
                        }
                        $insGrade->execute([$lid, $subId, $sy, $q1, $q2]);
                    }
                    $mid = $sec['maps'][$code];
                    $teacher = $teacherFor[$code];
                    $adv = $sec['adviser'];
                    $insLock->execute([$mid, 1, 'locked', '2026-09-04 08:30:00', $teacher, '2026-09-08 02:15:00', $adv, null]);
                    [$status, $reason] = $st;
                    $insLock->execute([
                        $mid, 2, $status,
                        $status === 'draft' ? null : '2026-11-20 07:45:00',
                        $status === 'draft' ? null : $teacher,
                        $status === 'locked' ? '2026-11-24 03:10:00' : null,
                        $status === 'locked' ? $adv : null,
                        $reason,
                    ]);
                }
            }

            // ---- Reviewers
            $revIds = [];
            foreach (self::REVIEWERS as $code => $items) {
                foreach ($items as [$q, $title]) {
                    $replaces = null;
                    if ($code === 'MATH' && $q === 1) {
                        $old = $this->reviewer($subjects[$code], 1, 'Quadratic Equations Reviewer (old version)', $teacherFor[$code], null);
                        $this->db->exec('UPDATE reviewers SET archived_at = UTC_TIMESTAMP() WHERE rev_id = ?', [$old]);
                        $replaces = $old;
                    }
                    $revIds[] = $this->reviewer($subjects[$code], $q, $title, $teacherFor[$code], $replaces);
                }
            }

            // ---- Reviewer progress (~35% completed, deterministic)
            $rows = [];
            foreach ($learners as $list) {
                foreach ($list as [$lid]) {
                    foreach ($revIds as $rid) {
                        if (mt_rand(1, 100) <= 35) {
                            $rows[] = [$lid, $rid];
                        }
                    }
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                $sql = 'INSERT INTO reviewer_progress (learner_id, rev_id, is_completed, completed_at) VALUES '
                    . implode(',', array_fill(0, count($chunk), '(?, ?, 1, UTC_TIMESTAMP())'));
                $this->db->exec($sql, array_merge(...$chunk));
            }

            $this->db->exec('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, after_json) VALUES (?, "seed.run", "system", NULL, ?)',
                [$admin, json_encode(['note' => 'Synthetic school demo data loaded'])]);
        });
    }

    /** LRN of the first learner in each section (key 1..5). */
    public static function firstLrn(int $sectionKey): string
    {
        return sprintf('1365010%02d%03d', $sectionKey, 1);
    }

    private function normal(float $mean, float $sd): int
    {
        $u1 = (mt_rand(1, 1000000)) / 1000001;
        $u2 = (mt_rand(1, 1000000)) / 1000001;
        return (int) round($mean + $sd * sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2));
    }

    private function user(string $username, string $role, string $fn, string $ln, string $hash): int
    {
        return $this->db->insert(
            'INSERT INTO users (username, password_hash, role, first_name, last_name, is_active, must_change_password) VALUES (?, ?, ?, ?, ?, 1, 0)',
            [$username, $hash, $role, $fn, $ln]
        );
    }

    private function reviewer(int $subjectId, int $quarter, string $title, int $by, ?int $replaces): int
    {
        $pdf = DevSeeder::makePdf($title, [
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
            'INSERT INTO reviewers (subject_id, quarter, title, file_path, uploaded_by, file_size, original_filename, created_at, replaces_rev_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?)',
            [$subjectId, $quarter, $title, $name, $by, strlen($pdf), $orig, $replaces]
        );
    }
}
