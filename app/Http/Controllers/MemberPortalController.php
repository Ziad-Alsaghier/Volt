<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Http\Requests\MemberFreezeRequest;
use App\Http\Requests\MemberPortalLoginRequest;
use App\Models\Member;
use App\Services\Crm\LeadService;
use App\Services\FreezeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class MemberPortalController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (session()->has('volt_member_id')) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.login');
    }

    public function login(MemberPortalLoginRequest $request, LeadService $leadService): RedirectResponse
    {
        $validated = $request->validated();
        $rawPhone = trim($validated['phone']);
        $phoneCandidates = [$rawPhone];

        try {
            $normalized = $leadService->normalizePhone($rawPhone);
            if ($normalized !== $rawPhone) {
                $phoneCandidates[] = $normalized;
            }
        } catch (InvalidArgumentException) {
            // Keep raw candidate so legacy stored formats still resolve cleanly if present
        }

        $member = Member::query()
            ->where('member_code', strtoupper(trim($validated['member_code'])))
            ->whereIn('phone', $phoneCandidates)
            ->first();

        if ($member === null) {
            return back()->withErrors(['member_code' => __('modules.portal.invalid_credentials')])->onlyInput('member_code');
        }

        if ($member->status === MemberStatus::Blocked) {
            return back()->withErrors(['member_code' => __('enums.denial_reason.blocked')])->onlyInput('member_code');
        }

        $request->session()->regenerate();
        $request->session()->put('volt_member_id', $member->id);

        return redirect()->route('portal.dashboard');
    }

    public function dashboard(): View|RedirectResponse
    {
        $memberId = session('volt_member_id');
        if (! $memberId) {
            return redirect()->route('portal.login');
        }

        $member = Member::query()
            ->with([
                'branch',
                'latestSubscription.plan',
                'freezes' => fn ($q) => $q->latest('id')->limit(5),
                'checkIns' => fn ($q) => $q->latest('checked_in_at')->limit(10),
                'payments' => fn ($q) => $q->latest('paid_at')->limit(10),
            ])
            ->find($memberId);

        if ($member === null || $member->status === MemberStatus::Blocked) {
            session()->forget('volt_member_id');

            return redirect()->route('portal.login');
        }

        return view('portal.dashboard', ['member' => $member]);
    }

    public function requestFreeze(MemberFreezeRequest $request, FreezeService $freezeService): RedirectResponse
    {
        $memberId = session('volt_member_id');
        if (! $memberId) {
            return redirect()->route('portal.login');
        }

        $member = Member::query()->with('latestSubscription')->find($memberId);
        if ($member === null || $member->status === MemberStatus::Blocked) {
            session()->forget('volt_member_id');

            return redirect()->route('portal.login');
        }

        $subscription = $member->latestSubscription;

        if ($subscription === null) {
            return back()->withErrors(['starts_at' => __('enums.denial_reason.no_subscription')]);
        }

        $data = $request->validated();

        try {
            $freezeService->request(
                subscription: $subscription,
                startsAt: CarbonImmutable::parse($data['starts_at']),
                endsAt: CarbonImmutable::parse($data['ends_at']),
                reason: $data['reason'],
                notes: $data['notes'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['starts_at' => $e->getMessage()])->withInput();
        }

        return redirect()->route('portal.dashboard')->with('status', __('modules.portal.freeze_requested'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('volt_member_id');
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
