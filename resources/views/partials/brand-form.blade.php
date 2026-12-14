<x-field name="name" :label="__('Produktname')" :value="$brand['name']" required />
<div class="grid grid-cols-3 gap-2">@foreach(['primary' => 'Primärfarbe', 'secondary' => 'Sekundärfarbe', 'accent' => 'Akzentfarbe'] as $k => $l)<x-field :name="$k" type="color" :label="__($l)" :value="$brand[$k]" />@endforeach</div>
<x-field name="font" type="select" :label="__('Schrift')" :value="$brand['font']" :options="['sans' => 'Sans', 'serif' => 'Serif', 'mono' => 'Mono', 'rounded' => 'Rounded']" />
<x-field name="logo" type="file" :label="__('Logo (PNG, JPG, WebP)')" /><x-field name="favicon" type="file" :label="__('Favicon (PNG, ICO)')" />
<x-field name="mail_from_name" :label="__('Absendername der E-Mails')" :value="$brand['mail_from_name']" />
<x-field name="footer" :label="__('Footer-Text')" :value="$brand['footer']" />
<x-field name="support_email" type="email" :label="__('Support-E-Mail')" :value="$brand['support_email']" />
<x-field name="support_url" type="url" :label="__('Support-URL')" :value="$brand['support_url']" />
<p class="mb-2 text-xs text-muted">{{ __('Leer lassen, um die mitgelieferten Rechtstexte mit den Betreiberangaben zu verwenden.') }}</p>
<x-field name="imprint" type="textarea" :label="__('Impressum (Markdown)')" :value="$brand['imprint']" />
<x-field name="privacy" type="textarea" :label="__('Datenschutz (Markdown)')" :value="$brand['privacy']" />
<x-field name="terms" type="textarea" :label="__('Nutzungsbedingungen (Markdown)')" :value="$brand['terms']" />
<x-field name="dpa" type="textarea" :label="__('Auftragsbearbeitungsvertrag (Markdown)')" :value="$brand['dpa']" />
