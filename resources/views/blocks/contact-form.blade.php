{{--
  Consultation form (bgl/contact-form). Fields come from Theme Settings > Consultation form;
  it posts to the bgl/v1/consultation REST route (app/forms.php).
--}}
@php
  $id = wp_unique_id('bgl-form-');
  $time = time();
  $submit = ! empty($attributes['submitLabel']) ? wp_strip_all_tags($attributes['submitLabel']) : __('Request my free consultation', 'sage');
  $note = ! empty($attributes['note']) ? $attributes['note'] : __('What you send stays private. Sending this form does not make us your attorney.', 'sage');
  $inputTypes = ['email' => 'email', 'tel' => 'tel'];
  $autocomplete = ['email' => 'email', 'tel' => 'tel'];
@endphp

<form {!! get_block_wrapper_attributes(['class' => 'bgl-form']) !!} method="post" action="{!! esc_url(rest_url('bgl/v1/consultation')) !!}" data-bgl-form novalidate>
  <p class="bgl-form__required">{{ __('Fields marked required must be filled in.', 'sage') }}</p>

  @foreach (\App\form_fields() as $field)
    @php
      $fieldId = $id . '-' . $field['key'];
      $required = $field['required'];
    @endphp

    @if ($field['type'] === 'radio')
      <fieldset class="bgl-form__choices" data-field="{{ $field['key'] }}">
        <legend>{{ $field['label'] }} @if ($required)<span class="bgl-form__req">({{ __('required', 'sage') }})</span>@endif</legend>
        @foreach ($field['options'] as $option)
          <label class="bgl-form__choice">
            <input type="radio" name="{{ $field['key'] }}" value="{{ $option }}" @checked($loop->first && $required)>
            <span>{{ $option }}</span>
          </label>
        @endforeach
        <p class="bgl-form__error" data-error-for="{{ $field['key'] }}"></p>
      </fieldset>
    @elseif ($field['type'] === 'checkbox')
      <div class="bgl-form__field">
        <label class="bgl-form__choice">
          <input type="checkbox" id="{{ $fieldId }}" name="{{ $field['key'] }}" value="1" @if ($required) required @endif aria-describedby="{{ $fieldId }}-error">
          <span>{{ $field['label'] }} @if ($required)<span class="bgl-form__req">({{ __('required', 'sage') }})</span>@endif</span>
        </label>
        <p class="bgl-form__error" id="{{ $fieldId }}-error" data-error-for="{{ $field['key'] }}"></p>
      </div>
    @else
      <div class="bgl-form__field">
        <label for="{{ $fieldId }}">{{ $field['label'] }} @if ($required)<span class="bgl-form__req">({{ __('required', 'sage') }})</span>@endif</label>
        @if ($field['type'] === 'textarea')
          <textarea id="{{ $fieldId }}" name="{{ $field['key'] }}" rows="4" maxlength="3000" @if ($required) required @endif aria-describedby="{{ $fieldId }}-error"></textarea>
        @elseif ($field['type'] === 'select')
          <select id="{{ $fieldId }}" name="{{ $field['key'] }}" @if ($required) required @endif aria-describedby="{{ $fieldId }}-error">
            <option value="">{{ __('Choose one', 'sage') }}</option>
            @foreach ($field['options'] as $option)
              <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
          </select>
        @else
          <input id="{{ $fieldId }}" name="{{ $field['key'] }}" type="{{ $inputTypes[$field['type']] ?? 'text' }}" maxlength="200"
            @if ($field['key'] === 'name') autocomplete="name" @elseif (isset($autocomplete[$field['type']])) autocomplete="{{ $autocomplete[$field['type']] }}" @endif
            @if ($required) required @endif aria-describedby="{{ $fieldId }}-error">
        @endif
        <p class="bgl-form__error" id="{{ $fieldId }}-error" data-error-for="{{ $field['key'] }}"></p>
      </div>
    @endif
  @endforeach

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
