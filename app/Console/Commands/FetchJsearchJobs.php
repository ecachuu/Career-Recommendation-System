<?php

namespace App\Console\Commands;

use App\Models\CareerRole;
use App\Models\JobPosting;
use Illuminate\Console\Command; //untuk bagi command line interface (CLI) dalam Laravel
use Illuminate\Support\Carbon; //date/time helper to parse timestamps and get current time (now())
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http; //built-in HTTP client to send GET requests to external APIS - JSearch API
use Throwable;

class FetchJSearchJobs extends Command //dia tukar normal PHP class jadi Laravel Command class, so boleh run command line interface (CLI) dalam Laravel
{
    /**
     * Command signature:
     * - `php artisan jobs:fetch`              -> fetches jobs posted in the last 7 days ('week')
     * - `php artisan jobs:fetch --all`        -> fetches all active jobs ('all')
     * - `php artisan jobs:fetch --schedule=1` -> links this run to schedule_id in retrieval_logs
     * php artisan schedule: work
     */
    protected $signature = 'jobs:fetch
                            {--all : Fetch all active jobs instead of only the past week}
                            {--schedule= : Optional schedule_id from retrieval_schedules}';
    // sebab --all duduk dalam {}, means that dia optional/boolean truefalse switch
    //kalau type php artisan jobs:fetch --all, dia akan fetch all active jobs
    //kalau type php artisan jobs:fetch, dia akan fetch only the past week jobs

    protected $description = 'Fetch Malaysian IT job postings from JSearch API for all 10 CareerCompass roles';

    /**
     * All 10 CareerCompass roles mapped to their Malaysian JSearch search queries
     */
    protected array $searchQueries = [ //belah kiri role_name dalam career_roles, kena match exactly. belah kanan tu search phrase system pakai untuk send dekat JSearch API
        // Branch 1: Software Development and Testing
        'Software Developer'        => 'Software Developer OR Software Engineer in Malaysia',
        'Software QA Engineer'      => 'Software QA Engineer OR Quality Assurance Tester in Malaysia',

        // Branch 2: Data and Artificial Intelligence
        'Data Analyst'              => 'Data Analyst OR Business Intelligence Analyst in Malaysia',
        'Machine Learning Engineer' => 'Machine Learning Engineer OR AI Engineer in Malaysia',

        // Branch 3: Cybersecurity
        'Cybersecurity Analyst'     => 'Cybersecurity Analyst OR SOC Analyst OR Information Security Analyst in Malaysia',
        'Penetration Tester'        => 'Penetration Tester OR Ethical Hacker OR Vulnerability Assessment OR Red Team in Malaysia',

        // Branch 4: IT Infrastructure and Cloud
        'Network Administrator'     => 'Network Administrator OR Network Engineer in Malaysia',
        'Cloud Engineer'            => 'Cloud Engineer OR Cloud Infrastructure Engineer in Malaysia',

        // Branch 5: Enterprise Systems and IT Consulting (NEW)
        'ERP Consultant'            => 'ERP Consultant OR SAP Consultant OR ERP Implementation in Malaysia',
        'IT Business Analyst'       => 'IT Business Analyst OR Systems Analyst OR IT Consultant in Malaysia',
    ];

    // =========================================================================
    // [ADDED FOR RELIABILITY - 1/3]: Scam & Spam Red-Flag Keywords
    // Kalau job title atau description ada perkataan bawah ni, system akan skip
    // =========================================================================
    protected array $spamKeywords = [
        'whatsapp only',
        'telegram only',
        'registration fee',
        'upfront payment',
        'deposit required',
        'easy money',
        'earn rm',
        'part time data entry',
        'work from home earn',
        'no experience high income',
        'network marketing',
        'mlm',
    ];

