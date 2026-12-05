@props(['forms'])

@foreach ($forms as $form)
    @php
        $hasFile = collect($form['fields'])->contains(fn ($field) => $field['type'] === 'file');
        $id = \App\School\Ui::modalId($form);
    @endphp
    <div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ $form['action'] }}" @if ($hasFile) enctype="multipart/form-data" @endif>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="{{ $id }}-title">{{ __($form['title']) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        @foreach ($form['fields'] as $field)
                            <x-field :field="$field" :disabled="! empty($form['disabled'])" />
                        @endforeach
                        @if (! empty($form['reason']))
                            <p class="text-muted mb-0">{{ __($form['reason']) }}</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-label-secondary" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button class="btn btn-primary" type="submit" @disabled(! empty($form['disabled']))>{{ __($form['submit']) }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
