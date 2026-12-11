@extends('layout')

@php
    use App\Http\Requests\SaveCityRequest;
    $editing = $city->exists;
    $title = $editing ? 'Редактировать город' : 'Добавить город';
    $action = $editing ? route('cities.update', $city) : route('cities.store');
@endphp

@section('title', $title)

@section('content')
    <div class="container py-5">
        <a href="{{ $editing ? route('cities.show', $city) : route('cities.index') }}">← Назад</a>
        <h1 class="mt-3 mb-4">{{ $title }}</h1>
        <form method="post" action="{{ $action }}" enctype="multipart/form-data" class="col-lg-8"
              data-city-form data-check-field="{{ route('cities.check-field', ['field' => '__field__', 'city' => $editing ? $city : null]) }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label class="form-label" for="name">Название</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                       required minlength="{{ SaveCityRequest::NAME_MIN }}" maxlength="{{ SaveCityRequest::NAME_MAX }}" value="{{ old('name', $city->name) }}"
                       aria-describedby="name-error">
                <div id="name-error" class="invalid-feedback" aria-live="polite">{{ $errors->first('name') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="summary">Краткое описание</label>
                <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary"
                          required minlength="{{ SaveCityRequest::SUMMARY_MIN }}" maxlength="{{ SaveCityRequest::SUMMARY_MAX }}" rows="2"
                          aria-describedby="summary-error">{{ old('summary', $city->summary) }}</textarea>
                <div id="summary-error" class="invalid-feedback" aria-live="polite">{{ $errors->first('summary') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Подробности</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                          required minlength="{{ SaveCityRequest::DESCRIPTION_MIN }}" maxlength="{{ SaveCityRequest::DESCRIPTION_MAX }}" rows="6"
                          aria-describedby="description-error">{{ old('description', $city->description) }}</textarea>
                <div id="description-error" class="invalid-feedback" aria-live="polite">{{ $errors->first('description') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="image">Изображение</label>
                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image"
                       accept="image/jpeg,image/png,image/webp" @required(!$editing)
                       data-max-bytes="{{ SaveCityRequest::IMAGE_MAX_KB * 1024 }}"
                       data-max-edge="{{ SaveCityRequest::IMAGE_MAX_EDGE }}" aria-describedby="image-error">
                <div id="image-error" class="invalid-feedback" aria-live="polite">{{ $errors->first('image') }}</div>
                <div class="form-text">JPEG, PNG или WebP до 5 МБ. @if ($editing) Без нового файла сохранится текущее фото. @endif</div>
            </div>
            <button class="btn btn-dark">Сохранить</button>
        </form>
    </div>
@endsection
