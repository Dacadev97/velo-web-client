@extends('filament::layout')

@push('styles')
<style>
    .fi-sidebar-nav .fi-brand {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    
    .fi-sidebar-nav .fi-brand::before {
        content: '' !important;
        display: inline-block !important;
        width: 32px !important;
        height: 32px !important;
        background-image: url('{{ asset('images/logo.png') }}') !important;
        background-size: contain !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        flex-shrink: 0 !important;
    }
    
    .fi-topbar .fi-brand {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    
    .fi-topbar .fi-brand::before {
        content: '' !important;
        display: inline-block !important;
        width: 28px !important;
        height: 28px !important;
        background-image: url('{{ asset('images/logo.png') }}') !important;
        background-size: contain !important;
        background-repeat: no-repeat !important;
        background-position: center !important;
        flex-shrink: 0 !important;
    }
</style>
@endpush
