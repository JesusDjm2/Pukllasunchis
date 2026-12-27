@php $layout = auth()->user()?->hasRole('super-admin') ? 'layouts.superadmin' : 'layouts.admin'; @endphp
@extends($layout)
@section('titulo', 'Editar período PPD')
@section('contenido')
    @include('admin.periodos.ppd._form', ['periodo' => $periodoActualPpd])
@endsection
