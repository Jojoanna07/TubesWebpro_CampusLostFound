@extends('layouts.base')

@section('body')
<div class="flex min-h-screen flex-col">
    @include('partials.header')
    <main class="container-page flex-1 py-8 sm:py-12">
        @include('partials.flash')
        @yield('content')
    </main>
    @include('partials.footer')
</div>
@endsection
