<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BoardReportExportController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Board\Index;
use App\Livewire\Board\Members;
use App\Livewire\Board\Permissions;
use App\Livewire\Board\Priorities;
use App\Livewire\Board\Reports;
use App\Livewire\Board\Show;
use App\Livewire\Board\Systems;
use App\Livewire\Board\Tags;
use App\Livewire\Board\Types;
use App\Livewire\Profile;
use App\Livewire\UserActivity;
use App\Models\CardAttachment;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::view('/privacidade', 'legal.privacy')->name('legal.privacy');
Route::view('/termos', 'legal.terms')->name('legal.terms');
Route::view('/sobre', 'legal.about')->name('legal.about');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', fn () => view('auth.verify-email'))->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard');
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::post('/logout', LogoutController::class)->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', Index::class)->name('dashboard');

    Route::get('/profile', Profile::class)->name('profile');

    Route::get('/users/{user}', UserActivity::class)->name('users.show');

    Route::get('/boards', fn () => redirect()->route('dashboard'));

    Route::get('/boards/{board}', Show::class)->name('boards.show');
    Route::get('/boards/{board}/cards/{card}', Show::class)->name('boards.cards.show');
    Route::get('/boards/{board}/members', Members::class)->name('boards.members');
    Route::get('/boards/{board}/permissions', Members::class)->name('boards.permissions');
    Route::get('/boards/{board}/tags', Tags::class)->name('boards.tags');
    Route::get('/boards/{board}/systems', Systems::class)->name('boards.systems');
    Route::get('/boards/{board}/priorities', Priorities::class)->name('boards.priorities');
    Route::get('/boards/{board}/types', Types::class)->name('boards.types');
    Route::get('/boards/{board}/reports', Reports::class)->name('boards.reports');
    Route::get('/boards/{board}/reports/csv', [BoardReportExportController::class, 'csv'])->name('boards.reports.csv');
    Route::get('/boards/{board}/reports/pdf', [BoardReportExportController::class, 'pdf'])->name('boards.reports.pdf');

    Route::get('/attachments/{attachment}/download', function (CardAttachment $attachment) {
        abort_unless($board = $attachment->boardIgnoringArchive(), 404);

        Gate::authorize('view', $board);

        abort_unless(Storage::disk($attachment->disk())->exists($attachment->path()), 404);

        $response = Storage::disk($attachment->disk())->download($attachment->path(), $attachment->original_name);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    })->name('attachments.download');

    Route::get('/attachments/{attachment}', function (CardAttachment $attachment) {
        abort_unless($board = $attachment->boardIgnoringArchive(), 404);

        Gate::authorize('view', $board);

        $disk = Storage::disk($attachment->disk());
        abort_unless($disk->exists($attachment->path()), 404);

        $response = ($attachment->isImage() || $attachment->isVideo())
            ? $disk->response($attachment->path(), $attachment->original_name)
            : $disk->download($attachment->path(), $attachment->original_name);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    })->name('attachments.show');

    Route::get('/attachments/pending/{name}', function (string $name) {
        $path = 'card-attachments/' . $name;

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $response = in_array($disk->mimeType($path), [...CardAttachment::IMAGE_MIMES, ...CardAttachment::VIDEO_MIMES], true)
            ? $disk->response($path)
            : $disk->download($path);

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    })->middleware('signed')->name('attachments.pending');
});