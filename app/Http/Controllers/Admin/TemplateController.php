<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateFormRequest;
use App\Http\Requests\Admin\ThemeZipRequest;
use App\Models\Category;
use App\Models\Template;
use App\Services\ThemeLocator;
use App\Services\ThemeZipInstaller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates.index', [
            'templates' => Template::query()
                ->with('category')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.templates.create', [
            'categories' => $this->categoryOptions(),
            'themes' => ThemeLocator::options(),
            'zipThemes' => app(ThemeZipInstaller::class)->installed(),
            'registeredFolders' => Template::query()
                ->whereNotNull('folder_path')
                ->pluck('folder_path')
                ->unique()
                ->values()
                ->all(),
        ]);
    }

    public function store(TemplateFormRequest $request): RedirectResponse
    {
        $template = Template::create($this->payload($request, null));

        return redirect()
            ->route('admin.templates.index')
            ->with('status', "Template \"{$template->name}\" berhasil dibuat.");
    }

    public function edit(Template $template): View
    {
        return view('admin.templates.edit', [
            'template' => $template,
            'categories' => $this->categoryOptions(),
            'themes' => ThemeLocator::options(),
        ]);
    }

    public function update(TemplateFormRequest $request, Template $template): RedirectResponse
    {
        $template->update($this->payload($request, $template));

        return redirect()
            ->route('admin.templates.index')
            ->with('status', "Template \"{$template->name}\" berhasil diperbarui.");
    }

    public function destroy(Template $template): RedirectResponse
    {
        // Template dipakai order/undangan lama → jangan hapus (riwayat tetap utuh).
        if ($template->invitations()->exists() || $template->orders()->exists()) {
            return back()->withErrors(
                'Template masih dipakai undangan/order. Nonaktifkan saja agar tidak muncul di katalog.'
            );
        }

        $this->deleteThumbnail($template);
        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('status', 'Template berhasil dihapus.');
    }

    /**
     * Pasang/update tema dari ZIP (docs/04 §3, docs/06 §7).
     * Mode pasang → daftarkan draft Template (nonaktif) otomatis;
     * mode update → sinkronkan settings_schema + deskripsi manifest.
     */
    public function zipInstall(ThemeZipRequest $request): RedirectResponse
    {
        $result = app(ThemeZipInstaller::class)->install(
            (string) $request->file('theme_zip')->getRealPath()
        );

        $folder = $result['folder'];

        if ($result['mode'] === 'update') {
            foreach (Template::query()->where('folder_path', $folder)->get() as $template) {
                if (is_array($result['settings_schema'])) {
                    $template->settings_schema = $result['settings_schema'];
                }

                if (filled($result['description'])) {
                    $template->description = $result['description'];
                }

                $template->save();
            }

            return redirect()
                ->route('admin.templates.index')
                ->with('status', "Tema \"{$folder}\" diperbarui: v{$result['previous_version']} → v{$result['version']}. Versi lama tersimpan di storage/app/theme-backup/{$folder}.");
        }

        $categoryId = Category::query()->orderBy('name')->value('id');

        if ($categoryId === null) {
            return redirect()
                ->route('admin.templates.create')
                ->with('status', "Tema \"{$result['name']}\" v{$result['version']} terpasang. Buat kategori dulu, lalu daftarkan dengan folder \"{$folder}\".");
        }

        $template = Template::create([
            'category_id' => $categoryId,
            'name' => $result['name'],
            'slug' => $this->uniqueSlug(Str::slug($result['name']) ?: $folder),
            'folder_path' => $folder,
            'description' => $result['description'],
            'price' => 0,
            'settings_schema' => $result['settings_schema'],
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.templates.edit', $template)
            ->with('status', "Tema \"{$result['name']}\" v{$result['version']} terpasang dan didaftarkan sebagai draft (nonaktif). Lengkapi kategori/harga/thumbnail, uji render, lalu aktifkan.");
    }

    /**
     * Hapus tema hasil pasang ZIP beserta backup-nya (docs/04 §3).
     * Ditolak bila masih ada baris Template, folder dilindungi, atau tema dev/git.
     */
    public function themeDestroy(string $folder): RedirectResponse
    {
        if (Template::query()->where('folder_path', $folder)->exists()) {
            return back()->withErrors(
                'Folder tema masih dipakai baris Template — hapus/nonaktifkan template dulu sebelum menghapus tema.'
            );
        }

        app(ThemeZipInstaller::class)->uninstall($folder);

        return redirect()
            ->route('admin.templates.index')
            ->with('status', "Tema \"{$folder}\" beserta backup-nya berhasil dihapus.");
    }

    /**
     * "Uji Render Schema" — pratinjau form editor customer dari JSON
     * yang belum tersimpan (docs/04 §3). Hanya admin; read-only.
     */
    public function schemaPreview(Request $request): View
    {
        $validated = $request->validate([
            'settings_schema' => ['nullable', 'json', new \App\Rules\ValidSettingsSchema],
        ]);

        $template = new Template(['settings_schema' => []]);
        $template->forceFill(['settings_schema' => $validated['settings_schema'] ?? []]);

        return view('admin.partials.schema-preview', [
            'groups' => \App\Services\InvitationSchema::groups($template),
        ]);
    }

    private function categoryOptions(): array
    {
        return \App\Models\Category::orderBy('name')->pluck('name', 'id')->all();
    }

    /** Slug unik untuk draft Template hasil pasang tema ZIP. */
    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;

        while (Template::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Susun data template dari request ter-validated + simpan thumbnail
     * ke disk public `uploads/templates` (docs/04 §3, maks 1 MB via FormRequest).
     */
    private function payload(TemplateFormRequest $request, ?Template $template): array
    {
        $data = $request->safe()->except(['thumbnail', 'settings_schema']);
        $data['settings_schema'] = filled($request->input('settings_schema'))
            ? json_decode((string) $request->input('settings_schema'), true)
            : null;

        if ($request->hasFile('thumbnail')) {
            $this->deleteThumbnail($template);

            $data['thumbnail_path'] = 'storage/'.$request->file('thumbnail')->store('uploads/templates', 'public');
        }

        // Schema kosong = pakai fallback schema bawaan tema.
        if ($data['settings_schema'] === null) {
            unset($data['settings_schema']);
        }

        return $data;
    }

    private function deleteThumbnail(?Template $template): void
    {
        if ($template === null || blank($template->thumbnail_path)) {
            return;
        }

        $path = (string) $template->thumbnail_path;

        if (str_starts_with($path, 'storage/uploads/templates/')
            && ! preg_match('#^https?://#i', $path)) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
