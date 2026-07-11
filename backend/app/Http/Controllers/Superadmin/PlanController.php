<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::orderBy('sort_order')->get();

        return view('superadmin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('superadmin.plans.create', ['plan' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Plan::create($this->validatePlan($request));

        return redirect()->route('superadmin.plans.index')->with('status', 'Plan eklendi.');
    }

    public function edit(Plan $plan): View
    {
        return view('superadmin.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validatePlan($request, $plan));

        return redirect()->route('superadmin.plans.index')->with('status', 'Plan güncellendi.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return redirect()->route('superadmin.plans.index')
                ->with('error', 'Bu plana bağlı abonelikler var, önce onları başka bir plana taşıyın.');
        }

        $plan->delete();

        return redirect()->route('superadmin.plans.index')->with('status', 'Plan silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePlan(Request $request, ?Plan $plan = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($plan)],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['required', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['nullable', 'string', 'max:255'],
            'feature_flags' => ['nullable', 'array'],
            'feature_flags.*' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated['features'] = array_values(array_filter($validated['features'] ?? []));

        // Checkbox'ı işaretsiz bırakılan bir özellik hiç POST edilmez
        // (HTML checkbox deseni) — bu yüzden gönderilmeyen her anahtar
        // burada açıkça `false` olarak tamamlanıyor, aksi halde
        // Plan::hasFeature()'ın "ayarlanmamışsa true" varsayılanı yüzünden
        // kapatılan bir özellik yanlışlıkla açık kalırdı.
        $validated['feature_flags'] = collect(array_keys(Plan::TOGGLEABLE_FEATURES))
            ->mapWithKeys(fn (string $key) => [$key => $request->boolean("feature_flags.{$key}")])
            ->all();

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }
}
