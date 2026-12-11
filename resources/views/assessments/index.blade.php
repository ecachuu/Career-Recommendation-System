{{-- 1. Inherit the full HTML page wrapper, CSS, and navbar from resources/views/layouts/template.blade.php --}}
@extends('layouts.template')

{{-- 2. Fill in the @yield('title') slot in template.blade.php --}}
@section('title', 'My Assessments — CareerCompass')

{{-- 3. Fill in the @yield('content') slot in template.blade.php --}}
@section('content')
  {{-- Load resources/views/assessments/table.blade.php here.
       Laravel automatically passes $assessments (from AssessmentController@index) into table.blade.php. --}}
  @include('assessments.table')
@endsection