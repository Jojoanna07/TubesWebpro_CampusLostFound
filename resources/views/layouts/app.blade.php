@extends('layouts.base')

@section('body')
<div class="flex min-h-dvh flex-col">
    @include('partials.header')
    <main class="container-page flex-1 py-8 sm:py-10 short:py-6">
        @include('partials.flash')
        @yield('content')
    </main>
    @include('partials.footer')
</div>
@endsection
