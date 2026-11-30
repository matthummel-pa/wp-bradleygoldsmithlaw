{{--
  Consultation form (bgl/contact-form). Posts to the bgl/v1/consultation REST route (app/forms.php).
  Labels are UI chrome and translatable; the button label and privacy note can be changed in the editor.
--}}
@php
  $id = wp_unique_id('bgl-form-');
  $time = time();
  $submit = ! empty($attributes['submitLabel']) ? wp_strip_all_tags($attributes['submitLabel']) : __('Request my free consultation', 'sage');
  $note = ! empty($attributes['note']) ? $attributes['note'] : __('What you send stays private. Sending this form does not make us your attorney.', 'sage');
@endphp

<form {!! get_block_wrapper_attributes(['class' => 'bgl-form']) !!} method="post" action="{!! esc_url(rest_url('bgl/v1/consultation')) !!}" data-bgl-form novalidate>
  <p class="bgl-form__required">{{ __('Fields marked required must be filled in.', 'sage') }}</p>

  <div class="bgl-form__field">
    <label for="{{ $id }}-name">{{ __('Your name', 'sage') }} <span class="bgl-form__req">({{ __('required', 'sage') }})</span></label>
    <input id="{{ $id }}-name" name="name" type="text" autocomplete="name" required maxlength="120" aria-describedby="{{ $id }}-name-error">
    <p class="bgl-form__error" id="{{ $id }}-name-error" data-error-for="name"></p>
  </div>

  <div class="bgl-form__field">
    <label for="{{ $id }}-contact">{{ __('Phone or email', 'sage') }} <span class="bgl-form__req">({{ __('required', 'sage') }})</span></label>
    <input id="{{ $id }}-contact" name="contact" type="text" required maxlength="120" aria-describedby="{{ $id }}-contact-hint {{ $id }}-contact-error">
    <p class="bgl-form__hint" id="{{ $id }}-contact-hint">{{ __('We reply the way you contact us.', 'sage') }}</p>
    <p class="bgl-form__error" id="{{ $id }}-contact-error" data-error-for="contact"></p>
  </div>

  <fieldset class="bgl-form__choices">
    <legend>{{ __('What do you need help with?', 'sage') }}</legend>
    @foreach (\App\consultation_areas() as $value => $label)
      <label class="bgl-form__choice">
        <input type="radio" name="area" value="{{ $value }}" @checked($loop->first)>
        <span>{{ $label }}</span>
      </label>
    @endforeach
  </fieldset>

  <div class="bgl-form__field">
    <label for="{{ $id }}-message">{{ __('Briefly, what is going on?', 'sage') }}</label>
    <textarea id="{{ $id }}-message" name="message" rows="4" maxlength="3000"></textarea>
  </div>

  {{-- Honeypot: hidden from people and assistive tech, tempting to bots. --}}
  <div class="bgl-form__trap" aria-hidden="true">
    <label for="{{ $id }}-website">{{ __('Leave this field empty', 'sage') }}</label>
    <input id="{{ $id }}-website" name="website" type="text" tabindex="-1" autocomplete="off">
  </div>
  <input type="hidden" name="ts" value="{{ $time }}">
  <input type="hidden" name="sig" value="{{ \App\form_signature($time) }}">

  <button type="submit" class="bgl-button bgl-form__submit">{{ $submit }}</button>
  <p class="bgl-form__status" role="status" aria-live="polite" tabindex="-1"></p>
  <p class="bgl-form__note">{!! wp_kses_post($note) !!}</p>
</form>