    public function handle(): int //return type int means dia akan return integer value, which is the exit code of the command (0 for success, 1 for failure)
    {
        // =====================================================================
        // [ADDED FOR RETRIEVAL_LOGS]: Start tracking this run in PostgreSQL
        // =====================================================================
        // Check kalau --schedule=X passed from scheduler; kalau takde, ambik active schedule_id dari table retrieval_schedules
        $scheduleId = $this->option('schedule');
        if (empty($scheduleId)) {
            $scheduleId = DB::table('retrieval_schedules')
                ->where('is_active', true)
                ->value('schedule_id');
        }

        // Insert satu row baru dengan status 'running' dalam retrieval_logs sebelum mula fetch
        $logId = DB::table('retrieval_logs')->insertGetId([
            'started_at'         => now(),
            'completed_at'       => null,
            'status'             => 'running',
            'postings_retrieved' => 0,
            'error_message'      => null,
            'schedule_id'        => $scheduleId, // boleh NULL kalau manual run sebelum admin set schedule
        ], 'retrieval_log_id');

        try {
            // Load RapidAPI key from config/services.php (which reads JSEARCH_API_KEY from .env)
            $apiKey  = config('services.jsearch.key');
            $apiHost = config('services.jsearch.host', 'jsearch.p.rapidapi.com');

            if (empty($apiKey)) {
                throw new \RuntimeException('JSEARCH_API_KEY is missing! Check your .env and config/services.php.');
            }

            // Load all 10 seeded roles from PostgreSQL `career_roles` table
            $roles = CareerRole::all();

            if ($roles->isEmpty()) {
                throw new \RuntimeException('No career roles found in database. Run: php artisan db:seed --class=CareerRoleSeeder');
            }

            //untuk check if user passed --all option when running the command, if yes then fetch all active jobs, else fetch only jobs posted in the last 7 days
            if ($this->option('all')) {
                $datePosted = 'all';
            } else {
                $datePosted = 'week';
            }
            //can also be written as: $datePosted = $this->option('all') ? 'all' : 'week'; -- ni shorthand if/else statement
            // ? maksud dia true/false, ?? maksud dia dia exist and not null ke tak
            $this->info("Starting Malaysian IT job retrieval for {$roles->count()} roles (date_posted={$datePosted})...");
            $totalLinked = 0; //a counter to keep track of how many job-role links were saved by the end
            $failedRoles = []; //simpan error message kalau mana-mana role gagal fetch

            foreach ($roles as $role) { //loop through each role in the career_roles table one by one
                $query = $this->searchQueries[$role->role_name] ?? "{$role->role_name} in Malaysia";
                // ?? maksud dia pakai left side kalau exist, otherwise pakai right side.
                //contoh kalau admin add 'game developer' aka yang takde dalam predefined searchQueries array, then dia akan pakai default query "Game Developer in Malaysia" instead of throwing error, so game developer role will still be processed and saved into job_postings table, just that the search query will be less accurate than the predefined ones
                $this->line("\nFetching [{$role->role_name}] -> \"{$query}\""); //prints text kaler putih, also in terminal

                // Send GET request to JSearch API (country=my, num_pages=2 -> up to 20 jobs per role)
                try {
                    $response = Http::withHeaders([
                        'X-RapidAPI-Key'  => $apiKey,
                        'X-RapidAPI-Host' => $apiHost,
                        'Accept'          => 'application/json',
                    ])
                    ->timeout(60) // tunggu sehingga 60 saat sebelum timeout
                    ->retry(2, 2000, throw: false) // cuba semula 2 kali (selang 2 saat) kalau API slow/hiccup
                    ->get('https://jsearch.p.rapidapi.com/search-v2', [
                        'query'       => $query,
                        'country'     => 'my',
                        'date_posted' => $datePosted,
                        'num_pages'   => '2', // num of pages to fetch (10 jobs per page, so 2 pages = up to 20 jobs per role)
                    ]);
                } catch (Throwable $e) {
                    $msg = "{$role->role_name}: {$e->getMessage()}";
                    $this->error("  [CONNECTION TIMEOUT/ERROR] {$msg}");
                    $failedRoles[] = $msg;
                    sleep(2);
                    continue;
                }

                if (! $response->successful()) {
                    $msg = "{$role->role_name}: HTTP {$response->status()} - " . substr($response->body(), 0, 120);
                    $this->error("  [API ERROR {$response->status()}] " . substr($response->body(), 0, 120));
                    $failedRoles[] = $msg;
                    sleep(2);
                    continue;
                }

                $rawData  = $response->json('data', []); //convert JSON response to PHP array, and if 'data' key doesn't exist, return empty array instead of throwing error
                $jobsList = $rawData['jobs'] ?? $rawData['results'] ?? (is_array($rawData) ? $rawData : []);

                $countForRole = 0; //count how many valid jobs were saved for the single role in this iteration of the loop, so we can print it out at the end of the loop

                // =================================================================
                // [ADDED FOR RELIABILITY - 2/3]: Counter untuk job yang kena reject
                // =================================================================
                $skippedCount = 0;

                foreach ($jobsList as $job) { //loop through each job in the jobs list one by one
                    if (! is_array($job)) {
                        continue;
                    }

                    $jsearchId = $job['job_id'] ?? $job['id'] ?? null; //extract jsearch_job_id from the job array, if not exist then set to null
                    if (empty($jsearchId)) {
                        continue;
                    }

                    // =============================================================
                    // [ADDED FOR RELIABILITY - 3/3]: Legitimacy & Duplicate Filter
                    // =============================================================
                    $jobTitle       = trim($job['job_title'] ?? '');
                    $jobEmployer    = trim($job['employer_name'] ?? '');
                    $jobDescription = trim($job['job_description'] ?? '');
                    $jobApplyLink   = trim($job['job_apply_link'] ?? '');

                    // 1. Mesti ada job title dan nama company (kalau kosong = skip)
                    if (empty($jobTitle) || empty($jobEmployer)) {
                        $skippedCount++;
                        continue;
                    }

                    // 2. Mesti ada valid apply URL yang start dengan http/https
                    if (empty($jobApplyLink) || ! str_starts_with($jobApplyLink, 'http')) {
                        $skippedCount++;
                        continue;
                    }

                    // 3. Description mesti sekurang-kurangnya 150 huruf (elak post kosong/scam & pastikan ada text untuk skill extraction)
                    if (strlen($jobDescription) < 150) {
                        $skippedCount++;
                        continue;
                    }

                    // 4. Check kalau title atau description ada scam/MLM keywords
                    $combinedText = strtolower($jobTitle . ' ' . $jobDescription);
                    $isSpam = false;

                    foreach ($this->spamKeywords as $badWord) {
                        if (str_contains($combinedText, $badWord)) {
                            $isSpam = true;
                            break;
                        }
                    }

                    if ($isSpam) {
                        $skippedCount++;
                        continue;
                    }

                    // 5. Elak duplicate repost: company sama + job title sama tapi jsearch_job_id berbeza
                    $duplicateRepost = JobPosting::where('job_title', $jobTitle)
                        ->where('job_employer', $jobEmployer)
                        ->where('jsearch_job_id', '!=', $jsearchId)
                        ->exists();

                    if ($duplicateRepost) {
                        $skippedCount++;
                        continue;
                    }
                    // =============================================================
                    // [END OF ADDED RELIABILITY - 3/3]
                    // =============================================================

                    // Parse posted_at if available; otherwise stays NULL (safe since column is nullable)
                    $postedAt = null;
                    if (! empty($job['job_posted_at_datetime_utc'])) {
                        $postedAt = Carbon::parse($job['job_posted_at_datetime_utc']);
                    } elseif (! empty($job['job_posted_at_timestamp'])) {
                        $postedAt = Carbon::createFromTimestamp($job['job_posted_at_timestamp']);
                    }

                    // Upsert job into `job_postings` (prevents duplicates across weekly runs)
                    $posting = JobPosting::updateOrCreate(
                        ['jsearch_job_id' => $jsearchId], //check postgreSQL to see if jsearch_job_id already exists in job_postings table, if yes then update the existing record, if not then create a new record
                        [
                            'job_title'       => $jobTitle,
                            'job_employer'    => $jobEmployer,
                            'job_city'        => $job['job_city'] ?? null,
                            'job_country'     => $job['job_country'] ?? 'MY',
                            'job_apply_link'  => $jobApplyLink,
                            'job_description' => $jobDescription,
                            'posted_at'       => $postedAt,
                            'retrieved_at'    => now(),
                        ] //if already exist, update the existing record with these values, if not then create a new record with these values
                    );

                    // if the exact same jobs appear under both 'Software Developer' and 'Software QA Engineer', then the job_postings table will only have 1 record for that job, but it will be linked to both roles in the pivot table job_posting_roles. This is because we are using updateOrCreate() to prevent duplicates across weekly runs, and then using syncWithoutDetaching() to link the job to multiple roles without removing existing links.
                    $posting->careerRoles()->syncWithoutDetaching([$role->role_id]);

                    $countForRole++;
                    $totalLinked++; //total for whole 10 roles, not just this single role in the loop
                }

                $this->info("  -> Saved & linked {$countForRole} legit jobs for '{$role->role_name}' (skipped {$skippedCount} low-quality/duplicate).");
                sleep(2);
            }

            // Kalau semua 10 roles gagal API call, anggap run ni failed
            if ($totalLinked === 0 && count($failedRoles) === $roles->count()) {
                throw new \RuntimeException('All 10 role API calls failed: ' . implode(' | ', array_slice($failedRoles, 0, 3)));
            }

            // Update `retrieval_logs` row sebagai 'success'
            DB::table('retrieval_logs')
                ->where('retrieval_log_id', $logId)
                ->update([
                    'completed_at'       => now(),
                    'status'             => 'success',
                    'postings_retrieved' => $totalLinked,
                    'error_message'      => ! empty($failedRoles) ? implode(' | ', $failedRoles) : null,
                ]);
                
            // Terus run skill extraction & update frequency_weight dalam `role_skills` lepas fetch jobs baru
            $this->call('jobs:extract-skills');

            return self::SUCCESS;

            $this->info("\nDONE! Processed {$totalLinked} job-role links into PostgreSQL (Log #{$logId})."); //keluar dalam green text dekat terminal
            return self::SUCCESS;

        } catch (Throwable $e) {
            // Kalau ada fatal error (contoh missing API key atau semua API fail), record 'failed' dalam retrieval_logs
            DB::table('retrieval_logs')
                ->where('retrieval_log_id', $logId)
                ->update([
                    'completed_at'  => now(),
                    'status'        => 'failed',
                    'error_message' => substr($e->getMessage(), 0, 1000),
                ]);

            $this->error("FAILED: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}