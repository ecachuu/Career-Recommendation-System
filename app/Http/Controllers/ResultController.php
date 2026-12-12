<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResultController extends Controller
{
    /**
     * SHOW CAREER RECOMMENDATIONS REPORT
     * Reads from `assessments`, `recommendations`, `career_roles`, `job_posting_roles`, `role_skills`, and `skill_evidences`.
     */
    public function show($assessmentId)
    {
        $assessment = DB::table('assessments')
            ->where('assessment_id', $assessmentId)
            ->where('user_id', Auth::id())
            ->first();

        abort_if(! $assessment, 404);

        // 1. All 10 ranked career roles saved by RecommendationService::generateForAssessment()
        $recommendations = DB::table('recommendations')
            ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
            ->where('recommendations.assessment_id', $assessmentId)
            ->orderByDesc('recommendations.final_score')
            ->select(
                'career_roles.role_id',
                'career_roles.role_name',
                'career_roles.it_branch',
                'career_roles.description',
                'recommendations.skill_match_score',
                'recommendations.interest_score',
                'recommendations.final_score'
            )
            ->get();

        // 2. Job-Posting Activity: Last 6 Months vs Last 7 Days (separate from match score)
        $sixMonthsAgo = now()->subMonths(6);
        $sevenDaysAgo = now()->subDays(7);

        $postings6m = DB::table('job_posting_roles')
            ->join('job_postings', 'job_posting_roles.posting_id', '=', 'job_postings.posting_id')
            ->where('job_postings.posted_at', '>=', $sixMonthsAgo)
            ->select('job_posting_roles.role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('job_posting_roles.role_id')
            ->pluck('total', 'role_id');

        $postings7d = DB::table('job_posting_roles')
            ->join('job_postings', 'job_posting_roles.posting_id', '=', 'job_postings.posting_id')
            ->where('job_postings.posted_at', '>=', $sevenDaysAgo)
            ->select('job_posting_roles.role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('job_posting_roles.role_id')
            ->pluck('total', 'role_id');

        // 3. Top demanded skills per role from `role_skills` joined with `skills`
        $roleMarketSkills = DB::table('role_skills')
            ->join('skills', 'role_skills.skill_id', '=', 'skills.skill_id')
            ->orderByDesc('role_skills.frequency_weight')
            ->select('role_skills.role_id', 'skills.skill_name', 'role_skills.frequency_weight')
            ->get()
            ->groupBy('role_id');

        // 4. GitHub Changed Files evidence linked to this assessment
        $githubEvidences = DB::table('skill_evidences')
            ->join('skills', 'skill_evidences.skill_id', '=', 'skills.skill_id')
            ->where('skill_evidences.assessment_id', $assessmentId)
            ->orderByDesc('skill_evidences.changed_file_count')
            ->select(
                'skills.skill_name',
                'skill_evidences.changed_file_count',
                'skill_evidences.changed_file_percentage'
            )
            ->get();

        // Format all 10 roles cleanly for the interactive tabs
        $allRolesPayload = $recommendations->values()->map(function ($r, $idx) use ($postings6m, $postings7d, $roleMarketSkills) {
            $skills = ($roleMarketSkills->get($r->role_id) ?? collect())->map(fn ($s) => [
                'name'   => $s->skill_name,
                'weight' => round((float) $s->frequency_weight * 100),
            ])->values();

            return [
                'id'       => $r->role_id,
                'rank'     => $idx + 1,
                'name'     => $r->role_name,
                'branch'   => $r->it_branch,
                'desc'     => $r->description,
                'fit'      => round((float) $r->final_score, 1),
                'skill'    => round((float) $r->skill_match_score, 1),
                'interest' => round((float) $r->interest_score, 1),
                'p6m'      => (int) ($postings6m[$r->role_id] ?? 0),
                'p7d'      => (int) ($postings7d[$r->role_id] ?? 0),
                'skills'   => $skills,
            ];
        });

        $primaryCareer      = $allRolesPayload->first();
        $alternativeCareers = $allRolesPayload->slice(1, 2)->values();
        $topThreePayload    = $allRolesPayload->take(3)->values();

        return view('result.show', compact(
            'assessment',
            'primaryCareer',
            'alternativeCareers',
            'topThreePayload',
            'allRolesPayload',
            'githubEvidences'
        ));
    }
}