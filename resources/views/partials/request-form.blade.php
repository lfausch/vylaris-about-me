@csrf
<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
<label>{{ __('Name') }}<input class="input" name="name" required maxlength="100"></label>
<label>{{ __('E-Mail') }}<input class="input" type="email" name="email" required></label>
@if($booking)<label>{{ __('Wunschtermin') }}<input class="input" type="datetime-local" name="date" required></label>@endif
<label>{{ __('Nachricht') }}<textarea class="input" name="message" rows="4" required maxlength="3000"></textarea></label>
<label><input type="checkbox" name="consent" value="1" required> {{ __('Ich bin mit der Verarbeitung meiner Angaben einverstanden.') }}</label>
<button class="btn" @disabled($preview)>{{ __('Senden') }}</button>
