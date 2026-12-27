<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\BriefRequest;
use App\Models\Order;
use App\Services\InvitationCompleteness;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Formulir brief jalur "Dibantu Tim" (docs/07 §2): pertanyaan ramah awam
 * berdasar kolom order_briefs; terkunci setelah admin mulai mengerjakan.
 */
class OrderBriefController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);
        $this->assertAssisted($order);

        $order->load(['template', 'invitation']);

        return view('customer.orders.brief', [
            'order' => $order,
            'brief' => $order->brief()->first(),
            'briefLocked' => $order->work_status !== 'todo',
            'agenda' => $order->brief?->agenda ?? [['time' => '', 'title' => '']],
            'styleOptions' => $this->styleOptions(),
        ]);
    }

    public function store(BriefRequest $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $this->assertAssisted($order);

        if ($order->work_status !== 'todo') {
            return back()->withErrors('Brief sudah terkunci — tim sedang mengerjakan pesanan Anda. Hubungi admin bila ada perubahan.');
        }

        $validated = $request->validated();

        // WA RSVP dinormalisasi ke 62… (docs/07 §3).
        $normalizedWa = InvitationCompleteness::normalizeWa($validated['wa_number'] ?? null);

        $order->brief()->updateOrCreate(
            ['order_id' => $order->getKey()],
            Arr::except($validated, ['wa_number'])
            + ['wa_number' => $normalizedWa]
        );

        return back()->with('status', 'Brief tersimpan. Anda masih bisa mengubahnya sampai tim mulai mengerjakan.');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);
    }

    private function assertAssisted(Order $order): void
    {
        if ($order->setup_mode !== 'assisted') {
            abort(404);
        }
    }

    /**
     * Pilihan gaya copywriting + contoh kalimat (docs/07 §2).
     *
     * @return array<string, string>
     */
    private function styleOptions(): array
    {
        return [
            'formal' => 'Formal — "Kepada Yth. Bapak/Ibu/Saudara/i, dengan hormat kami mengundang…"',
            'santai' => 'Santai — "Halo! Kamu diundang ke acara spesial kami, jangan sampai terlewat ya…"',
            'puisi' => 'Puisi — "Di hari yang penuh berkah ini, kami menanti doa dan langkahmu…"',
        ];
    }
}
