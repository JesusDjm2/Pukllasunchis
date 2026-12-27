@extends(\App\Http\Controllers\Titulacion\TitulacionController::layout())
@section('titulo', 'Ficha de Titulación')
@section('contenido')
    @include('titulacion._show_contenido')
@endsection
