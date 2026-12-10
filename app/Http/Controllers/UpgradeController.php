<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UpgradeController extends Controller
{
    public function index(Request $request)
    {
        $company       = $request->user()?->company;
        $currentPlan   = $company?->plan ?? 'free';
        $trialDaysLeft = $company?->isOnTrial() ? $company->trialDaysLeft() : null;

        // Plano pago vigente (Cora) ou cortesia definida pelo Super Admin
        $hasActiveSubscription = $company
            && ($company->hasActiveSubscription() || ($company->plan_manual && $company->plan !== 'free'));

        return view('upgrade', compact(
            'company', 'currentPlan', 'trialDaysLeft', 'hasActiveSubscription'
        ));
    }
}
