<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />

        <meta name="application-name" content="{{ config('app.name') }}" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <!-- Favicon and Apple Touch Icons -->
        <link rel="icon" type="image/png" href="{{ asset('logo.jpg') }}" sizes="32x32">

        <link rel="icon" type="image/png" href="{{ asset('logo.jpg') }}" sizes="32x32">
        <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('logo.jpg') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('logo.jpg') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('logo.jpg') }}">
        <meta name="msapplication-TileColor" content="#ffffff">
        <meta name="msapplication-TileImage" content="{{ asset('logo.jpg') }}">
        <meta name="theme-color" content="#ffffff">
        <title>{{ config('app.name') }}</title>

        <style>
            [x-cloak] {
                display: none !important;
            }
        </style>

        @filamentStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="antialiased">
        {{ $slot }}

        @livewire('database-notifications')
        <livewire:filament.notifications.database-notifications-trigger />
        
        @filamentScripts
        @vite('resources/js/app.js')
    </body>
</html>
