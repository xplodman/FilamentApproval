@php
    use Xplodman\FilamentApproval\Support\ChangeDiffer;

    $original = $original ?? [];
    $proposed = $proposed ?? [];

    $approvableModel = null;
    if (isset($record) && $record->approvable_type) {
        try {
            $approvableModel = new $record->approvable_type();
        } catch (\Throwable) {
            $approvableModel = null;
        }
    }

    $differ = $approvableModel ? ChangeDiffer::forModel($approvableModel) : new ChangeDiffer();

    $keys = collect(array_unique([...array_keys($original), ...array_keys($proposed)]))
        ->reject(fn ($key) => in_array($key, ChangeDiffer::HIDDEN_KEYS, true))
        ->filter(function ($key) use ($original, $proposed, $differ) {
            return ! $differ->isEqual($original[$key] ?? null, $proposed[$key] ?? null, $key);
        })
        ->values();
@endphp

<div>
    <p><small>Comparing proposed changes to original values. Only changed fields are shown (id/created_at/updated_at are always hidden).</small></p>

    @if ($keys->isEmpty())
        <p><em>No field changes to display.</em></p>
    @else
        <table style="width:100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align:left; border-bottom: 1px solid #e5e7eb; padding: 6px;">Field</th>
                    <th style="text-align:left; border-bottom: 1px solid #e5e7eb; padding: 6px;">Original</th>
                    <th style="text-align:left; border-bottom: 1px solid #e5e7eb; padding: 6px;">Proposed</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($keys as $key)
                    @php
                        $castType = $differ->castFor($key);
                        $original_value = $original[$key] ?? null;
                        $proposed_value = $proposed[$key] ?? null;
                    @endphp
                    <tr>
                        <td style="vertical-align: top; padding: 6px; width: 25%; font-weight: 600;">{{ $key }}</td>
                        <td style="vertical-align: top; padding: 6px; width: 37.5%;">
                            <pre style="white-space: pre-wrap; margin: 0;">{{ $differ->formatValue($original_value, $castType) }}</pre>
                        </td>
                        <td style="vertical-align: top; padding: 6px; width: 37.5%;">
                            <pre style="white-space: pre-wrap; margin: 0;">{{ $differ->formatValue($proposed_value, $castType) }}</pre>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
