@extends('layouts.admin')

@section('title', 'WhatsApp log')
@section('subtitle', 'Every Fonnte message sent by the booking system')

@section('content')
    <livewire:admin.whatsapp-log-table />
@endsection
