<?php

namespace App\Http\Controllers\Concerns;

use App\Models\DaftarPustaka;
use App\Models\Direktorat;
use App\Models\Faq;
use App\Models\FaqVersion;
use App\Models\Tag;
use App\Services\FaqSimilarityService;
use App\Services\FileImportParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Logika bersama Pratinjau Unggahan Berkas FAQ, Kata Kunci (ttag), dan Sumber Pustaka (tdaftarpustaka)
 * untuk DataEntry\FaqController dan Validator\ValidatorFaqController.
 */
trait HandlesFaqCatalogAndImport
{
    abstract protected function catalogRoutePrefix(?Request $request = null): string;

    abstract protected function catalogViewPrefix(): string;

    protected function findOrCreateSystemTag(string $rawName, int $ownDirId): ?Tag
    {
        $clean = mb_substr(trim($rawName), 0, 100);
        if ($clean === '') {
            return null;
        }

        $existing = Tag::whereRaw('LOWER(nama) = ?', [mb_strtolower($clean, 'UTF-8')])->first();
        if ($existing) {
            return $existing;
        }

        $payload = ['nama' => $clean];
        if (Tag::hasUnitColumn()) {
            $payload['tDirektorat_id'] = $ownDirId;
        }

        return Tag::create($payload);
    }

    protected function resolveOrCreateLinkPustaka(string $rawText, int $ownDirId, bool $normalizeAsUrl = false): DaftarPustaka
    {
        $normalized = $normalizeAsUrl
            ? (string) (DaftarPustaka::normalizeLink($rawText) ?? trim($rawText))
            : trim($rawText);
        $linkText  = mb_substr($normalized, 0, 500);
        $judulText = mb_substr(trim($rawText), 0, 100);

        $existing = DaftarPustaka::summary()
            ->where('link', $linkText)
            ->orWhere('judul', $judulText)
            ->first();
        if ($existing) {
            return $existing;
        }

        $payload = [
            'judul'  => $judulText !== '' ? $judulText : mb_substr($linkText, 0, 100),
            'link'   => $linkText,
            'upload' => null,
        ];
        if (DaftarPustaka::hasUnitColumn()) {
            $payload['tDirektorat_id'] = $ownDirId;
        }

        return DaftarPustaka::create($payload);
    }

    /* =========================================================================
     * PRATINJAU UNGGAHAN BERKAS FAQ (EXCEL / CSV / PDF)
     * ========================================================================= */

    public function pratinjau(Request $request)
    {
        $items = session('uploaded_faqs', []);
        $fileName = session('uploaded_filename', 'Belum ada file diunggah');

        if (empty($items)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'buatfaq')
                ->with('error', 'Belum ada berkas FAQ yang diunggah untuk ditinjau. Silakan unggah berkas terlebih dahulu.');
        }

        $tags = Tag::orderBy('nama', 'asc')->get();
        $daftarPustaka = DaftarPustaka::summary()->orderBy('id', 'desc')->get();

