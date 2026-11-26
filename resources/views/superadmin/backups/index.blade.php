@extends('layouts.superadmin')
@section('title', 'System Backup & Restore')
@section('page-title', 'Database Backup & Restore Points')
@section('content')
    @include('admin.backups._content')
@endsection