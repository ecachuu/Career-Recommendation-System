<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    public function index()
    {
        $assessments = DB::table('assessments')
            ->where('user_id', Auth::id())
            ->orderByDesc('completed_at')
            ->get();

        // Attach the #1 top career recommendation to each completed assessment for the history table
        foreach ($assessments as $assessment) {
            $assessment->top_career = DB::table('recommendations')
                ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
                ->where('recommendations.assessment_id', $assessment->assessment_id)
                ->orderByDesc('recommendations.final_score')
                ->select('career_roles.role_name', 'recommendations.final_score')
                ->first();
        }

        return view('assessments.index', compact('assessments'));
    }

    public function create()
    {
        // Part 1: Career Interest questions first
        $interestQuestions = DB::table('questions')
            ->where('question_type', 'interest')
            ->orderBy('question_order')
            ->get();

        // Part 2: Technical Skill questions second
        $skillQuestions = DB::table('questions')
            ->where('question_type', 'skill')
            ->orderBy('question_order')
            ->get();

        // Optional pre-filled skill ratings from GitHub sync (stored in session if user synced GitHub)
        $githubPrefill = session('github_prefill_skills', []);
        $startedAt = now()->toDateTimeString();

        return view('assessments.create', compact(
            'interestQuestions',
            'skillQuestions',
            'githubPrefill',
            'startedAt'
        ));
    }

    public function store(Request $request, RecommendationService $recommendationService)
    {
        $questions = DB::table('questions')->get();

        // Validate that every question has an integer answer between 1 and 5
        $rules = [
            'answers' => 'required|array',
        ];
        foreach ($questions as $q) {
            $rules['answers.' . $q->question_id] = 'required|integer|min:1|max:5';
        }

        $request->validate($rules, [
            'answers.*.required' => 'Please answer all 28 questions (both Career Interest and Technical Skills) before submitting.',
        ]);

        $assessmentId = DB::transaction(function () use ($request) {
            // 1. Create the assessment record
            $id = DB::table('assessments')->insertGetId([
                'user_id'      => Auth::id(),
                'status'       => 'completed',
                'started_at'   => $request->started_at ?? now(),
                'completed_at' => now(),
            ], 'assessment_id');

            // 2. Insert all 28 assessment_answers
            $answerRows = [];
            foreach ($request->answers as $questionId => $answerValue) {
                $answerRows[] = [
                    'assessment_id' => $id,
                    'question_id'   => (int) $questionId,
                    'answer_value'  => (int) $answerValue,
                ];
            }
            DB::table('assessment_answers')->insert($answerRows);

            return $id;
        });

        // 3. Run Weighted Sum Model (Formulas 1-5) and save ranked recommendations
        $recommendationService->generateRecommendations($assessmentId);

        return redirect()->route('assessments.show', $assessmentId)
            ->with('success', 'Assessment completed! Here are your personalized career recommendations.');
    }

    public function show($assessmentId)
    {
        $assessment = DB::table('assessments')
            ->where('assessment_id', $assessmentId)
            ->where('user_id', Auth::id())
            ->first();

        abort_if(! $assessment, 404);

        $recommendations = DB::table('recommendations')
            ->join('career_roles', 'recommendations.role_id', '=', 'career_roles.role_id')
            ->where('recommendations.assessment_id', $assessmentId)
            ->orderByDesc('recommendations.final_score')
            ->select(
                'career_roles.role_id',
                'career_roles.role_name',
                'career_roles.description',
                'recommendations.skill_match_score',
                'recommendations.interest_score',
                'recommendations.final_score'
            )
            ->get();

        $topThree = $recommendations->take(3);

        return view('assessments.show', compact('assessment', 'recommendations', 'topThree'));
    }

    public function destroy($assessmentId)
    {
        DB::table('assessments')
            ->where('assessment_id', $assessmentId)
            ->where('user_id', Auth::id())
            ->delete();

        return redirect()->route('assessments.index')
            ->with('success', 'Assessment record deleted successfully.');
    }
}