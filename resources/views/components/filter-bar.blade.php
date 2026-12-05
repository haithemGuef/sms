@props(['forms'])

@if (count($forms))
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-0">{{ __('Filters') }}</h5>
        </div>
        <div class="card-body pt-4">
            @foreach ($forms as $form)
                <form class="row g-3 align-items-end" method="get" action="{{ $form['action'] }}">
                    @foreach ($form['fields'] as $field)
                        @if ($field['type'] === 'hidden')
                            <x-field :field="$field" />
                        @else
                            <div class="col-md-3">
                                <x-field :field="$field" :disabled="! empty($form['disabled'])" compact />
                            </div>
                        @endif
                    @endforeach
                    <div class="col-md-auto">
                        <button class="btn btn-primary" type="submit">{{ __($form['submit']) }}</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endif
