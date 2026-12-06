@extends('skrill.layout')

@section('content')
    <h2>{{ $title }}</h2>
    <p>{{ $message }}</p>
    <p><a href="{{ route('skrill.index') }}">Back</a></p>
@endsection
