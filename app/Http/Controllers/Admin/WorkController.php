<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvitationDataRequest;
use App\Models\Order;
use App\Services\InvitationDataWriter;
use App\Services\InvitationSchema;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Antrean pengerjaan "Dibantu Admin" (docs/04 §5b): order assisted yang
 * sudah dibayar → admin menyetel undangan dari brief customer.
 */
class WorkController extends Controller
{
    public function index(): View
    {
        $works = Order::query()
            ->with(['user', 'template', 'invitation'])
            ->where('setup_mode', 'assisted')
            ->whereIn('status', ['active', 'review'])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.works.index', ['works' => $works]);
    }

    public function show(Order $order): View
    {
        if ($order->setup_mode !== 'assisted') {
            abort(404);
        }

        $order->load(['user', 'template', 'invitation', 'brief']);

        $invitation = $order->invitation;

        return view('admin.works.show', [
            'order' => $order,
            'invitation' => $invitation,
            'brief' => $order->brief,
            'briefLocked' => $order->work_status !== 'todo',
            'waNumber' => $order->user?->phone ?? SettingService::get('admin.wa_number', ''),
            'groups' => ($invitation?->template) ? \App\Services\InvitationSchema::groups($invitation->template) : [],
        ]);
    }

    /**
     * "Mulai Kerjakan": brief customer terkunci (docs/04 §5b alur 1).
     */
    public function start(Order $order): RedirectResponse
    {
        if (! $this->assertWorkable($order)) {
            return back()->withErrors('Order pengerjaan ini tidak dalam kondisi bisa dimulai.');
        }

        $order->forceFill(['work_status' => 'in_progress'])->save();

        return back()->with('status', 'Pengerjaan dimulai — brief customer terkunci.');
    }

    /**
     * "Selesai & Minta Review": customer menerima banner review di /app.
     */
    public function complete(Order $order): RedirectResponse
    {
        if ($order->work_status !== 'in_progress') {
            return back()->withErrors('Tekan "Mulai Kerjakan" dulu sebelum menyelesaikan.');
        }

        $order->forceFill(['work_status' => 'done', 'status' => 'review'])->save();

        return back()->with('status', 'Undangan selesai disetel — customer diminta review di /app.');
    }

    /**
     * Simpan grup data undangan langsung dari halaman pengerjaan (kanan).
     */
    public function updateInvitation(InvitationDataRequest $request, Order $order): RedirectResponse
    {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return back()->withErrors('Order ini belum punya undangan.');
        }

        $template = $invitation->template;

        $allowedKeys = $template === null ? [] : collect(InvitationSchema::groups($template))
            ->flatMap(fn (array $group): array => array_column($group['fields'], 'key'))
            ->all();

        $fields = collect((array) $request->input('fields', []))
            ->only($allowedKeys)
            ->map(fn ($value): ?string => $value === null ? null : (string) $value)
            ->all();

        app(InvitationDataWriter::class)->write(
            $invitation,
            $fields,
            $request->has('features') ? (array) $request->input('features', []) : null,
            $request->has('agenda') ? (array) $request->input('agenda', []) : null,
        );

        return redirect()
            ->route('admin.works.show', $order)
            ->with('status', 'Data undangan tersimpan.');
    }

    private function assertWorkable(Order $order): bool
    {
        return $order->setup_mode === 'assisted'
            && in_array($order->status, ['active', 'review'], true)
            && $order->work_status === 'todo';
    }
}
