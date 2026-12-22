<div class="ca-public-toast{{ ($isError ?? false) ? ' ca-public-toast--error' : '' }}" data-customer-toast>
    <span class="ca-toast-icon" aria-hidden="true">{{ ($isError ?? false) ? '!' : '✓' }}</span>
    <strong role="{{ ($isError ?? false) ? 'alert' : 'status' }}">{{ $message }}</strong>
    <button type="button" aria-label="{{ $dismissLabel }}" hidden>×</button>
</div>
