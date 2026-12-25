{{--
    The one avatar of the site (App\Support\Avatar): the picture a person
    uploaded, otherwise the initials on the colour of the name.

    Expects:
      $user  - User, or null for a deleted account
      $size  - sm (header, tables), md (lists, opinions) or lg (profile)
      $label - set it only where the name does not stand next to the avatar;
               otherwise the avatar is decoration and stays silent
--}}
@props(['user' => null, 'size' => 'md', 'label' => null])

@php
    $rvName = $user?->fullName() ?? '';
    $rvPicture = \App\Support\Avatar::picture($user);
@endphp

@if ($rvPicture)
    <img {{ $attributes->class("rv-avatar rv-avatar--$size") }} src="{{ $rvPicture }}" alt="{{ $label }}" width="96" height="96" decoding="async">
@else
    <span {{ $attributes->class("rv-avatar rv-avatar--$size") }} style="background: {{ \App\Support\Avatar::ink($rvName) }}" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{{ \App\Support\Avatar::initials($rvName) }}</span>
@endif
