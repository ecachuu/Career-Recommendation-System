<?php

namespace App\Http\Controllers;

// Services built in app/Services/
use App\Services\GitHubProfilingService;
use App\Services\RecommendationService;
// Core Laravel facades & Request class
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    /**
     * LIST PAST ASSESSMENTS
     * Reads from `assessments`, `recommendations`, and `career_roles`.
     */
    public function index()
    {
        $assessments = DB::table('assessments')
            ->where('user_id', Auth::id())
            ->orderByDesc('assessment_id') // Order by newest assessment_id so 'in_progress' drafts (where completed_at is NULL) sort cleanly
            ->get();

        foreach ($assessments as $assessment) {
            // Fetch top 3 roles ordered highest to lowest:
            // [0] = Primary Recommendation, [1] = Alternative 1, [2] = Alternative 2
            $topThree = DB::table('recommendations')
                ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
                ->where('recommendations.assessment_id', $assessment->assessment_id)
                ->orderByDesc('recommendations.final_score')
                ->select('career_roles.role_name', 'recommendations.final_score')
                ->take(3)
                ->get();

            $assessment->primary_career      = $topThree->get(0);
            $assessment->alternative_careers = $topThree->slice(1, 2)->values();
        }

        return view('dashboard', compact('assessments')); //passess $assessments to resources/views/dashboard.blade.php
    }

    /**
     * SHOW 4-STEP ASSESSMENT PAGE
     * Loads questions from `questions` (seeded by QuestionSeeder) + existing GitHub evidence from `github_profiles` & `skill_evidences`.
     * Also supports resuming an existing 'in_progress' draft if ?draft=ID is passed (or if an active draft exists).
     */
    public function create(Request $request)
    {
        // Part 1: Career Interest questions (question_order 1-10 from QuestionSeeder)
        $interestQuestions = DB::table('questions')
            ->where('question_type', 'interest')
            ->orderBy('question_order')
            ->get();

        // Part 3: Skill Proficiency questions (question_order 11-28 from QuestionSeeder)
        // Joined with `skills` table so we have `skill_name` for display and matching
        $skillQuestions = DB::table('questions')
            ->leftJoin('skills', 'questions.skill_id', '=', 'skills.skill_id')
            ->where('questions.question_type', 'skill')
            ->orderBy('questions.question_order')
            ->select('questions.*', 'skills.skill_name')
            ->get();

        // Check if resuming a saved 'in_progress' draft assessment (?draft=ID)
        $draftAssessment = null;
        $savedAnswers = [];

        if ($request->filled('draft')) {
            $draftAssessment = DB::table('assessments')
                ->where('assessment_id', (int) $request->draft)
                ->where('user_id', Auth::id())
                ->where('status', 'in_progress')
                ->first();

            if ($draftAssessment) {
                $savedAnswers = DB::table('assessment_answers')
                    ->where('assessment_id', $draftAssessment->assessment_id)
                    ->pluck('answer_value', 'question_id')
                    ->toArray();
            }
        }

        // Part 2 & Part 4: Check if the logged-in user already linked a GitHub profile in `github_profiles`
        $githubProfile = DB::table('github_profiles')
            ->where('user_id', Auth::id())
            ->first();
            //kalau belum return null

        // Load pending GitHub `skill_evidences` (where assessment_id IS NULL, saved by GitHubProfilingService::analyseUser)
        $githubEvidences = collect();
        if ($githubProfile) {
            $githubEvidences = DB::table('skill_evidences')
                ->join('skills', 'skill_evidences.skill_id', '=', 'skills.skill_id')
                ->where('skill_evidences.profile_id', $githubProfile->profile_id)
                ->whereNull('skill_evidences.assessment_id')
                ->orderByDesc('skill_evidences.changed_file_count')
                ->select(
                    'skill_evidences.skill_id',
                    'skills.skill_name',
                    'skill_evidences.changed_file_count',
                    'skill_evidences.changed_file_percentage'
                )
                ->get();
        }

        // Timestamp passed into a hidden form input so `assessments.started_at` records when the user opened the page
        $startedAt = $draftAssessment->started_at ?? now()->toDateTimeString();

        // compact(...) passes these variables to resources/views/assessments/create.blade.php 
        return view('assessments.create', compact(
            'interestQuestions',
            'skillQuestions',
            'githubProfile',
            'githubEvidences',
            'startedAt',
            'draftAssessment',
            'savedAnswers'
        ));
    }

    /**
     * SAVE & EXIT DRAFT: Stores partial answers with status = 'in_progress' so the student can resume later.
     */
    public function saveDraft(Request $request)
    {
        $request->validate([
            'draft_id'  => 'nullable|integer',
            'answers'   => 'nullable|array',
            'answers.*' => 'integer|min:0|max:5',
        ]);

        DB::transaction(function () use ($request) {
            $draftId = $request->input('draft_id');

            // Check if updating an existing 'in_progress' draft belonging to this user
            $existingDraft = $draftId
                ? DB::table('assessments')
                    ->where('assessment_id', $draftId)
                    ->where('user_id', Auth::id())
                    ->where('status', 'in_progress')
                    ->first()
                : null;

            if ($existingDraft) {
                $assessmentId = $existingDraft->assessment_id;
            } else {
                // Insert new 'in_progress' draft row in `assessments`
                $assessmentId = DB::table('assessments')->insertGetId([
                    'user_id'      => Auth::id(),
                    'status'       => 'in_progress',
                    'started_at'   => $request->started_at ?? now(),
                    'completed_at' => null,
                ], 'assessment_id');
            }

            // Replace any previously saved draft answers with the latest partial answers
            DB::table('assessment_answers')
                ->where('assessment_id', $assessmentId)
                ->delete();

            $answerRows = [];
            foreach ($request->input('answers', []) as $questionId => $answerValue) {
                $answerRows[] = [
                    'assessment_id' => $assessmentId,
                    'question_id'   => (int) $questionId,
                    'answer_value'  => (int) $answerValue,
                ];
            }

            if (! empty($answerRows)) {
                DB::table('assessment_answers')->insert($answerRows);
            }
        });

        return redirect()->route('dashboard') //redirect to dashboard after saving draft
            ->with('success', 'Progress saved! You can resume your assessment anytime.');
    }

    /**
     * PART 2 AJAX ENDPOINT: CONNECT GITHUB USERNAME
     * Calls GitHubProfilingService::analyseUser() (Oliveira, 2023 Changed Files metric) and returns JSON
     * so the student stays on the assessment page without losing any Part 1 answers.
     */
    public function connectGithub(Request $request, GitHubProfilingService $githubService)
    {
        // Validate `github_username` using Laravel's $request->validate() 
        $request->validate([
            'github_username' => 'required|string|max:100',
        ]);

        try {
            // Calls analyseUser($userId, $githubUsername, $assessmentId = null) from GitHubProfilingService.php
            // Writes into `github_profiles` and `skill_evidences` (with assessment_id = null until form submit)
            $result = $githubService->analyseUser(Auth::id(), $request->github_username, null);

            // Re-fetch joined with `skills.skill_name` so the frontend can display human-readable skill names
            $evidences = DB::table('skill_evidences')
                ->join('skills', 'skill_evidences.skill_id', '=', 'skills.skill_id')
                ->where('skill_evidences.profile_id', $result['profile_id'])
                ->whereNull('skill_evidences.assessment_id')
                ->orderByDesc('skill_evidences.changed_file_count')
                ->select(
                    'skill_evidences.skill_id',
                    'skills.skill_name',
                    'skill_evidences.changed_file_count',
                    'skill_evidences.changed_file_percentage'
                )
                ->get();

            // Return JSON response to the frontend with GitHub username, total changed files, and skill evidences.
            // does use redirect()->route() so that fetch() in UI updates the page without losing any Part 1 answers.
            return response()->json([
                'ok'                  => true,
                'github_username'     => $result['github_username'],
                'total_changed_files' => $result['total_changed_files'],
                'evidences'           => $evidences,
            ]);
        } catch (\Throwable $e) { //show error message in the frontend if GitHubProfilingService::analyseUser() throws an exception
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * PART 2 AJAX ENDPOINT: REFRESH EXISTING GITHUB CONNECTION
     * Re-runs GitHubProfilingService::analyseUser() using the saved `github_profiles.github_username`.
     */
    public function refreshGithub(GitHubProfilingService $githubService)
    {
        $existingUsername = DB::table('github_profiles') //cari user's existing GitHub username in the database
            ->where('user_id', Auth::id())
            ->value('github_username');

        if (! $existingUsername) {
            return response()->json([
                'ok'      => false,
                'message' => 'No GitHub username connected yet.',
            ], 404);
        }

        // Reuse connectGithub() by merging the saved username into the request
        request()->merge(['github_username' => $existingUsername]);

        return $this->connectGithub(request(), $githubService);
    }

    /**
     * PART 4 FINAL SUBMIT: SAVE ANSWERS + LINK GITHUB EVIDENCE + RUN WSM SCORING
     * Writes to `assessments`, `assessment_answers`, `skill_evidences`, and `recommendations`.
     */
    public function store(Request $request, RecommendationService $recommendationService)
    {
        // Load all 28 rows from `questions` so we validate every question_id dynamically
        $questions = DB::table('questions')->get();

        $rules = [
            'draft_id'       => 'nullable|integer',
            'answers'        => 'required|array',
            'extra_skills'   => 'nullable|array',
            'extra_skills.*' => 'nullable|integer|min:0|max:5',
        ];
        foreach ($questions as $q) {
            // Skill questions allow 0-5 ("0 = No experience"); Interest questions require 1-5
            $min = ($q->question_type === 'skill') ? 0 : 1;
            $rules['answers.' . $q->question_id] = "required|integer|min:{$min}|max:5";
        }

        $request->validate($rules, [
            'answers.*.required' => 'Please complete all Career Interest and Skill Proficiency questions before submitting.',
        ]);

        // DB::transaction ensures all inserts/updates succeed together or roll back cleanly on error
        $assessmentId = DB::transaction(function () use ($request) { //DB::transaction() ensures all inserts/updates succeed together or roll back cleanly on error
            $draftId = $request->input('draft_id');

            // Check if the user was resuming an existing 'in_progress' draft
            $existingDraft = $draftId
                ? DB::table('assessments')
                    ->where('assessment_id', $draftId)
                    ->where('user_id', Auth::id())
                    ->where('status', 'in_progress')
                    ->first()
                : null;

            if ($existingDraft) {
                $id = $existingDraft->assessment_id;
                DB::table('assessment_answers')->where('assessment_id', $id)->delete();
            } else {
                // 1. Insert row into `assessments` (status starts as 'in_progress'; RecommendationService updates it to 'completed')
                $id = DB::table('assessments')->insertGetId([ // insertGetId() inserts the new assessment row and returns the auto-incremented assessment_id
                    'user_id'      => Auth::id(),
                    'status'       => 'in_progress',
                    'started_at'   => $request->started_at ?? now(),
                    'completed_at' => null,
                ], 'assessment_id'); // 2nd parameter 'assessment_id' is required by PostgreSQL for custom PK names
            }

            // 2. Build bulk insert array for `assessment_answers`
            // Note: If the user adjusted any rating in Part 4 Review & Submit, $request->answers already holds the final adjusted value
            $answerRows = [];
            foreach ($request->answers as $questionId => $answerValue) {
                $answerRows[] = [
                    'assessment_id' => $id,
                    'question_id'   => (int) $questionId,
                    'answer_value'  => (int) $answerValue,
                ];
            }
            DB::table('assessment_answers')->insert($answerRows);

            // 3. Link any pending GitHub 'skill_evidences' (assessment_id IS NULL) to this completed assessment
            $profileId = DB::table('github_profiles')
                ->where('user_id', Auth::id())
                ->value('profile_id');

            if ($profileId) {
                DB::table('skill_evidences')
                    ->where('profile_id', $profileId)
                    ->whereNull('assessment_id')
                    ->update(['assessment_id' => $id]);
            }

            return $id;
        });

        // 4. Run Weighted Sum Model (50% Skill Match + 50% Career Interest) from RecommendationService.php
        // Pass any optional extra_skills ratings the student confirmed in Part 4 for GitHub-detected languages
        $recommendationService->generateForAssessment($assessmentId, $request->input('extra_skills', []));

        // Redirect to results.show with flash message
        return redirect()->route('results.show', $assessmentId)
            ->with('success', 'Assessment completed! Here are your personalized career recommendations.');
    }

    /**
     * DELETE AN ASSESSMENT RECORD
     */
    public function destroy($assessmentId)
    {
        DB::table('assessments')
            ->where('assessment_id', $assessmentId)
            ->where('user_id', Auth::id())
            ->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Assessment record deleted successfully.');
    }
}