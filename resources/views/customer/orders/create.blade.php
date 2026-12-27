<x-customer-layout>
    <a href="{{ route('public.catalog') }}" class="text-sm font-medium text-brand hover:underline">← Katalog template</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Pesan Undangan</h1>

    <form method="POST" action="{{ route('customer.order.store', $template) }}" class="mt-6 grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="space-y-5 lg:col-span-2">
            <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <legend class="px-2 text-sm font-semibold text-brand">Mode Layanan</legend>

                <label class="flex items-start gap-3 rounded-xl border border-border p-4 {{ old('setup_mode', 'self_service') === 'self_service' ? 'border-brand' : '' }}">
                    <input type="radio" name="setup_mode" value="self_service" {{ old('setup_mode', 'self_service') === 'self_service' ? 'checked' : '' }}
                           class="mt-1 h-4 w-4 text-brand focus:ring-brand/30">
                    <span>
                        <span class="block text-sm font-semibold text-ink">Saya isi sendiri</span>
                        <span class="mt-0.5 block text-xs text-gray-500">Editor ramah awam — pilih template, isi data, publish sendiri.</span>
                    </span>
                </label>

                @if (! $template->is_free_trial)
                    <label class="mt-3 flex items-start gap-3 rounded-xl border border-border p-4 {{ old('setup_mode') === 'assisted' ? 'border-brand' : '' }}">
                        <input type="radio" name="setup_mode" value="assisted" {{ old('setup_mode') === 'assisted' ? 'checked' : '' }}
                               class="mt-1 h-4 w-4 text-brand focus:ring-brand/30">
                        <span>
                            <span class="block text-sm font-semibold text-ink">Dibantu Tim (+Rp {{ number_format($assistedFee, 0, ',', '.') }})</span>
                            <span class="mt-0.5 block text-xs text-gray-500">Isi formulir brief singkat — tim kami menyetel undangan untuk Anda, lalu Anda review.</span>
                        </span>
                    </label>
                @endif
                @error('setup_mode') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <legend class="px-2 text-sm font-semibold text-brand">Judul Undangan</legend>
                <label for="title" class="block text-sm font-medium text-gray-700">Judul internal <span class="text-red-500">*</span></label>
                <input id="title" name="title" value="{{ old('title') }}" maxlength="60" required
                       placeholder="Mis. Undangan Addar"
                       class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <p class="mt-1 text-xs text-gray-400">Hanya untuk memudahkan Anda membedakan undangan — tidak tampil ke tamu.</p>
                @error('title') <p class="mt-1 text-xs text-red-600" aria-describedby="title">{{ $message }}</p> @enderror

                <label for="notes" class="mt-4 block text-sm font-medium text-gray-700">Catatan untuk admin (opsional)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000"
                          class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('notes') }}</textarea>
            </fieldset>
        </div>

        <aside class="h-fit rounded-2xl border border-border bg-white p-5 shadow-sm lg:sticky lg:top-6">
            <img src="{{ $template->thumbnail ? \Illuminate\Support\Facades\Storage::disk('public')->url($template->thumbnail) : asset('templates/khitan-classic/assets/img/cover-link-og.jpg') }}"
                 alt="Thumbnail {{ $template->name }}" class="aspect-[3/4] w-full rounded-xl object-cover ring-1 ring-border">
            <h2 class="mt-4 font-semibold text-ink">{{ $template->name }}</h2>

            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Harga template</dt>
                    <dd class="font-medium text-ink">Rp {{ number_format($price, 0, ',', '.') }}</dd>
                </div>
                @if ($template->discount_price)
                    <div class="flex justify-between gap-3 text-xs">
                        <dt class="text-gray-400">Harga normal</dt>
                        <dd class="text-gray-400 line-through">Rp {{ number_format((float) $template->price, 0, ',', '.') }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-3">
                    <dt class="text-gray-500">Trial gratis</dt>
                    <dd class="font-medium {{ $template->is_free_trial ? 'text-emerald-600' : 'text-gray-400' }}">{{ $template->is_free_trial ? 'Ya — langsung bisa diedit' : 'Tidak' }}</dd>
                </div>
            </dl>

            <p class="mt-4 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-500">
                Nominal transfer dengan <strong>kode unik 3 digit</strong> ditampilkan setelah pesanan dibuat — untuk pencocokan pembayaran.
                Pesanan hangus otomatis setelah {{ $expireHours }} jam tanpa bayar.
            </p>

            <button type="submit" class="mt-4 w-full rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-paper hover:bg-brand-dark">
                {{ $template->is_free_trial ? 'Ambil Undangan Trial' : 'Buat Pesanan' }}
            </button>
            @error('notes') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
        </aside>
    </form>
</x-customer-layout>
