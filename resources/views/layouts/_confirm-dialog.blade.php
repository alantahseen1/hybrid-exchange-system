<dialog data-confirm-dialog class="confirm-dialog" aria-labelledby="confirm-title">
    <h2 id="confirm-title" data-confirm-title class="text-lg font-semibold"></h2>
    <p data-confirm-text class="mt-2 text-sm text-gray-600"></p>
    <div class="mt-6 flex flex-wrap justify-end gap-3">
        <button type="button" data-confirm-cancel class="btn btn-secondary">{{ __('Go back') }}</button>
        <button type="button" data-confirm-accept data-default="{{ __('Confirm') }}" class="btn btn-primary"></button>
    </div>
</dialog>
