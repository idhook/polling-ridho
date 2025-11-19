@extends('layouts.app')

@section('title', $poll->title)

@section('breadcrumb')
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-900">{{ $poll->title }}</span>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow">
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4 rounded-t-lg">
            <div class="flex justify-between items-center">
                <h4 class="text-xl font-semibold"><i class="fas fa-poll"></i> {{ $poll->title }}</h4>
                <span class="px-3 py-1 rounded-full text-sm font-medium {{ $poll->status === 'active' ? 'bg-green-600' : 'bg-red-600' }}">
                    {{ $poll->status === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                </span>
            </div>
        </div>

        <div class="p-6">
            @if($poll->description)
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <p class="text-blue-800"><i class="fas fa-info-circle"></i> {{ $poll->description }}</p>
                </div>
            @endif

            <div class="text-sm text-gray-600 mb-6">
                <span><i class="fas fa-calendar"></i> Dibuat: {{ $poll->created_at->format('d M Y H:i') }}</span>
                @if($poll->updated_at->gt($poll->created_at))
                    <span class="ml-4"><i class="fas fa-edit"></i> Diupdate: {{ $poll->updated_at->format('d M Y H:i') }}</span>
                @endif
            </div>

            <hr class="my-6">

            <h5 class="text-lg font-semibold mb-4"><i class="fas fa-question-circle text-blue-600"></i> Pertanyaan ({{ $poll->questions->count() }})</h5>

            @foreach($poll->questions as $qIndex => $question)
                <div class="border rounded-lg p-5 mb-4 bg-gray-50">
                    <h6 class="font-medium text-gray-800 mb-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 text-white rounded-full text-sm mr-2">
                            {{ $qIndex + 1 }}
                        </span>
                        {{ $question->text }}
                    </h6>
                    <div class="space-y-2 ml-10">
                        @foreach($question->answers as $aIndex => $answer)
                            <div class="flex items-center gap-3 py-2">
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-blue-300 text-gray-700 rounded-full text-sm font-medium">
                                    {{ chr(65 + $aIndex) }}
                                </span>
                                <span class="text-gray-700">{{ $answer->text }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="bg-gray-50 px-6 py-4 rounded-b-lg border-t">
            <div class="flex gap-3">
                <a href="{{ route('polls.index') }}" class="bg-gray-600 hover:bg-gray-700 text-black px-5 py-2.5 rounded-lg font-medium transition">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="{{ route('polls.edit', $poll) }}" class="bg-yellow-500 hover:bg-yellow-600 text-black px-5 py-2.5 rounded-lg font-medium transition">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <form action="{{ route('polls.destroy', $poll) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?')" class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-black px-5 py-2.5 rounded-lg font-medium transition">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection