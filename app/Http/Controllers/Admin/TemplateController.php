<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateFormRequest;
use App\Models\Template;
use App\Services\ThemeLocator;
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
            'themes' => ThemeLocator::themes(),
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
            'themes' => ThemeLocator::themes(),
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
