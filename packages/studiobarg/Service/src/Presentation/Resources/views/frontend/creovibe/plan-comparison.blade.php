@php
    $comparison = $planComparison ?? ['plans' => [], 'rows' => []];
@endphp
@if(count($comparison['plans']) >= 2 && $comparison['rows'] !== [])
    <section class="content mt-40" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'مقایسه پلن‌ها' : 'Plan Comparison'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        <p class="text">{{ $fa ? '— یعنی برای این ویژگی اطلاعاتی ثبت نشده است؛ به معنای نبود آن ویژگی نیست.' : '— means no information was recorded, not that the feature is excluded.' }}</p>
        <div class="table-responsive mt-3" role="region" tabindex="0" aria-label="{{ $sectionTitle }}">
            <table class="table table-dark table-bordered align-middle text-center text-break mb-0">
                <caption class="visually-hidden">{{ $sectionTitle }}</caption>
                <thead>
                    <tr>
                        <th scope="col" class="text-start">{{ $fa ? 'ویژگی' : 'Feature' }}</th>
                        @foreach($comparison['plans'] as $column)
                            <th scope="col">{{ $column['title'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($comparison['rows'] as $row)
                        <tr>
                            <th scope="row" class="text-start">{{ $row['label'] }}</th>
                            @foreach($comparison['plans'] as $column)
                                <td>
                                    @forelse($row['cells'][$column['id']] ?? [] as $value)
                                        @if(!$loop->first) / @endif
                                        {{ $value === null ? ($fa ? 'ذکر شده' : 'Listed') : $value }}
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="text-start">{{ $fa ? 'انتخاب پلن' : 'Choose plan' }}</th>
                        @foreach($comparison['plans'] as $column)
                            <td>
                                <a class="theme-btn-one" href="{{ route('pages.contact', ['locale' => $locale, 'service_id' => $column['service_id'], 'plan_id' => $column['id']]) }}" aria-label="{{ ($column['button'] ?: ($fa ? 'درخواست پلن' : 'Request plan')).' — '.$column['title'] }}">
                                    {{ $column['button'] ?: ($fa ? 'درخواست پلن' : 'Request plan') }}
                                </a>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
        <a class="service-button-one mt-3" href="#service-plans">{{ $fa ? 'مشاهده تعرفه‌ها و جزئیات پلن‌ها' : 'View pricing and plan details' }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
    </section>
@endif
