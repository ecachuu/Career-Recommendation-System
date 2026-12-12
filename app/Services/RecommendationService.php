<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    private const SKILL_WEIGHT = 0.50;
    private const INTEREST_WEIGHT = 0.50;
    private const MAX_RATING = 5.0;

    /**
     * Calculate WSM scores across all 10 career roles for a given assessment,
     * persist them into `recommendations`, and return all roles ranked highest to lowest.
     *
     * @param int   $assessmentId
     * @param array $extraSkillRatings Optional [skill_id => 0..5] confirmed by the student in Part 4 for GitHub-detected skills outside the 18-skill questionnaire
     */
    public function generateForAssessment(int $assessmentId, array $extraSkillRatings = []): Collection //type hinting: return type is Collection, input parameter is assessmentId
    {
        // 1. Fetch all submitted answers joined with their question mapping (skill_id or role_id)
        $answers = DB::table('assessment_answers as aa') //aa tu alias for assessment_answers table
            ->join('questions as q', 'aa.question_id', '=', 'q.question_id')
            ->where('aa.assessment_id', $assessmentId)
            ->select([
                'q.question_type',
                'q.skill_id',
                'q.role_id',
                'aa.answer_value',
            ])
            ->get();

        // Map: skill_id => user's confirmed proficiency rating (0..5)
        $userSkillRatings = $answers
            ->where('question_type', 'skill')
            ->whereNotNull('skill_id')
            ->pluck('answer_value', 'skill_id')
            ->map(fn ($val) => (float) $val) //convert the answer_value (asalnya integer) to float
            ->toArray();

        // Merge any extra GitHub-detected skills that the student explicitly chose to rate in Part 4
        foreach ($extraSkillRatings as $skillId => $rating) {
            if ($rating !== '' && $rating !== null) {
                $userSkillRatings[(int) $skillId] = (float) $rating;
            }
        }

        // Map: role_id => user's career interest rating (0..5)
        $userInterestRatings = $answers
            ->where('question_type', 'interest')
            ->whereNotNull('role_id')
            ->pluck('answer_value', 'role_id')
            ->map(fn ($val) => (float) $val)
            ->toArray();

        // 2. Load all career roles and their job-market skill frequency weights
        $roles = DB::table('career_roles')->get();

        $roleSkillsGrouped = DB::table('role_skills')
            ->select(['role_id', 'skill_id', 'frequency_weight'])
            ->get()
            ->groupBy('role_id');

        $now = now(); //ambik current timestamp untuk created_at and completed_at
        $results = []; //array kosong to collect the final results for each role

        //loop through each role to calculate the scores
        foreach ($roles as $role) {
            $roleId = $role->role_id;

            // Get the list of required skills for THIS role; if none exist yet, return an empty collect() so foreach won't crash
            $requiredSkills = $roleSkillsGrouped->get($roleId, collect());

            // 3. Weighted Skill-Match Score (Formula 3: normalised WSM at skill level)
            $numerator = 0.0; // track the weighted sum of user's skill proficiency for this role (top half of formula 3)
            $denominator = 0.0; // track the total weight of all required skills for this role (bottom half of formula 3)

            foreach ($requiredSkills as $rs) {
                $skillId = $rs->skill_id;
                $weight = (float) $rs->frequency_weight; //Ws,c from JSearch market extraction (0.0 to 1.0)

                if (array_key_exists($skillId, $userSkillRatings) && $weight > 0) {
                    // Formula 2: Ps = Rs / 5 (normalise 0..5 rating into 0.0 - 1.0)
                    $normalizedProficiency = $userSkillRatings[$skillId] / self::MAX_RATING;
                    //Add (Ws,c * Ps) to the numerator, and add Ws,c to the denominator
                    $numerator += $weight * $normalizedProficiency;
                    $denominator += $weight;
                }
            }

            // If $denominator > 0, divide numerator by denominator, multiply by 100, and round to 2 decimal places.
            // Otherwise (if role has no skills yet), safely return 0.0 to avoid a "Division by zero" crash.
            if ($denominator > 0) {
                $skillMatchScore = round(($numerator / $denominator) * 100, 2);
                } 
            else {
                $skillMatchScore = 0.0;
            }

            // 4. Career Interest Score (Formula 4)
            $rawInterest = $userInterestRatings[$roleId] ?? 0.0; // '?? 0.0' (null coalescing operator): if this roleId is missing from $userInterestRatings, default to 0.0
            $interestScore = round(($rawInterest / self::MAX_RATING) * 100, 2);

            // 5. Final Career Recommendation Score (Formula 5: 50% Skill + 50% Interest WSM)
            $finalScore = round(
                (self::SKILL_WEIGHT * $skillMatchScore) + (self::INTEREST_WEIGHT * $interestScore),
                2
            );

            // 6. Save/update recommendation in PostgreSQL
            DB::table('recommendations')->updateOrInsert(
                [
                    'assessment_id' => $assessmentId,
                    'role_id' => $roleId,
                ],
                [
                    'skill_match_score' => $skillMatchScore,
                    'interest_score' => $interestScore,
                    'final_score' => $finalScore,
                    'created_at' => $now,
                ]
            );

            // Push this role's complete result summary into our $results array (yang kita create kat line 50) for the frontend/controller
            $results[] = [
                'role_id' => $roleId,
                'role_name' => $role->role_name,
                'it_branch' => $role->it_branch ?? null,
                'description' => $role->description ?? null,
                'skill_match_score' => $skillMatchScore,
                'interest_score' => $interestScore,
                'final_score' => $finalScore,
            ];
        }

        // 7. Mark assessment as completed
        DB::table('assessments')
            ->where('assessment_id', $assessmentId)
            ->update([
                'status' => 'completed',
                'completed_at' => $now,
            ]);

        // 8. Return all 10 roles ranked highest to lowest
        return collect($results)
            ->sortByDesc('final_score')
            ->values(); //resets array keys cleanly to 0, 1, 2, ..., 9 (so index 0 is Rank #1).
    }
}