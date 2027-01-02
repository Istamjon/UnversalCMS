{{-- Uslub bo'limidagi ko'rinish: faol temaning o'z sahifasi, faqat forma qoladi --}}
@extends('theme::layout')
@section('content')
    <style>body{min-height:0}body>:not(main,script,style,link){display:none!important}#cms-form-preview{padding:24px}</style>
    <div id="cms-form-preview">{{ $html }}</div>
@endsection
