<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashSessionRequest;
use App\Models\CashSession;
use App\Models\Payment;
use App\Services\Billing\CashRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Caja diaria: apertura, resumen por método de pago y cierre.
 */
class CashSessionController extends Controller
{
    public function __construct(private readonly CashRegisterService $cash) {}

    public function index(): View
    {
        Gate::authorize('viewAny', CashSession::class);

        $current = $this->cash->current();

        return view('cash.index', [
            'current' => $current,
            'totalsByMethod' => $current
                ? Payment::query()->where('cash_session_id', $current->id)->selectRaw('method, SUM(amount) as total')->groupBy('method')->toBase()->pluck('total', 'method')
                : collect(),
            'expectedCents' => $current?->expectedCashCents(),
            'history' => CashSession::query()->whereNotNull('closed_at')->with(['opener', 'closer'])->latest('id')->limit(config('vetcare.per_page.cash_sessions'))->get(),
        ]);
    }

    public function store(CashSessionRequest $request): RedirectResponse
    {
        Gate::authorize('open', CashSession::class);

        $this->cash->open($request->cents('opening_amount'), $request->user());

        return back()->with('success', 'Caja abierta.');
    }

    public function close(CashSessionRequest $request, CashSession $session): RedirectResponse
    {
        Gate::authorize('close', $session);

        $session = $this->cash->close($session, $request->cents('counted_amount'), $request->user(), $request->validated('notes'));

        $difference = $session->differenceCents();

        return back()->with('success', 'Caja cerrada. '.match (true) {
            $difference === 0 => 'El efectivo cuadra.',
            $difference > 0 => 'Sobrante de '.money($difference / 100).'.',
            default => 'Faltante de '.money(abs($difference) / 100).'.',
        });
    }
}
