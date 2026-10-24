<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NoteController extends Controller
{
    /**
     * Tampilkan Notes & Meeting Journal
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $category = $request->input('category');
        $search = $request->input('search');

        $query = PersonalNote::where('user_id', $userId)
            ->with('agenda');

        if ($request->filled('category')) {
            $query->where('category', $category);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $notes = $query->orderBy('is_pinned', 'desc')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $myAgendas = PersonalAgenda::where('user_id', $userId)
            ->latest('start_date')
            ->take(15)
            ->get();

        $categories = [
            'bebas' => 'Catatan Bebas',
            'hasil_meeting' => 'Hasil Meeting',
            'ide_spontan' => 'Ide Spontan',
            'qa' => 'Pertanyaan & Q&A',
            'keputusan' => 'Keputusan & Tindak Lanjut',
            'jurnal' => 'Jurnal Harian',
        ];

        return view('private.notes.index', compact('notes', 'myAgendas', 'categories', 'category', 'search'));
    }

    /**
     * Simpan Catatan Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|in:bebas,hasil_meeting,ide_spontan,qa,keputusan,jurnal',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
            'tags_raw' => 'nullable|string',
            'color' => 'nullable|string|in:slate,amber,sky,emerald,rose,purple',
            'is_pinned' => 'nullable|boolean',
        ]);

        $tags = [];
        if (! empty($validated['tags_raw'])) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $validated['tags_raw']))));
        }

        PersonalNote::create([
            'user_id' => Auth::id(),
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'tags' => $tags,
            'color' => $validated['color'] ?? 'slate',
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return redirect()->back()->with('success', 'Catatan berhasil disimpan.');
    }

    /**
     * Update Catatan
     */
    public function update(Request $request, PersonalNote $note): RedirectResponse
    {
        $this->authorizeOwner($note);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|in:bebas,hasil_meeting,ide_spontan,qa,keputusan,jurnal',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
            'tags_raw' => 'nullable|string',
            'color' => 'nullable|string|in:slate,amber,sky,emerald,rose,purple',
            'is_pinned' => 'nullable|boolean',
        ]);

        $tags = [];
        if (! empty($validated['tags_raw'])) {
            $tags = array_values(array_filter(array_map('trim', explode(',', $validated['tags_raw']))));
        }

        $note->update([
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'tags' => $tags,
            'color' => $validated['color'] ?? $note->color,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return redirect()->back()->with('success', 'Catatan berhasil diperbarui.');
    }

    /**
     * Toggle Pin Status
     */
    public function togglePin(PersonalNote $note): RedirectResponse
    {
        $this->authorizeOwner($note);

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return redirect()->back()->with('success', $note->is_pinned ? 'Catatan disematkan di atas.' : 'Semat catatan dilepas.');
    }

    /**
     * Hapus Catatan
     */
    public function destroy(PersonalNote $note): RedirectResponse
    {
        $this->authorizeOwner($note);

        $note->delete();

        return redirect()->back()->with('success', 'Catatan berhasil dihapus.');
    }

    protected function authorizeOwner(PersonalNote $note): void
    {
        if ($note->user_id !== Auth::id()) {
            abort(403, 'Akses data privat tidak diizinkan.');
        }
    }
}
