@php $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin'; @endphp
@extends($layout)
@section('titulo', 'Crear período PPD')
@section('contenido')
    @include('admin.periodos.ppd._form', ['periodo' => null])
@endsection
