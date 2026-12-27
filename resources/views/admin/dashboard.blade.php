<x-admin-layout>
    <h1 class="text-2xl font-semibold text-ink">Dashboard Admin</h1>
    <p class="mt-1 text-sm text-gray-500">Ringkasan operasional KhitanInvitation.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Pesanan" :value="$stats['orders_total']" />
        <x-stat-card label="Menunggu Verifikasi" :value="$stats['orders_pending']" />
        <x-stat-card label="Undangan Terbit" :value="$stats['invitations_published']" />
        <x-stat-card label="Pelanggan" :value="$stats['customers']" />
    </div>

    <div class="mt-8 rounded-2xl border border-border bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-ink">Pesanan Mode Dibantu (assisted)</h2>
        <p class="mt-1 text-sm text-gray-500">Total {{ $stats['orders_assisted'] }} pesanan dengan layanan dibantu tim.</p>
        <p class="mt-4 text-xs text-gray-400">Manajemen pesanan lengkap menyusul di Fase 3.</p>
    </div>
</x-admin-layout>
