{{-- সুপার অ্যাডমিন "ফিচার পারমিশন" থেকে কোনো ফিচার বন্ধ করলে এই পেজ দেখায় (FeatureMiddleware)। --}}
@extends('errors.layout')
@section('title', __('ফিচারটি বন্ধ আছে'))
@section('code', '')
@section('icon', 'toggle-left')
@section('color', 'amber')
@section('message', __('এই ফিচারটি বর্তমানে বন্ধ আছে।'))
@section('hint', __('প্রয়োজনে অ্যাডমিনের সাথে যোগাযোগ করুন।'))
