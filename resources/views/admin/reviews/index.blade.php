@extends('layouts.admin')

@section('title', 'Reviews')
@section('subtitle', 'Moderate guest reviews before they appear on hotel pages')

@section('content')
    <livewire:admin.review-table />
@endsection
