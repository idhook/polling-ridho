<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PollController extends Controller
{
    /**
     * Display a listing of the polls.
     */
    public function index()
    {
        $polls = Poll::with(['questions.answers'])
            ->latest()
            ->paginate(10);

        return view('polls.index', compact('polls'));
    }

    /**
     * Show the form for creating a new poll.
     */
    public function create()
    {
        return view('polls.create');
    }

    /**
     * Store a newly created poll in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1',
            'questions.*.text' => 'required|string|max:1000',
            'questions.*.answers' => 'required|array|min:2',
            'questions.*.answers.*.text' => 'required|string|max:500',
        ], [
            'title.required' => 'Judul polling wajib diisi.',
            'title.max' => 'Judul tidak boleh lebih dari 255 karakter.',
            'status.required' => 'Status wajib dipilih.',
            'questions.required' => 'Minimal harus ada 1 pertanyaan.',
            'questions.min' => 'Minimal harus ada 1 pertanyaan.',
            'questions.*.text.required' => 'Teks pertanyaan wajib diisi.',
            'questions.*.text.max' => 'Teks pertanyaan maksimal 1000 karakter.',
            'questions.*.answers.required' => 'Setiap pertanyaan wajib memiliki jawaban.',
            'questions.*.answers.min' => 'Setiap pertanyaan minimal harus memiliki 2 jawaban.',
            'questions.*.answers.*.text.required' => 'Teks jawaban wajib diisi.',
            'questions.*.answers.*.text.max' => 'Teks jawaban maksimal 500 karakter.',
        ]);

        DB::beginTransaction();
        try {
            $poll = Poll::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);

            foreach ($validated['questions'] as $qIndex => $qData) {
                $question = $poll->questions()->create([
                    'text' => $qData['text'],
                    'order' => $qIndex,
                ]);

                foreach ($qData['answers'] as $aIndex => $aData) {
                    $question->answers()->create([
                        'text' => $aData['text'],
                        'order' => $aIndex,
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('polls.index')
                ->with('success', 'Polling berhasil dibuat!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Create Poll Error: ' . $e->getMessage());

            return back()
                ->withInput()
                ->withErrors(['error' => 'Gagal membuat polling. Silakan coba lagi.']);
        }
    }

    /**
     * Display the specified poll.
     */
    public function show(Poll $poll)
    {
        $poll->load(['questions.answers' => function ($query) {
            $query->orderBy('order');
        }])->loadCount('questions');

        return view('polls.show', compact('poll'));
    }

    /**
     * Show the form for editing the specified poll.
     */
public function edit(Poll $poll)
{
    $poll->load(['questions.answers' => function ($query) {
        $query->orderBy('order');
    }]);

    // PASS DATA KE VIEW SEBAGAI VARIABEL
    $pollData = $poll->questions->map(function ($q) {
        return [
            'id' => $q->id,
            'text' => $q->text,
            'answers' => $q->answers->map(function ($a) {
                return ['id' => $a->id, 'text' => $a->text];
            })->toArray(),
        ];
    })->toArray();

    return view('polls.edit', compact('poll', 'pollData'));
}

    /**
     * Update the specified poll in storage.
     */
    public function update(Request $request, Poll $poll)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1',
            'questions.*.id' => 'nullable|integer',
            'questions.*.text' => 'required|string|max:1000',
            'questions.*.answers' => 'required|array|min:2',
            'questions.*.answers.*.id' => 'nullable|integer',
            'questions.*.answers.*.text' => 'required|string|max:500',
        ], [
            'title.required' => 'Judul polling wajib diisi.',
            'title.max' => 'Judul tidak boleh lebih dari 255 karakter.',
            'status.required' => 'Status wajib dipilih.',
            'questions.required' => 'Minimal harus ada 1 pertanyaan.',
            'questions.min' => 'Minimal harus ada 1 pertanyaan.',
            'questions.*.text.required' => 'Teks pertanyaan wajib diisi.',
            'questions.*.text.max' => 'Teks pertanyaan maksimal 1000 karakter.',
            'questions.*.answers.required' => 'Setiap pertanyaan wajib memiliki jawaban.',
            'questions.*.answers.min' => 'Setiap pertanyaan minimal harus memiliki 2 jawaban.',
            'questions.*.answers.*.text.required' => 'Teks jawaban wajib diisi.',
            'questions.*.answers.*.text.max' => 'Teks jawaban maksimal 500 karakter.',
        ]);

        DB::beginTransaction();
        try {
            // Update poll
            $poll->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);

            // Track existing questions
            $existingQuestionIds = $poll->questions()->pluck('id')->toArray();
            $submittedQuestionIds = [];

            foreach ($validated['questions'] as $qIndex => $qData) {
                $questionId = !empty($qData['id']) ? (int) $qData['id'] : null;

                if ($questionId && in_array($questionId, $existingQuestionIds)) {
                    // UPDATE existing question
                    $question = Question::where('id', $questionId)
                        ->where('poll_id', $poll->id)
                        ->firstOrFail();
                    $question->update([
                        'text' => $qData['text'],
                        'order' => $qIndex,
                    ]);
                } else {
                    // CREATE new question
                    $question = $poll->questions()->create([
                        'text' => $qData['text'],
                        'order' => $qIndex,
                    ]);
                    $questionId = $question->id;
                }

                $submittedQuestionIds[] = $questionId;

                // === HANDLE ANSWERS ===
                $existingAnswerIds = $question->answers()->pluck('id')->toArray();
                $submittedAnswerIds = [];

                foreach ($qData['answers'] as $aIndex => $aData) {
                    $answerId = !empty($aData['id']) ? (int) $aData['id'] : null;

                    if ($answerId && in_array($answerId, $existingAnswerIds)) {
                        // UPDATE existing answer
                        $answer = Answer::where('id', $answerId)
                            ->where('question_id', $question->id)
                            ->firstOrFail();
                        $answer->update([
                            'text' => $aData['text'],
                            'order' => $aIndex,
                        ]);
                    } else {
                        // CREATE new answer
                        $answer = $question->answers()->create([
                            'text' => $aData['text'],
                            'order' => $aIndex,
                        ]);
                        $answerId = $answer->id;
                    }

                    $submittedAnswerIds[] = $answerId;
                }

                // DELETE answers yang dihapus dari form
                $question->answers()
                    ->whereNotIn('id', $submittedAnswerIds)
                    ->delete();
            }

            // DELETE questions yang dihapus dari form
            $poll->questions()
                ->whereNotIn('id', $submittedQuestionIds)
                ->delete();

            DB::commit();

            return redirect()
                ->route('polls.index')
                ->with('success', 'Polling berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Update Poll Error: ' . $e->getMessage());

            return back()
                ->withInput()
                ->withErrors(['error' => 'Gagal memperbarui polling. Silakan coba lagi.']);
        }
    }

    /**
     * Remove the specified poll from storage.
     */
    public function destroy(Poll $poll)
    {
        try {
            $poll->delete(); // Cascade delete via DB constraint

            return redirect()
                ->route('polls.index')
                ->with('success', 'Polling berhasil dihapus!');
        } catch (\Exception $e) {
            \Log::error('Delete Poll Error: ' . $e->getMessage());

            return back()
                ->withErrors(['error' => 'Gagal menghapus polling. Silakan coba lagi.']);
        }
    }
}