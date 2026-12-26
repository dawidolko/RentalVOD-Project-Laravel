{{-- The name of a licence, with a link to its text when it is a Creative Commons one: <x-licence name="CC BY 4.0" /> --}}
@props(['name'])
@php $rvUrl = \App\Support\FilmMedia::licenceUrl($name); @endphp
@if ($rvUrl)<a href="{{ $rvUrl }}">{{ $name }}</a>@else{{ $name }}@endif
