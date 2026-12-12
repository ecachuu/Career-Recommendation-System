<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GitHubProfilingService
{
    /**
     * Map file extensions to canonical 'skill_name' entries in your 'skills' table.
     * Follows Oliveira (2023, Section 2.5.3): grouping modified files by file extension.
     */
    private const EXTENSION_TO_SKILL = [
        'py'    => 'Python',
        'java'  => 'Java',
        'js'    => 'JavaScript',
        'jsx'   => 'React',
        'ts'    => 'TypeScript',
        'tsx'   => 'React',
        'cs'    => 'C#',
        'cpp'   => 'C++',
        'cc'    => 'C++',
        'cxx'   => 'C++',
        'c'     => 'C++',
        'go'    => 'Go',
        'php'   => 'PHP',
        'kt'    => 'Kotlin',
        'swift' => 'Swift',
        'sql'   => 'SQL',
        'sh'    => 'Bash / Shell Scripting',
        'bash'  => 'Bash / Shell Scripting',
        'ps1'   => 'Bash / Shell Scripting',
        'html'  => 'HTML/CSS',
        'htm'   => 'HTML/CSS',
        'css'   => 'HTML/CSS',
        'scss'  => 'HTML/CSS',
        'vue'   => 'Vue.js',
        'dart'  => 'React Native',
        'tf'    => 'Terraform',
    ];

    /**
     * Analyse a user's public GitHub commits using Oliveira's (2023) Changed Files metric
     * and store results in 'github_profiles' and 'skill_evidences'.
     */
    public function analyseUser(int $userId, string $githubUsername, int $assessmentId = null): array
    {
        $githubUsername = trim($githubUsername);

        // 1. Fetch GitHub user metadata (`github_user_id`) from GitHub REST API
        $userResponse = $this->githubClient()->get("https://api.github.com/users/{$githubUsername}");

        if ($userResponse->status() === 404) {
            throw new RuntimeException("GitHub username '{$githubUsername}' was not found.");
        }

        if ($userResponse->failed()) {
            throw new RuntimeException("GitHub API error ({$userResponse->status()}): " . $userResponse->json('message', 'Unable to connect to GitHub.'));
        }

        $githubUserId = (string) $userResponse->json('id');

        // 2. Upsert record into 'github_profiles' (status = processing)
        DB::table('github_profiles')->updateOrInsert(
            ['user_id' => $userId],
            [
                'github_username' => $githubUsername,
                'github_user_id'  => $githubUserId,
                'status'          => 'processing',
                'started_at'      => now(),
                'completed_at'    => null,
            ]
        );

        $profileId = DB::table('github_profiles')
            ->where('user_id', $userId)
            ->value('profile_id');

        try {
            // 3. Retrieve up to 10 most recently pushed non-fork public repositories
            $reposResponse = $this->githubClient()->get("https://api.github.com/users/{$githubUsername}/repos", [
                'type'     => 'owner',
                'sort'     => 'pushed',
                'per_page' => 10,
            ]);

            if (in_array($reposResponse->status(), [403, 429])) {
                throw new RuntimeException('GitHub API rate limit reached. Please add a GITHUB_TOKEN in .env or try again shortly.');
            }

            $repos = collect($reposResponse->json() ?? [])
                ->where('fork', false)
                ->values();

            // Only match skills that exist in PostgreSQL `skills` AND are mapped to at least one role in `role_skills`
                $skillNameToId = DB::table('skills')
                ->whereIn('skill_id', DB::table('role_skills')->select('skill_id'))
                ->pluck('skill_id', 'skill_name')
                ->toArray();

            $fileCountsBySkillId = [];
            $totalChangedFiles = 0;

            // 4. Inspect recent commits across the user's owned public repositories
            foreach ($repos as $repo) {
                $repoName = $repo['name'] ?? null;
                if (! $repoName) {
                    continue;
                }

                // Fetch up to 10 recent commits in this owned repository (do not filter by author email
                // so commits pushed with a different local git config user.email are still counted)
                $commitsResponse = $this->githubClient()->get(
                    "https://api.github.com/repos/{$githubUsername}/{$repoName}/commits",
                    [
                        'per_page' => 10,
                    ]
                );

                if (in_array($commitsResponse->status(), [403, 429])) {
                    throw new RuntimeException('GitHub API rate limit reached. Please add a GITHUB_TOKEN in .env or try again shortly.');
                }

                if ($commitsResponse->failed()) {
                    continue;
                }

                foreach ($commitsResponse->json() ?? [] as $commitSummary) {
                    $sha = $commitSummary['sha'] ?? null;
                    if (! $sha) {
                        continue;
                    }

                    // Fetch individual commit details to get the list of modified `files`
                    $commitDetail = $this->githubClient()->get(
                        "https://api.github.com/repos/{$githubUsername}/{$repoName}/commits/{$sha}"
                    );

                    if ($commitDetail->failed()) {
                        continue;
                    }

                    foreach ($commitDetail->json('files', []) as $file) {
                        $filename = $file['filename'] ?? '';
                        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                        // Check if file extension maps to a canonical skill in our dictionary
                        if (! isset(self::EXTENSION_TO_SKILL[$ext])) {
                            continue;
                        }

                        $canonicalSkill = self::EXTENSION_TO_SKILL[$ext];
                        $skillId = $skillNameToId[$canonicalSkill] ?? null;

                        if (! $skillId) {
                            continue;
                        }

                        // Increment Changed Files count for this programming language/skill
                        $fileCountsBySkillId[$skillId] = ($fileCountsBySkillId[$skillId] ?? 0) + 1;
                        $totalChangedFiles++;
                    }
                }
            }

            // 5. Clear previous evidences for this profile + assessment before saving fresh results
            DB::table('skill_evidences')
                ->where('profile_id', $profileId)
                ->when(
                    is_null($assessmentId),
                    fn ($q) => $q->whereNull('assessment_id'),
                    fn ($q) => $q->where('assessment_id', $assessmentId)
                )
                ->delete();

            // 6. Compute Oliveira (2023) Changed Files percentage:
            //    Language % = (Changed files in language / Total changed files) * 100
            $evidenceRows = [];
            if ($totalChangedFiles > 0) {
                foreach ($fileCountsBySkillId as $skillId => $count) {
                    $percentage = round(($count / $totalChangedFiles) * 100, 2);

                    $evidenceRows[] = [
                        'changed_file_count'      => $count,
                        'changed_file_percentage' => $percentage,
                        'analysed_at'             => now(),
                        'profile_id'              => $profileId,
                        'assessment_id'           => $assessmentId,
                        'skill_id'                => $skillId,
                    ];
                }

                DB::table('skill_evidences')->insert($evidenceRows);
            }

            // 7. Mark `github_profiles` status as completed
            DB::table('github_profiles')
                ->where('profile_id', $profileId)
                ->update([
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]);

            return [
                'profile_id'          => $profileId,
                'github_username'     => $githubUsername,
                'total_changed_files' => $totalChangedFiles,
                'evidences'           => $evidenceRows,
            ];
        } catch (\Throwable $e) {
            DB::table('github_profiles')
                ->where('profile_id', $profileId)
                ->update([
                    'status'       => 'failed',
                    'completed_at' => now(),
                ]);

            throw $e;
        }
    }

    /**
     * Pre-configured GitHub REST API HTTP client (API Version 2026-03-10 as cited in Chapter 2).
     */
    private function githubClient()
    {
        $client = Http::withHeaders([
            'Accept'               => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2026-03-10',
            'User-Agent'           => 'CareerCompass-FYP',
        ])->timeout(15);

        $token = config('services.github.token');
        if (! empty($token)) {
            $client = $client->withToken($token);
        }

        return $client;
    }
}