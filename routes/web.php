<?php

declare(strict_types=1);

use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\VoltCharacter3DController;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

// Safe locale switcher (prevents open-redirect via Referer spoofing)
Route::get('/volt/locale/{locale}', function (Request $request, string $locale) {
    $supported = config('volt.supported_locales', ['ar', 'en']);
    if (in_array($locale, $supported, true)) {
        session(['volt_locale' => $locale]);
        if (auth()->check()) {
            auth()->user()->update(['preferred_locale' => $locale]);
        }
    }

    return SafeRedirect::to($request, $request->headers->get('referer'), '/admin');
})->name('volt.locale');

// Authenticated Executive Operations Dashboard (Obsidian Kinetic Blade Shell)
Route::middleware(['auth'])->get('/volt/dashboard', function () {
    $user = auth()->user();
    abort_unless(
        $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner', 'Branch Manager']) || $user->can('reports.view')),
        403,
    );

    return view('volt.dashboard', [
        'hourlyVelocity' => [
            ['height' => 10, 'color' => '#2A2A2C'],
            ['height' => 8, 'color' => '#2A2A2C'],
            ['height' => 5, 'color' => '#2A2A2C'],
            ['height' => 6, 'color' => '#2A2A2C'],
            ['height' => 20, 'color' => '#353437'],
            ['height' => 45, 'color' => '#5D3F3B'],
            ['height' => 110, 'color' => '#E01B1B'],
            ['height' => 155, 'color' => '#E01B1B'],
            ['height' => 140, 'color' => '#E01B1B'],
            ['height' => 95, 'color' => '#E01B1B'],
            ['height' => 70, 'color' => '#353437'],
            ['height' => 60, 'color' => '#353437'],
            ['height' => 80, 'color' => '#5D3F3B'],
            ['height' => 65, 'color' => '#353437'],
            ['height' => 55, 'color' => '#353437'],
            ['height' => 90, 'color' => '#5D3F3B'],
            ['height' => 115, 'color' => '#E01B1B'],
            ['height' => 175, 'color' => '#E01B1B'],
            ['height' => 188, 'color' => '#FFB4AA'],
            ['height' => 165, 'color' => '#E01B1B'],
            ['height' => 130, 'color' => '#E01B1B'],
            ['height' => 85, 'color' => '#5D3F3B'],
            ['height' => 40, 'color' => '#353437'],
            ['height' => 25, 'color' => '#2A2A2C'],
        ],
        'tiers' => [
            ['name' => 'Gold Annual', 'members' => 565, 'share' => '44%', 'swatch' => 'bg-primary-container'],
            ['name' => 'VIP All-Access Pass', 'members' => 360, 'share' => '28%', 'swatch' => 'bg-secondary-container'],
            ['name' => 'Off-Peak Dawn Club', 'members' => 231, 'share' => '18%', 'swatch' => 'bg-outline'],
            ['name' => '12-Punch Athletic Pass', 'members' => 128, 'share' => '10%', 'swatch' => 'bg-on-surface-variant'],
        ],
        'urgentQueue' => [
            ['name' => 'Zaid Al-Harbi', 'code' => '#VG-2204', 'status' => 'Freeze Req', 'badge' => 'frozen', 'detail' => 'Medical waiver (14d) — Sehaty verified', 'action' => 'Review', 'actionVariant' => 'freeze'],
            ['name' => 'Khalid Al-Otaibi', 'code' => '#VG-1849', 'status' => 'Overdue', 'badge' => 'delinquent', 'detail' => 'Invoice #INV-9021 past due (4 days)', 'action' => 'Collect', 'actionVariant' => 'primary'],
            ['name' => 'Sara Al-Qahtani', 'code' => '#VG-3102', 'status' => 'Exp. 48h', 'badge' => 'warning', 'detail' => 'Gold Annual expires in 36 hours', 'action' => 'Renew', 'actionVariant' => 'secondary'],
            ['name' => 'Omar Al-Mutairi', 'code' => '#VG-2711', 'status' => 'Active', 'badge' => 'active', 'detail' => 'RFID wristband reissue requested', 'action' => 'Issue', 'actionVariant' => 'secondary'],
        ],
        'zones' => [
            ['name' => 'Free Weights & Power Racks', 'current' => 38, 'capacity' => 45, 'filled' => 13, 'tone' => 'red'],
            ['name' => 'Cardio & Telemetry Deck', 'current' => 22, 'capacity' => 50, 'filled' => 7, 'tone' => 'ice'],
            ['name' => 'Cold Plunge & Recovery Lab', 'current' => 8, 'capacity' => 15, 'filled' => 8, 'tone' => 'ice'],
            ['name' => 'Functional Turf & Sled Lane', 'current' => 6, 'capacity' => 40, 'filled' => 3, 'tone' => 'emerald'],
        ],
    ]);
})->name('volt.dashboard');

// Save 3D Character body measurements (strictly policy-authorized)
Route::middleware(['auth', 'throttle:30,1'])
    ->post('/admin/volt-3d/measurements', [VoltCharacter3DController::class, 'saveMeasurements'])
    ->name('volt.3d.measurements');

// Member Self-Service Portal (/portal)
Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/login', [MemberPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [MemberPortalController::class, 'login'])->middleware('throttle:member-portal-login')->name('login.submit');
    Route::get('/', [MemberPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/freeze', [MemberPortalController::class, 'requestFreeze'])->middleware('throttle:15,1')->name('freeze.store');
    Route::post('/logout', [MemberPortalController::class, 'logout'])->name('logout');
});
