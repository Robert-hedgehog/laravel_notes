@extends('layouts.app')

@section('title', 'Главная страница')

@section('content')
    <div class="hero">
        <h1>Заметки на Laravel</h1>
        <p>Создание, редактирование, фильтрация, цвета, приоритеты и синхронизация с сервером.</p>
        <div>
            <a href="{{ route('notes.page') }}" class="btn btn-primary">Открыть заметки</a>
        </div>
    </div>
@endsection