        return view($this->catalogViewPrefix() . '.preview', compact('items', 'fileName', 'tags', 'daftarPustaka'));
    }

    public function uploadExcel(Request $request)
    {
        $request->validate([
            'file_faq' => 'required|file|max:10240',
        ], [
            'file_faq.required' => 'Silakan pilih file Excel / CSV / PDF terlebih dahulu.',
            'file_faq.max'      => 'Ukuran file maksimal 10MB.',
        ]);

        $file = $request->file('file_faq');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'pdf'], true)) {
            return redirect()->back()->with('error', 'Format file tidak didukung. Gunakan file .XLSX, .CSV, atau .PDF.');
        }

        $nextIdStr = Faq::generateNextId();
        $startNum = (int) preg_replace('/\D/', '', $nextIdStr) ?: 1;

        $rawRows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $faqs = FileImportParser::mapRowsToFaqPreview($rawRows, $startNum);

        if (empty($faqs)) {
            return redirect()->back()->with(
                'error',
                "File {$filename} tidak berisi baris pertanyaan & jawaban yang dapat dibaca. Pastikan mengikuti format kolom: Kolom A: Pertanyaan | Kolom B: Jawaban | Kolom C: Kata Kunci."
            );
        }

        session([
            'uploaded_filename' => $filename,
            'uploaded_faqs'     => $faqs,
        ]);

        return redirect()->route($this->catalogRoutePrefix($request) . 'pratinjau')
            ->with('success', 'Berhasil membaca ' . count($faqs) . " baris FAQ dari file {$filename}!");
    }

    public function updatePreviewItem(Request $request)
    {
        $rowId = $request->input('id');
        $pertanyaan = trim((string) $request->input('pertanyaan', ''));
        $jawaban = FaqVersion::sanitizeAnswerHtml((string) $request->input('jawaban', ''));
        $tagsRaw = trim((string) $request->input('tags', ''));
        $pustakaJudul = trim((string) $request->input('pustaka_judul', ''));
        $pustakaBagian = trim((string) $request->input('pustaka_bagian', ''));

        $rawTagList = array_values(array_filter(
            array_map('trim', preg_split('/[,;\r\n|]+/', $tagsRaw)),
            fn ($t) => $t !== ''
        ));
        $tags = FileImportParser::resolveMatchingSystemTags($rawTagList);

        $similarityService = new FaqSimilarityService();
        $analysis = $similarityService->analyzeQuestion($pertanyaan, null, 30.0, $jawaban);
        $hasExactDraftMatch = (bool) ($analysis['has_exact_draft_match'] ?? false);

        $isReady = ($pertanyaan !== '' && trim(strip_tags($jawaban)) !== '' && !empty($tags) && !$hasExactDraftMatch);
        $status = $isReady ? 'ready' : 'incomplete';

        $items = session('uploaded_faqs', []);
        $updatedItem = null;

        foreach ($items as &$item) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            if ($itemKey === $rowId || $item['id'] === $rowId) {
                $item['pertanyaan']            = $pertanyaan;
                $item['jawaban']               = $jawaban;
                $item['tags']                  = $tags;
                $item['pustaka_judul']         = $pustakaJudul;
                $item['pustaka_bagian']        = $pustakaBagian !== '' ? $pustakaBagian : 'Dokumen Rujukan Resmi';
                $item['status']                = $status;
                $item['checked']               = $isReady && !($analysis['has_exact_match'] ?? false);
                $item['has_exact_match']       = (bool) ($analysis['has_exact_match'] ?? false);
                $item['exact_match']           = $analysis['exact_match'] ?? null;
                $item['has_exact_draft_match'] = $hasExactDraftMatch;
                $item['exact_draft_match']     = $analysis['exact_draft_match'] ?? null;
                $item['similar_candidates']    = $analysis['candidates'] ?? [];
                $item['max_similarity']        = $analysis['max_similarity'] ?? 0.0;
                $updatedItem = $item;
                break;
            }
        }
        unset($item);

        // Hitung ulang flag duplikat antar-baris di dalam file pratinjau yang sama
        $seenNormalizedInFile = [];
        foreach ($items as &$item) {
            $normQ = $similarityService->normalizeRaw((string) ($item['pertanyaan'] ?? ''));
            if ($normQ !== '' && isset($seenNormalizedInFile[$normQ])) {
                $item['in_file_duplicate'] = $seenNormalizedInFile[$normQ];
            } else {
                $item['in_file_duplicate'] = null;
                if ($normQ !== '') {
                    $seenNormalizedInFile[$normQ] = $item['id'] ?? ($item['row_key'] ?? '');
                }
            }
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            if ($updatedItem !== null && ($itemKey === $rowId || ($item['id'] ?? null) === $rowId)) {
                $updatedItem = $item;
            }
        }
        unset($item);

        session(['uploaded_faqs' => $items]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'item'   => $updatedItem,
                'items'  => array_map(fn ($it) => [
                    'row_key'           => $it['row_key'] ?? $it['version_id'] ?? $it['id'],
                    'id'                => $it['id'] ?? null,
                    'in_file_duplicate' => $it['in_file_duplicate'] ?? null,
                ], $items),
            ]);
        }

        return redirect()->route($this->catalogRoutePrefix($request) . 'pratinjau')
            ->with('success', "Baris {$rowId} berhasil diperbarui.");
    }

    public function deletePreviewItem(Request $request)
    {
        $rowId = $request->input('id');
        $items = session('uploaded_faqs', []);

        $items = array_values(array_filter($items, function ($item) use ($rowId) {
            $itemKey = $item['row_key'] ?? $item['version_id'] ?? $item['id'];
            return $itemKey !== $rowId && $item['id'] !== $rowId;
        }));
        session(['uploaded_faqs' => $items]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success']);
        }

        return redirect()->route($this->catalogRoutePrefix($request) . 'pratinjau')
            ->with('success', "Baris {$rowId} dihapus dari pratinjau.");
    }

    /* =========================================================================
     * DAFTAR KATA KUNCI (ttag) — KEPEMILIKAN PER UNIT + OVERRIDE ADMIK/SUPERADMIN
     * ========================================================================= */

    public function kataKunciIndex()
    {
        Tag::ensureUnitOwnershipColumn();
        $tags = Tag::with('direktorat')->withCount('faqs')->orderBy('id', 'asc')->get();
        $previewKeywords = session('uploaded_keywords', []);
        $previewKeywordsFile = session('uploaded_keywords_file', null);

        return view($this->catalogViewPrefix() . '.katakunci', compact('tags', 'previewKeywords', 'previewKeywordsFile'));
    }

    public function kataKunciStore(Request $request)
    {
        Tag::ensureUnitOwnershipColumn();

        $request->validate([
            'nama' => 'required|string|max:255',
        ], [
            'nama.required' => 'Nama kata kunci wajib diisi.',
        ]);

        $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? Direktorat::pusatId();
        $parts = preg_split('/[,;]+/', (string) $request->nama) ?: [];
        $added = 0;

        foreach ($parts as $p) {
            if ($this->findOrCreateSystemTag($p, $ownDirId) !== null) {
                $added++;
            }
        }

        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', "{$added} kata kunci berhasil disimpan ke database!");
    }

    public function kataKunciUpdate(Request $request, $id)
    {
        Tag::ensureUnitOwnershipColumn();

        $request->validate([
            'nama' => 'required|string|max:100',
        ]);

        $caller = Auth::user();
        $tag = Tag::findOrFail($id);

        if (!$tag->canBeModifiedBy($caller)) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengubah kata kunci yang dibuat oleh unit Anda sendiri.');
        }

        if ($caller && !$caller->isAdmin() && !$caller->isValidatorAdmik()) {
            $otherUnitUsage = $tag->faqs()
                ->where('tDirektorat_id', '!=', $caller->getEffectiveDirektoratId())
                ->count();
            if ($otherUnitUsage > 0) {
                return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                    ->with('error', "Kata kunci '{$tag->nama}' sedang dipakai oleh {$otherUnitUsage} FAQ unit lain dan hanya dapat diubah oleh Validator Admik atau Super Admin.");
            }
        }

        $newName = trim((string) $request->nama);
        $duplicate = Tag::whereRaw('LOWER(nama) = ?', [mb_strtolower($newName, 'UTF-8')])
            ->where('id', '!=', $tag->id)
            ->exists();
        if ($duplicate) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                ->with('error', "Kata kunci '{$newName}' sudah terdaftar di sistem.");
        }

        $tag->update(['nama' => $newName]);

        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', "Kata kunci berhasil diperbarui menjadi '{$tag->nama}'.");
    }

    public function kataKunciDestroy(Request $request, $id)
    {
        Tag::ensureUnitOwnershipColumn();

        $caller = Auth::user();
        $tag = Tag::findOrFail($id);

        if (!$tag->canBeModifiedBy($caller)) {
            abort(403, 'Akses ditolak: Anda hanya dapat menghapus kata kunci yang dibuat oleh unit Anda sendiri.');
        }

        if ($caller && !$caller->isAdmin() && !$caller->isValidatorAdmik()) {
            $otherUnitUsage = $tag->faqs()
                ->where('tDirektorat_id', '!=', $caller->getEffectiveDirektoratId())
                ->count();
            if ($otherUnitUsage > 0) {
                return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                    ->with('error', "Kata kunci '{$tag->nama}' sedang dipakai oleh {$otherUnitUsage} FAQ unit lain dan hanya dapat dihapus oleh Validator Admik atau Super Admin.");
            }
        }

        $nama = $tag->nama;
        $tag->faqs()->detach();
        $tag->delete();

        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', "Kata kunci '{$nama}' berhasil dihapus.");
    }

    public function kataKunciUpload(Request $request)
    {
        $request->validate([
            'file_katakunci' => 'required|file|max:10240',
        ], [
            'file_katakunci.required' => 'Pilih file Excel / CSV / PDF kata kunci terlebih dahulu.',
        ]);

        $file = $request->file('file_katakunci');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'pdf'], true)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                ->with('error', 'Format file tidak didukung. Gunakan file .XLSX, .CSV, atau .PDF.');
        }

        $rows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $keywords = FileImportParser::mapRowsToKeywords($rows);

        if (empty($keywords)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                ->with('error', "Tidak ditemukan kata kunci yang dapat dibaca dari file {$filename}.");
        }

        session([
            'uploaded_keywords'      => $keywords,
            'uploaded_keywords_file' => $filename,
        ]);

        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', 'Berhasil membaca ' . count($keywords) . " kata kunci dari {$filename}. Silakan tinjau pratinjau di bawah sebelum disimpan!");
    }

    public function kataKunciSaveImport(Request $request)
    {
        Tag::ensureUnitOwnershipColumn();

        $selectedKeywords = array_values(array_filter(
            (array) $request->input('keywords', []),
            fn ($kw) => trim((string) $kw) !== ''
        ));
        if (empty($selectedKeywords)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
                ->with('error', 'Pilih minimal 1 kata kunci terlebih dahulu sebelum menyimpan.');
        }

        $ownDirId = Auth::user()?->getEffectiveDirektoratId() ?? Direktorat::pusatId();
        $saved = 0;
        foreach ($selectedKeywords as $kw) {
            if ($this->findOrCreateSystemTag((string) $kw, $ownDirId) !== null) {
                $saved++;
            }
        }

        session()->forget(['uploaded_keywords', 'uploaded_keywords_file']);

        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', "{$saved} kata kunci dari file import berhasil disimpan ke tabel ttag!");
    }

    public function kataKunciCancelImport(Request $request)
    {
        session()->forget(['uploaded_keywords', 'uploaded_keywords_file']);
        return redirect()->route($this->catalogRoutePrefix($request) . 'katakunci')
            ->with('success', 'Pratinjau import kata kunci dibatalkan.');
    }

    /* =========================================================================
     * SUMBER PUSTAKA (tdaftarpustaka) — TANPA LOAD BLOB + KEPEMILIKAN PER UNIT
     * ========================================================================= */

    public function sumberPustakaIndex()
    {
        DaftarPustaka::ensurePublicPrivateEnum();
        $pustakas = DaftarPustaka::summary()
            ->with('direktorat')
            ->withCount('faqVersions')
            ->orderBy('id', 'asc')
            ->get();

        $faqCounts = DB::table('tfaqsversion')
            ->whereNotNull('tDaftarPustakas_id')
            ->select('tDaftarPustakas_id', DB::raw('COUNT(DISTINCT tFaqs_id) as total_faq'))
            ->groupBy('tDaftarPustakas_id')
            ->pluck('total_faq', 'tDaftarPustakas_id');

        foreach ($pustakas as $p) {
            $p->used_faqs_count = (int) ($faqCounts[$p->id] ?? 0);
        }

        $previewSources = session('uploaded_sources', []);
        $previewSourcesFile = session('uploaded_sources_file', null);

        return view($this->catalogViewPrefix() . '.sumberpustaka', compact('pustakas', 'previewSources', 'previewSourcesFile'));
    }

    public function sumberPustakaStore(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $request->validate([
            'judul'       => 'required|string|max:100',
            'source_kind' => 'required|in:link,upload',
            'link'        => 'nullable|string|max:500',
            'file_upload' => 'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg,webp,gif,txt|max:10240',
        ], [
            'judul.required'    => 'Judul Dokumen / Tautan wajib diisi.',
            'judul.max'         => 'Judul maksimal 100 karakter.',
            'link.max'          => 'Link / Tautan sumber pustaka maksimal 500 karakter.',
            'file_upload.mimes' => 'Format dokumen harus berupa PDF, DOC/DOCX, TXT, atau Gambar.',
        ]);

        $judulText  = mb_substr(trim((string) $request->judul), 0, 100);
        $sourceKind = $request->input('source_kind', 'link');
        $ownDirId   = Auth::user()?->getEffectiveDirektoratId() ?? Direktorat::pusatId();

        if ($sourceKind === 'upload') {
            if (!$request->hasFile('file_upload')) {
                return redirect()->back()->with('error', 'Untuk jenis input Dokumen, Anda wajib mengunggah file dokumen.');
            }

            $file = $request->file('file_upload');
            $filename = mb_substr($file->getClientOriginalName(), 0, 255);

            $payload = [
                'judul'  => $judulText,
                'link'   => $filename,
                'upload' => file_get_contents($file->getRealPath()),
            ];
            if (DaftarPustaka::hasUnitColumn()) {
                $payload['tDirektorat_id'] = $ownDirId;
            }
            DaftarPustaka::create($payload);

            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('success', "Dokumen '{$judulText}' berhasil diunggah ke Sumber Pustaka!");
        }

        if (!$request->filled('link')) {
            return redirect()->back()->with('error', 'Untuk jenis input Tautan, kolom Link / Tautan wajib diisi.');
        }

        $linkText = mb_substr((string) (DaftarPustaka::normalizeLink($request->link) ?? trim((string) $request->link)), 0, 500);
        $payload = [
            'judul'  => $judulText,
            'link'   => $linkText,
            'upload' => null,
        ];
        if (DaftarPustaka::hasUnitColumn()) {
            $payload['tDirektorat_id'] = $ownDirId;
        }
        DaftarPustaka::create($payload);

        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', "Tautan sumber pustaka '{$judulText}' berhasil ditambahkan!");
    }

    public function sumberPustakaUpdate(Request $request, $id)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $caller = Auth::user();
        $pustaka = DaftarPustaka::summary()->findOrFail($id);

        if (!$pustaka->canBeModifiedBy($caller)) {
            abort(403, 'Akses ditolak: Anda hanya dapat mengubah sumber pustaka yang dibuat oleh unit Anda sendiri.');
        }

        if ($caller && !$caller->isAdmin() && !$caller->isValidatorAdmik()) {
            $otherUnitUsage = DB::table('tfaqsversion as fv')
                ->join('tfaqs as f', 'f.id', '=', 'fv.tFaqs_id')
                ->where('fv.tDaftarPustakas_id', $pustaka->id)
                ->where('f.tDirektorat_id', '!=', $caller->getEffectiveDirektoratId())
                ->count();
            if ($otherUnitUsage > 0) {
                return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                    ->with('error', "Sumber pustaka '{$pustaka->judul_tampil}' sedang digunakan oleh FAQ unit lain dan hanya dapat diubah oleh Validator Admik atau Super Admin.");
            }
        }

        $request->validate([
            'judul'       => 'required|string|max:100',
            'link'        => 'nullable|string|max:500',
            'file_upload' => 'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg,webp,gif,txt|max:10240',
        ], [
            'judul.required'    => 'Judul Dokumen / Tautan wajib diisi.',
            'link.max'          => 'Link / Tautan sumber pustaka maksimal 500 karakter.',
            'file_upload.mimes' => 'Format dokumen harus berupa PDF, DOC/DOCX, TXT, atau Gambar.',
        ]);

        $newJudul = mb_substr(trim((string) $request->judul), 0, 100);
        $isFileRecord = !empty($pustaka->upload);

        if ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $filename = mb_substr($file->getClientOriginalName(), 0, 255);

            DaftarPustaka::where('id', $pustaka->id)->update([
                'judul'  => $newJudul,
                'link'   => $filename,
                'upload' => file_get_contents($file->getRealPath()),
            ]);

            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('success', "Berkas sumber pustaka '{$newJudul}' berhasil diperbarui!");
        }

        if ($isFileRecord) {
            DaftarPustaka::where('id', $pustaka->id)->update([
                'judul' => $newJudul,
            ]);

            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('success', "Dokumen sumber pustaka '{$newJudul}' berhasil diperbarui!");
        }

        if (!$request->filled('link')) {
            return redirect()->back()->with('error', 'Link sumber pustaka tidak boleh kosong.');
        }

        $newLink = mb_substr((string) (DaftarPustaka::normalizeLink($request->link) ?? trim((string) $request->link)), 0, 500);
        DaftarPustaka::where('id', $pustaka->id)->update([
            'judul' => $newJudul,
            'link'  => $newLink,
        ]);

        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', "Sumber pustaka '{$newJudul}' berhasil diperbarui!");
    }

    public function sumberPustakaUpload(Request $request)
    {
        $request->validate([
            'file_pustaka' => 'required|file|max:10240',
        ]);

        $file = $request->file('file_pustaka');
        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls', 'csv', 'txt', 'pdf'], true)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('error', 'Format file tidak didukung. Gunakan file .XLSX, .CSV, atau .PDF.');
        }

        $rows = FileImportParser::parseRows($file->getRealPath(), $extension);
        $sources = FileImportParser::mapRowsToSumberPustaka($rows);

        if (empty($sources)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('error', "Tidak ditemukan daftar tautan sumber pustaka yang dapat dibaca dari file {$filename}. Pastikan file mengikuti format 2 kolom: (1. Judul Tautan, 2. Tautan/Link).");
        }

        session([
            'uploaded_sources'      => $sources,
            'uploaded_sources_file' => $filename,
        ]);

        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', 'Berhasil membaca ' . count($sources) . " baris tautan dari {$filename}. Silakan pantau kesesuaian pada pratinjau di bawah!");
    }

    public function sumberPustakaSaveImport(Request $request)
    {
        DaftarPustaka::ensurePublicPrivateEnum();

        $selectedIndexes = array_map('strval', (array) $request->input('selected_indexes', []));
        $sources = session('uploaded_sources', []);
        if (empty($selectedIndexes)) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('error', 'Pilih minimal 1 tautan sumber pustaka terlebih dahulu sebelum menyimpan.');
        }
        $caller = Auth::user();
        $ownDirId = $caller?->getEffectiveDirektoratId() ?? Direktorat::pusatId();

        $saved = 0;
        foreach ($sources as $idx => $src) {
            if (in_array((string) $idx, $selectedIndexes, true)) {
                $judulName = mb_substr(trim((string) ($src['judul'] ?? '')), 0, 100);
                $rawLink   = trim((string) ($src['link'] ?? ''));
                $linkName  = mb_substr((string) (DaftarPustaka::normalizeLink($rawLink) ?? $rawLink), 0, 500);

                if ($judulName === '' && $linkName !== '') {
                    $judulName = mb_substr($linkName, 0, 100);
                }

                if ($linkName !== '') {
                    $existing = DaftarPustaka::summary()->where('link', $linkName)->first();
                    if ($existing) {
                        if ($existing->canBeModifiedBy($caller)) {
                            DaftarPustaka::where('id', $existing->id)->update(['judul' => $judulName]);
                            $saved++;
                        }
                    } else {
                        $payload = [
                            'judul'  => $judulName,
                            'link'   => $linkName,
                            'upload' => null,
                        ];
                        if (DaftarPustaka::hasUnitColumn()) {
                            $payload['tDirektorat_id'] = $ownDirId;
                        }
                        DaftarPustaka::create($payload);
                        $saved++;
                    }
                }
            }
        }

        session()->forget(['uploaded_sources', 'uploaded_sources_file']);

        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', "{$saved} tautan sumber pustaka berhasil disimpan ke tabel tdaftarpustaka!");
    }

    public function sumberPustakaCancelImport(Request $request)
    {
        session()->forget(['uploaded_sources', 'uploaded_sources_file']);
        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', 'Pratinjau import sumber pustaka dibatalkan.');
    }

    public function sumberPustakaDestroy(Request $request, $id)
    {
        $caller = Auth::user();
        $pustaka = DaftarPustaka::summary()->withCount('faqVersions')->findOrFail($id);
        $nama = $pustaka->judul_tampil;

        if (!$pustaka->canBeModifiedBy($caller)) {
            abort(403, 'Akses ditolak: Anda hanya dapat menghapus sumber pustaka yang dibuat oleh unit Anda sendiri.');
        }

        if ($pustaka->faq_versions_count > 0) {
            return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
                ->with('error', "Sumber pustaka '{$nama}' sedang digunakan oleh {$pustaka->faq_versions_count} versi FAQ dan tidak dapat dihapus.");
        }

        DaftarPustaka::where('id', $pustaka->id)->delete();

        return redirect()->route($this->catalogRoutePrefix($request) . 'sumberpustaka')
            ->with('success', "Sumber pustaka '{$nama}' berhasil dihapus.");
    }
}
