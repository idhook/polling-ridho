{{-- resources/views/polls/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Edit Polling')

@section('breadcrumb')
    <span class="mx-2">/</span>
    <span>Edit Polling</span>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="bg-yellow-600 text-black px-6 py-3 rounded-t-lg -m-6 mb-6">
            <h1 class="text-xl font-bold">Edit Polling</h1>
        </div>

        <form method="POST" action="{{ route('polls.update', $poll) }}" id="pollForm">
            @csrf
            @method('PUT')

            <!-- Judul & Status -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700">Judul Polling <span class="text-red-600">*</span></label>
                    <input id="title" type="text" name="title" value="{{ old('title', $poll->title) }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('title') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status <span class="text-red-600">*</span></label>
                    <select name="status" id="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="active" {{ old('status', $poll->status) == 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ old('status', $poll->status) == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </div>
            </div>

            <!-- Deskripsi -->
            <div class="mb-6">
                <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi</label>
                <textarea name="description" id="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $poll->description) }}</textarea>
            </div>

            <hr class="my-8">

            <!-- Pertanyaan -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Pertanyaan</h3>
                    <button type="button" id="addQuestionBtn" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-black text-sm font-medium rounded-md">
                        <i class="fas fa-plus mr-2"></i> Tambah Pertanyaan
                    </button>
                </div>

                <div id="questionsContainer" class="space-y-6"></div>

                @error('questions')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tombol -->
            <div class="flex items-center gap-4">
                <button type="submit" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-blue font-medium rounded-md">
                    <i class="fas fa-save mr-2"></i> Update Polling
                </button>
                <a href="{{ route('polls.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// DATA DARI CONTROLLER (SUDAH JSON ENCODED DI PHP)
const pollData = @json($pollData ?? []);

// Jalankan setelah DOM siap
document.addEventListener('DOMContentLoaded', function () {
    pollData.forEach(q => addQuestion(q.id, q.text, q.answers));
    if (pollData.length === 0) addQuestion();
    document.getElementById('addQuestionBtn').addEventListener('click', () => addQuestion());
});

let questionCount = 0;

function addQuestion(questionId = '', questionText = '', answers = []) {
    const container = document.getElementById('questionsContainer');
    const qIndex = questionCount++;

    const div = document.createElement('div');
    div.className = 'border border-gray-200 rounded-lg p-5 bg-gray-50 question-card';
    div.id = `question-${qIndex}`;
    div.innerHTML = `
        <input type="hidden" name="questions[${qIndex}][id]" value="${questionId}">

        <div class="flex justify-between items-center mb-4">
            <h4 class="text-base font-medium text-gray-900">Pertanyaan ${qIndex + 1}</h4>
            <button type="button" onclick="removeQuestion(${qIndex})" class="text-red-600 hover:text-red-800 text-sm">
                <i class="fas fa-trash"></i> Hapus
            </button>
        </div>

        <input type="text" name="questions[${qIndex}][text]" value="${questionText}" placeholder="Tulis pertanyaan..." required
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

        <div class="mt-4 flex justify-between items-center">
            <span class="text-sm font-medium text-gray-700">Pilihan Jawaban</span>
            <button type="button" onclick="addAnswer(${qIndex})" class="text-indigo-600 hover:text-indigo-800 text-sm">
                <i class="fas fa-plus"></i> Tambah Jawaban
            </button>
        </div>

        <div id="answers-${qIndex}" class="mt-3 space-y-3"></div>
    `;

    container.appendChild(div);
    answers.forEach(a => addAnswer(qIndex, a.id, a.text));
    if (answers.length === 0) { addAnswer(qIndex); addAnswer(qIndex); }
    updateNumbers();
}

function removeQuestion(index) {
    if (document.querySelectorAll('.question-card').length <= 1) {
        alert('Minimal harus ada 1 pertanyaan!');
        return;
    }
    document.getElementById(`question-${index}`).remove();
    updateNumbers();
}

function addAnswer(qIndex, answerId = '', answerText = '') {
    const container = document.getElementById(`answers-${qIndex}`);
    const aIndex = container.children.length;

    const div = document.createElement('div');
    div.className = 'flex gap-3 items-center answer-item';
    div.innerHTML = `
        <input type="hidden" name="questions[${qIndex}][answers][${aIndex}][id]" value="${answerId}">
        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 text-sm font-medium">
            ${String.fromCharCode(65 + aIndex)}
        </span>
        <input type="text" name="questions[${qIndex}][answers][${aIndex}][text]" value="${answerText}" placeholder="Teks jawaban..." required
               class="flex-1 mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <button type="button" onclick="removeAnswer(this, ${qIndex})"
                class="text-red-600 hover:text-red-800 ${aIndex < 1 ? 'opacity-50 cursor-not-allowed' : ''}"
                ${aIndex < 1 ? 'disabled' : ''}>
            <i class="fas fa-trash"></i>
        </button>
    `;
    container.appendChild(div);
    updateAnswerButtons(qIndex);
}

function removeAnswer(button, qIndex) {
    const container = document.getElementById(`answers-${qIndex}`);
    if (container.children.length <= 2) {
        alert('Minimal harus ada 2 jawaban!');
        return;
    }
    button.parentElement.remove();
    updateAnswerLabels(qIndex);
}

function updateAnswerLabels(qIndex) {
    const answers = document.querySelectorAll(`#answers-${qIndex} .answer-item`);
    answers.forEach((el, i) => {
        el.querySelector('span').textContent = String.fromCharCode(65 + i);
        el.querySelector('input[type=text]').name = `questions[${qIndex}][answers][${i}][text]`;
        const hidden = el.querySelector('input[type=hidden]');
        if (hidden) hidden.name = `questions[${qIndex}][answers][${i}][id]`;
    });
    updateAnswerButtons(qIndex);
}

function updateAnswerButtons(qIndex) {
    const container = document.getElementById(`answers-${qIndex}`);
    const buttons = container.querySelectorAll('button[onclick^="removeAnswer"]');
    const disable = container.children.length <= 2;
    buttons.forEach(btn => {
        btn.disabled = disable;
        btn.classList.toggle('opacity-50', disable);
        btn.classList.toggle('cursor-not-allowed', disable);
    });
}

function updateNumbers() {
    document.querySelectorAll('.question-card').forEach((el, i) => {
        el.querySelector('h4').textContent = `Pertanyaan ${i + 1}`;
    });
}
</script>
@endpush