@extends('layouts.app')

@section('title', 'Daftar Polling')

@section('breadcrumb')
    <span class="mx-2 text-gray-400">/</span>
    <span class="text-gray-900">Daftar Polling</span>
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Daftar Polling</h1>
        <a href="{{ route('polls.create') }}" class="bg-green-600 hover:bg-gray-700 text-white px-5 py-2.5 rounded-lg font-medium shadow-sm transition">
            <i class="fas fa-plus-circle"></i> Buat Polling Baru
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        </div>
    @endif

    @if($polls->isEmpty())
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <p class="text-gray-500 text-lg">Belum ada polling. <a href="{{ route('polls.create') }}" class="text-blue-600 hover:underline">Buat polling baru</a>.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($polls as $poll)
                <div class="bg-white rounded-lg shadow hover:shadow-lg transition p-6">
                    <div class="flex justify-between items-start mb-3">
                        <h2 class="text-xl font-semibold text-gray-900">{{ $poll->title }}</h2>
                        <span class="px-3 py-1 rounded-full text-xs font-medium {{ $poll->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $poll->status === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                        </span>
                    </div>

                    @if($poll->description)
                        <p class="text-gray-600 mb-4 text-sm">{{ Str::limit($poll->description, 100) }}</p>
                    @endif

                    <div class="text-sm text-gray-500 mb-4">
                        <i class="fas fa-question-circle"></i> {{ $poll->questions->count() }} Pertanyaan
                    </div>

                    <div class="flex gap-2">
                        <a href="{{ route('polls.show', $poll) }}" class="flex-1 bg-blue-600 hover:bg-blue-700 text-blue text-center py-2 rounded-lg text-sm font-medium transition">
                            Lihat
                        </a>
                        <a href="{{ route('polls.edit', $poll) }}" class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-blue text-center py-2 rounded-lg text-sm font-medium transition">
                            Edit
                        </a>
                        <form action="{{ route('polls.destroy', $poll) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus polling ini?')" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="bg-red-600 hover:bg-red-700 text-blue px-4 py-2 rounded-lg text-sm font-medium transition">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection