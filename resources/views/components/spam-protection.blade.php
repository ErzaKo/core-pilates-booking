{{--
    Bot protection for public forms. Put inside every public <form>.
    The "website" field is invisible to people (and skipped by screen readers
    and keyboards); bots that fill every field get blocked.
--}}
@php($fields = \App\Http\Middleware\ProtectAgainstSpam::fields())

<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
    <label for="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT }}">Lëre bosh</label>
    <input type="text"
           id="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT }}"
           name="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT }}"
           value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden"
       name="{{ \App\Http\Middleware\ProtectAgainstSpam::TIMESTAMP }}"
       value="{{ $fields[\App\Http\Middleware\ProtectAgainstSpam::TIMESTAMP] }}">
