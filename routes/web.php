<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\ResultController;
use Illuminate\Support\Facades\Route;

//untuk admin punyaaa
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    $careerAreas = DB::table('career_roles')
        ->select('it_branch', DB::raw('COUNT(*) as role_count'))
        ->groupBy('it_branch')
        ->orderBy('it_branch')
        ->get();

    $totalRoles = $careerAreas->sum('role_count');

    return view('welcome', compact('careerAreas', 'totalRoles'));
});

Route::get('/dashboard', function () {
    if (auth()->user()->user_role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['auth'])->group(function () {
    //CRUD dalam AssessmentController (index, create, store, show, destroy)
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/assessments/create', [AssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
    Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy'])->name('assessments.destroy');
    // untuk button save and exit masa assessment
    Route::post('/assessments/save-draft', [AssessmentController::class, 'saveDraft'])->name('assessments.save-draft');
    
    //resultcontroller
    Route::get('/results/{assessmentId}', [ResultController::class, 'show'])->name('results.show');

    // GitHub Connect & Refresh endpoints called from Part 2 of the assessment
    Route::post('/assessments/github/connect', [AssessmentController::class, 'connectGithub'])->name('assessments.github.connect');
    Route::post('/assessments/github/refresh', [AssessmentController::class, 'refreshGithub'])->name('assessments.github.refresh');

    //untuk admin punyaa
    Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/schedule', [AdminController::class, 'schedule'])->name('schedule.index');
        Route::post('/schedule', [AdminController::class, 'storeSchedule'])->name('schedule.store');

        Route::get('/status', [AdminController::class, 'status'])->name('status.index');
        Route::get('/postings', [AdminController::class, 'postings'])->name('postings.index');
    });
});