<x-customer-layout>
    <a href="{{ route('customer.order.show', $order) }}" class="text-sm font-medium text-brand hover:underline">← Pesanan #{{ $order->order_code }}</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Formulir Brief — Dibantu Tim</h1>

    @if ($briefLocked)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700" role="status">
            Brief terkunci — tim sudah mulai mengerjakan pesanan Anda. Butuh perubahan? Hubungi admin via WhatsApp.
        </div>
    @else
        @if ($order->isPaid())
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700" role="status">
                Tim kami menunggu jawaban brief Anda — isi agar pengerjaan bisa segera dimulai.
            </div>
        @else
            <p class="mt-2 text-sm text-gray-500">Bisa diisi sebelum atau sesudah pembayaran; masih bisa diubah sampai tim mulai mengerjakan.</p>
        @endif
    @endif

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('customer.order.brief.store', $order) }}" class="mt-6 space-y-5">
        @csrf

        <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm" {{ $briefLocked ? 'disabled' : '' }}>
            <legend class="px-2 text-sm font-semibold text-brand">Data Anak & Orang Tua</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="child_name" class="block text-sm font-medium text-gray-700">Nama lengkap anak <span class="text-red-500">*</span></label>
                    <input id="child_name" name="child_name" value="{{ old('child_name', $brief->child_name ?? '') }}" maxlength="100" required
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    @error('child_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="child_nickname" class="block text-sm font-medium text-gray-700">Nama panggilan</label>
                    <input id="child_nickname" name="child_nickname" value="{{ old('child_nickname', $brief->child_nickname ?? '') }}" maxlength="40"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="father_name" class="block text-sm font-medium text-gray-700">Nama ayah</label>
                    <input id="father_name" name="father_name" value="{{ old('father_name', $brief->father_name ?? '') }}" maxlength="100"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="mother_name" class="block text-sm font-medium text-gray-700">Nama ibu</label>
                    <input id="mother_name" name="mother_name" value="{{ old('mother_name', $brief->mother_name ?? '') }}" maxlength="100"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
            </div>
        </fieldset>

        <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm" {{ $briefLocked ? 'disabled' : '' }}>
            <legend class="px-2 text-sm font-semibold text-brand">Detail Acara</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="event_date" class="block text-sm font-medium text-gray-700">Tanggal & jam acara</label>
                    <input id="event_date" name="event_date" type="datetime-local" value="{{ old('event_date', $brief?->event_date?->format('Y-m-d\\TH:i')) }}"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="event_time_label" class="block text-sm font-medium text-gray-700">Label jam (mis. "08.00 – Selesai")</label>
                    <input id="event_time_label" name="event_time_label" value="{{ old('event_time_label', $brief->event_time_label ?? '') }}" maxlength="40"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div class="sm:col-span-2">
                    <label for="address" class="block text-sm font-medium text-gray-700">Alamat acara</label>
                    <textarea id="address" name="address" rows="2" maxlength="300"
                              class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('address', $brief->address ?? '') }}</textarea>
                </div>
                <div>
                    <label for="address_detail" class="block text-sm font-medium text-gray-700">Detail alamat (opsional)</label>
                    <input id="address_detail" name="address_detail" value="{{ old('address_detail', $brief->address_detail ?? '') }}" maxlength="200"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="maps_url" class="block text-sm font-medium text-gray-700">Link Google Maps</label>
                    <input id="maps_url" name="maps_url" type="url" value="{{ old('maps_url', $brief->maps_url ?? '') }}" maxlength="500"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    @error('maps_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="dress_code" class="block text-sm font-medium text-gray-700">Dress code (opsional)</label>
                    <input id="dress_code" name="dress_code" value="{{ old('dress_code', $brief->dress_code ?? '') }}" maxlength="100"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="wa_number" class="block text-sm font-medium text-gray-700">No. WA konfirmasi (62…)</label>
                    <input id="wa_number" name="wa_number" value="{{ old('wa_number', $brief->wa_number ?? '') }}" maxlength="20"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                </div>
            </div>
        </fieldset>

        <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm" {{ $briefLocked ? 'disabled' : '' }}>
            <legend class="px-2 text-sm font-semibold text-brand">Preferensi Penulisan & Foto</legend>

            <label for="style_notes" class="block text-sm font-medium text-gray-700">Gaya bahasa & contoh kalimat yang disukai</label>
            <textarea id="style_notes" name="style_notes" rows="4" maxlength="2000"
                      placeholder="Mis. pilih gaya formal. Contoh yang saya suka: \"Dengan penuh rasa syukur, kami mengundang…\""
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('style_notes', $brief->style_notes ?? '') }}</textarea>
            <p class="mt-1 text-xs text-gray-400">Formal / santai / puisi — tuliskan juga kalimat contoh yang Anda sukai.</p>

            <label for="photo_note" class="mt-4 block text-sm font-medium text-gray-700">Instruksi foto (cover, galeri maks 20, 2 latar)</label>
            <textarea id="photo_note" name="photo_note" rows="3" maxlength="2000"
                      placeholder="Mis. foto ke-3 untuk cover; 8 foto galeri; latar pakai foto makan."
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('photo_note', $brief->photo_note ?? '') }}</textarea>

            <label for="quote" class="mt-4 block text-sm font-medium text-gray-700">Teks doa / kutipan (opsional)</label>
            <textarea id="quote" name="quote" rows="3" maxlength="2000"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('quote', $brief->quote ?? '') }}</textarea>

            <label for="host_name" class="mt-4 block text-sm font-medium text-gray-700">Nama keluarga pengirim</label>
            <input id="host_name" name="host_name" value="{{ old('host_name', $brief->host_name ?? '') }}" maxlength="120"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">

            <label for="share_message" class="mt-4 block text-sm font-medium text-gray-700">Pesan penutup untuk tamu (opsional)</label>
            <textarea id="share_message" name="share_message" rows="2" maxlength="500"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('share_message', $brief->share_message ?? '') }}</textarea>
        </fieldset>

        @if (! $briefLocked)
            <button type="submit" class="rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan Brief</button>
        @endif
    </form>
</x-customer-layout>
