<?php

namespace App\Console\Commands;

use App\Models\CareerRole;
use App\Models\JobPosting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExtractJobSkills extends Command
{
    // Nama command yang akan ditaip dalam terminal: php artisan jobs:extract-skills
    protected $signature = 'jobs:extract-skills';

    protected $description = 'Extract canonical IT skills from job postings and compute role skill weights';

    public function handle(): int
    {
        // =====================================================================
        // STEP 1: Load Predefined Skill Dictionary + Synonyms from PostgreSQL
        // (Literature Basis: Dictionary-Based Extraction & Synonym Mapping -
        //  Bernhard & Russmann, 2024; Menezes et al., 2026)
        // =====================================================================
        // Join 'skills_synonyms' dengan 'skills' supaya setiap alias (cth: 'k8s', 'postgres')
        // terus tahu parent 'skill_id' yang sah (cth: Kubernetes, PostgreSQL).
        $synonyms = DB::table('skills_synonyms')
            ->join('skills', 'skills_synonyms.skill_id', '=', 'skills.skill_id')
            ->select('skills_synonyms.synonym_text', 'skills.skill_id', 'skills.skill_name')
            ->get();

        // Guard clause: pastikan user dah seed table 'skills' dan 'skills_synonyms' dulu 
        if ($synonyms->isEmpty()) {
            $this->error('No skills/synonyms found! Run: php artisan db:seed --class=SkillSeeder');
            return self::FAILURE;
        }

        // Ambil semua job postings dari table 'job_postings'
        $postings = JobPosting::all();
        if ($postings->isEmpty()) {
            $this->error('No job postings found! Run: php artisan jobs:fetch --all');
            return self::FAILURE;
        }

        // =====================================================================
        // STEP 2: Pre-compile Safe Regex Patterns (Once before looping)
        // =====================================================================
        // regex (regular expression) ni mcam ctrl + F yang lebih advanced, 
        // boleh match pattern perkataan dengan case-insensitive, whole-word-only, dan escape simbol khas.
        // Kenapa compile awal-awal? Supaya system laju dan tak ulang compile regex setiap kali nak fetch job postings dari table 'job_postings'.
        $compiledPatterns = [];
        foreach ($synonyms as $row) {
            // preg_quote() escape simbol khas regex macam '+', '#', '.', '/' dalam 'c++', 'c#', '.net', 'ci/cd'
            $escaped = preg_quote($row->synonym_text, '/');

            // Negative lookbehind (?<![a-z0-9_]) & lookahead (?![a-z0-9_]):
            // Pastikan perkataan match sebagai standalone term (cth: 'sit' tak match dalam 'website',
            // 'iam' tak match dalam 'William'), sambil benarkan simbol seperti 'c#' dan '.net'.
            $pattern = '/(?<![a-z0-9_])' . $escaped . '(?![a-z0-9_])/i';
            //sebelum perkataan ni /(?<![a-z0-9_]) takde huruf, nombor, underscore

            // Special rule untuk 'java': elak 'java' daripada match perkataan 'javascript'
            if ($row->synonym_text === 'java') {
                $pattern = '/(?<![a-z0-9_])java(?!script)(?![a-z0-9_])/i'; 
                // == check value tapi tak check datatype
                // === check value sekali ngan datatype
            }

            $compiledPatterns[] = [
                'skill_id' => $row->skill_id,
                'pattern'  => $pattern,
            ];
        }

        $this->info("Extracting skills across {$postings->count()} job postings using {$synonyms->count()} synonyms..."); 

        $totalLinks = 0;

        // =====================================================================
        // STEP 3: Scan Every Job Posting & Save Normalized Skills (`job_posting_skill')
        // =====================================================================
        foreach ($postings as $posting) {
            // Gabungkan job_title + job_description supaya skill dalam tajuk jawatan pun dikira
            $text = ($posting->job_title ?? '') . "\n" . ($posting->job_description ?? '');

            // Guna associative array ($matchedSkillIds[$id] = true) sebagai Set untuk auto-deduplicate:
            // Kalau satu job sebut 'postgres' 3 kali dan 'postgresql' 2 kali, ia tetap dikira SEKALI sahaja (binary indicator = 1) 
            $matchedSkillIds = [];

            foreach ($compiledPatterns as $item) {
                if (preg_match($item['pattern'], $text)) {
                    $matchedSkillIds[$item['skill_id']] = true;
                }
            }

            // Ambil senarai unique skill_id sahaja
            $skillIds = array_keys($matchedSkillIds);

            // sync() compare existing skill_ids in pivot table 'job_posting_skills' and update accordingly
            // kalau skill_ids baru, insert; jika skill_ids lama dah tak match, delete;
            // sync() pun handle duplicate skill_ids secara automatik
            $posting->skills()->sync($skillIds);
            $totalLinks += count($skillIds);
        }

        $this->info("Linked {$totalLinks} total job-skill pairs into 'job_posting_skills'.");

        // =====================================================================
        // STEP 4: Compute Role Skill Frequencies (`role_skills` table)
        // (Literature Basis: Frequency-Based Skill Weighting - Calderón & Rassier, 2022, Section 2.7.1)
        // Formula: p_omega = sum( 1(y_j) ) / L_omega
        // =====================================================================
        $this->info("Calculating role-level skill weights in 'role_skills'...");

        // withCount('jobPostings') terus kira L_omega (jumlah job postings bagi setiap career role)
        $roles = CareerRole::withCount('jobPostings')->get();

        foreach ($roles as $role) {
            // L_omega = Total number of job advertisements for occupation (role) omega
            $totalJobsForRole = $role->job_postings_count;

            // Padam rekod lama bagi role ini supaya pengiraan sentiasa fresh setiap kali command dijalankan
            DB::table('role_skills')->where('role_id', $role->role_id)->delete();

            // Elak division by zero kalau ada role yang tiada job posting langsung
            if ($totalJobsForRole === 0) {
                continue;
            }

            // Kira sum( 1(y_j) ) = bilangan job postings unik dalam role ini yang mengandungi skill tersebut
            $skillCounts = DB::table('job_posting_roles')
                ->join('job_posting_skills', 'job_posting_roles.posting_id', '=', 'job_posting_skills.posting_id')
                ->where('job_posting_roles.role_id', $role->role_id)
                ->select('job_posting_skills.skill_id', DB::raw('COUNT(DISTINCT job_posting_skills.posting_id) as posting_count'))
                ->groupBy('job_posting_skills.skill_id')
                ->get();

            $insertRows = [];
            foreach ($skillCounts as $stat) {
                // Formula Calderón & Rassier (2022):
                // frequency_weight = posting_count / totalJobsForRole (dibundarkan kepada 4 tempat perpuluhan)
                $weight = round($stat->posting_count / $totalJobsForRole, 4);

                $insertRows[] = [
                    'role_id'          => $role->role_id,
                    'skill_id'         => $stat->skill_id,
                    'posting_count'    => $stat->posting_count, // Numerator: sum( 1(y_j) )
                    'frequency_weight' => $weight,              // Result: p_omega (antara 0.0000 hingga 1.0000)
                ];
            }

            // Bulk insert semua skill weights untuk role ni sekaligus (lagi laju daripada insert satu-satu)
            if (! empty($insertRows)) {
                DB::table('role_skills')->insert($insertRows);
            }

            $this->line("  -> [{$role->role_name}] ({$totalJobsForRole} jobs): mapped " . count($insertRows) . " weighted skills.");
        }

        $this->info("\nDONE! Skill extraction and role weight calculation complete.");
        return self::SUCCESS;
    }
}