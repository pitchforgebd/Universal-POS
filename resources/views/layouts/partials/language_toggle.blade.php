{{-- Switches the panel between Bangla and English; the choice is saved for this user. --}}
@php $bkIsBn = app()->getLocale() == 'bn'; @endphp
<form method="post" action="{{ route('user.setLanguage') }}" class="bk-lang-form">
    @csrf
    <input type="hidden" name="language" value="{{ $bkIsBn ? 'en' : 'bn' }}">
    <button type="submit" class="bk-lang" lang="{{ $bkIsBn ? 'en' : 'bn' }}"
        title="{{ $bkIsBn ? 'Switch to English' : 'বাংলায় দেখুন' }}"
        aria-label="{{ $bkIsBn ? 'Switch to English' : 'বাংলায় দেখুন' }}">
        <span lang="bn" @if ($bkIsBn) class="is-on" @endif>বাং</span>
        <span lang="en" @if (!$bkIsBn) class="is-on" @endif>EN</span>
    </button>
</form>
