<div class="p2">
    <div class="p2-head">
        <div>
            <div class="eyebrow">How we work</div>
            <h2>Work process &amp; terms</h2>
        </div>
        @if ($logo)<img class="p2-logo" src="{{ $logo }}" alt="">@endif
    </div>
    <div class="accent"></div>

    @foreach (config('quotation.processes') as $process)
        <div class="p2-section">
            <div class="p2-title"><span class="chip">{{ $loop->iteration }}</span> {{ $process['title'] }}</div>
            <table class="steps">
                @foreach (array_chunk($process['steps'], 2, true) as $row)
                    <tr>
                        @foreach ($row as $i => $step)
                            <td>
                                <table class="step"><tr>
                                    <td class="num">{{ $i + 1 }}</td>
                                    <td class="txt"><strong>{{ $step[0] }}</strong><span>{{ $step[1] }}</span></td>
                                </tr></table>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    <div class="p2-section">
        <div class="p2-title"><span class="chip dark">3</span> Terms &amp; conditions</div>
        <table class="terms">
            @foreach (config('quotation.terms') as $term)
                <tr>
                    <td class="tn">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="tt"><strong>{{ $term[0] }}</strong><span>{{ $term[1] }}</span></td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
